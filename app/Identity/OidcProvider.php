<?php

namespace App\Identity;

use App\Models\{Unit};
use Firebase\JWT\{JWK, JWT};
use Illuminate\Http\{RedirectResponse, Request};
use Illuminate\Support\Facades\{Cache, Http};
use Illuminate\Support\Str;

/** OpenID Connect: Authorization Code com PKCE. Funciona com qualquer central que siga o padrão. */
final class OidcProvider implements IdentityProvider
{
    private const SESSION = 'oidc';

    private const LOGOUT_EVENT = 'http://schemas.openid.net/event/backchannel-logout';

    /** @param array{issuer: ?string, client_id: ?string, client_secret: ?string, scopes: string} $config */
    public function __construct(private readonly array $config)
    {
    }

    public function name(): string
    {
        return 'central';
    }

    public function redirect(Request $request): RedirectResponse
    {
        $flow = ['state' => Str::random(40), 'nonce' => Str::random(40), 'verifier' => Str::random(96)];
        $request->session()->put(self::SESSION, $flow);

        return redirect()->away($this->discovery('authorization_endpoint') . '?' . http_build_query([
            'response_type'         => 'code',
            'client_id'             => $this->config['client_id'],
            'redirect_uri'          => route('login.callback'),
            'scope'                 => $this->config['scopes'],
            'state'                 => $flow['state'],
            'nonce'                 => $flow['nonce'],
            'code_challenge'        => rtrim(strtr(base64_encode(hash('sha256', $flow['verifier'], true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ]));
    }

    public function identify(Request $request): Claims
    {
        $flow = $request->session()->pull(self::SESSION);

        if (!$flow || !is_string($request->query('state')) || !hash_equals($flow['state'], $request->query('state'))) {
            throw new IdentityException('A entrada expirou. Tente de novo.');
        }

        if (!is_string($request->query('code'))) {
            throw new IdentityException('A central não confirmou a sua entrada.');
        }

        $response = Http::asForm()->timeout(10)->post($this->discovery('token_endpoint'), array_filter([
            'grant_type'    => 'authorization_code',
            'code'          => $request->query('code'),
            'redirect_uri'  => route('login.callback'),
            'client_id'     => $this->config['client_id'],
            'client_secret' => $this->config['client_secret'],
            'code_verifier' => $flow['verifier'],
        ]));

        if ($response->failed() || !is_string($response->json('id_token'))) {
            throw new IdentityException('A central recusou a entrada. Tente de novo.', previous: $response->toException());
        }

        $token = $this->decode($response->json('id_token'));

        if (!hash_equals($flow['nonce'], (string) ($token->nonce ?? ''))) {
            throw new IdentityException('A entrada não pôde ser confirmada. Tente de novo.');
        }

        $request->session()->put('id_token', $response->json('id_token'));

        return new Claims(
            provider: $this->name(),
            subject: $token->sub,
            name: $token->name ?? $token->email ?? 'Sem nome',
            email: isset($token->email) ? mb_strtolower($token->email) : null,
            emailVerified: ($token->email_verified ?? false) === true,
            registration: $token->registration ?? null,
            company: $token->company ?? null,
            regions: array_values(array_intersect(Unit::codes(), array_map('strtoupper', (array) ($token->regions ?? [])))),
        );
    }

    public function loggedOutSubject(Request $request): string
    {
        $token = $this->decode((string) $request->input('logout_token'));

        // Um id_token comum não serve de aviso de saída: exige o evento próprio e a ausência de `nonce`.
        if (!isset($token->events->{self::LOGOUT_EVENT}) || isset($token->nonce)) {
            throw new IdentityException('Aviso de saída inválido.');
        }

        return $token->sub;
    }

    public function logoutUrl(?string $idToken): ?string
    {
        $endpoint = $this->metadata()['end_session_endpoint'] ?? null;

        return $endpoint ? $endpoint . '?' . http_build_query(array_filter([
            'id_token_hint'            => $idToken,
            'client_id'                => $this->config['client_id'],
            'post_logout_redirect_uri' => route('login'),
        ])) : null;
    }

    /** Confere assinatura, validade, emissor e destinatário. */
    private function decode(string $jwt): \stdClass
    {
        try {
            JWT::$leeway = 30;

            try {
                $token = JWT::decode($jwt, $this->keys());
            } catch (\UnexpectedValueException $e) {
                // A central trocou a chave: busca de novo uma vez (no máximo a cada minuto) e confere outra vez.
                if (!str_contains($e->getMessage(), '"kid" invalid') || !Cache::add('oidc:keys-refresh', true, 60)) {
                    throw $e;
                }

                $token = JWT::decode($jwt, $this->keys(fresh: true));
            }
        } catch (\Throwable $e) {
            throw new IdentityException('A resposta da central não pôde ser validada.', previous: $e);
        }

        $audience = (array) ($token->aud ?? []);

        if (($token->iss ?? null) !== $this->metadata()['issuer']
            || !in_array($this->config['client_id'], $audience, true)
            || (count($audience) > 1 && ($token->azp ?? null) !== $this->config['client_id'])
            || !isset($token->exp) || empty($token->sub)) {
            throw new IdentityException('A resposta da central não é para este sistema.');
        }

        return $token;
    }

    /** @return array<string, \Firebase\JWT\Key> */
    private function keys(bool $fresh = false): array
    {
        if ($fresh) {
            Cache::forget('oidc:keys');
        }

        $jwks = Cache::remember('oidc:keys', 3600, fn () => Http::timeout(10)->get($this->discovery('jwks_uri'))->throw()->json());

        return JWK::parseKeySet($jwks, 'RS256');
    }

    private function discovery(string $key): string
    {
        return $this->metadata()[$key];
    }

    /** @return array<string, mixed> */
    private function metadata(): array
    {
        if (!$this->config['issuer'] || !$this->config['client_id']) {
            throw new IdentityException('A central de identidade ainda não foi configurada.');
        }

        try {
            $metadata = Cache::remember('oidc:metadata', 3600, fn () => Http::timeout(10)
                ->get(rtrim($this->config['issuer'], '/') . '/.well-known/openid-configuration')->throw()->json());
        } catch (\Throwable $e) {
            throw new IdentityException('A central de identidade não respondeu. Tente em alguns minutos.', previous: $e);
        }

        if (rtrim($metadata['issuer'] ?? '', '/') !== rtrim($this->config['issuer'], '/')) {
            throw new IdentityException('A central de identidade está mal configurada.');
        }

        return $metadata;
    }
}
