<?php

use App\Models\{User, UserIdentity};
use Firebase\JWT\JWT;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\{DB, Http};

const ISSUER = 'https://central.example.com';

function centralKey(): array
{
    static $pair = null;

    return $pair ??= (function () {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $pem);
        $b64 = fn ($v) => rtrim(strtr(base64_encode($v), '+/', '-_'), '=');
        $rsa = openssl_pkey_get_details($key)['rsa'];

        return [$pem, ['keys' => [['kty' => 'RSA', 'kid' => 'k1', 'use' => 'sig', 'alg' => 'RS256', 'n' => $b64($rsa['n']), 'e' => $b64($rsa['e'])]]]];
    })();
}

function token(array $claims): string
{
    return JWT::encode($claims + ['iss' => ISSUER, 'aud' => 'sicodesk', 'sub' => 'abc', 'iat' => time(), 'exp' => time() + 300], centralKey()[0], 'RS256', 'k1');
}

beforeEach(function () {
    config(['desk.identity' => ['driver' => 'oidc', 'oidc' => ['issuer' => ISSUER, 'client_id' => 'sicodesk', 'client_secret' => 's', 'scopes' => 'openid profile email']]]);
    $this->claims = ['name' => 'Pessoa da Central', 'email' => 'pessoa@example.com', 'email_verified' => true, 'regions' => ['ES']];
    Http::fake([
        ISSUER . '/.well-known/openid-configuration' => Http::response(['issuer' => ISSUER, 'authorization_endpoint' => ISSUER . '/auth', 'token_endpoint' => ISSUER . '/token', 'jwks_uri' => ISSUER . '/keys', 'end_session_endpoint' => ISSUER . '/logout']),
        ISSUER . '/keys'                             => Http::response(centralKey()[1]),
        ISSUER . '/token'                            => fn () => Http::response(['id_token' => token($this->claims)]),
    ]);
    $this->enter = function (array $claims = []) {
        parse_str(parse_url($this->get(route('login.redirect'))->headers->get('Location'), PHP_URL_QUERY), $sent);
        $this->claims = $claims + ['nonce' => $sent['nonce']] + $this->claims;
        $this->sent   = $sent;

        return $this->get(route('login.callback', ['code' => 'xyz', 'state' => $sent['state']]));
    };
});

test('primeiro acesso cria solicitante e usa PKCE', function () {
    ($this->enter)()->assertRedirect(route('home'));
    $user = User::sole();
    expect($user->roles)->toBe(['requester'])->and($user->regions)->toBe(['ES'])->and(auth()->id())->toBe($user->id);
    Http::assertSent(fn (Request $r) => $r->url() === ISSUER . '/token'
        && rtrim(strtr(base64_encode(hash('sha256', $r['code_verifier'], true)), '+/', '-_'), '=') === $this->sent['code_challenge']);
    $this->get('/')->assertOk();
});

test('e-mail verificado liga ao usuário que já existe; duas contas, uma pessoa', function () {
    $user = person(['agent'], ['SP'], 'pessoa@example.com');
    ($this->enter)();
    $this->post(route('logout'))->assertRedirectContains(ISSUER . '/logout');
    ($this->enter)(['sub' => 'outra-conta']);
    expect(User::count())->toBe(1)->and($user->identities()->count())->toBe(2)->and(auth()->id())->toBe($user->id);
});

test('e-mail não verificado ou sem região fica pendente', function (array $claims) {
    person(['admin'], ['SP'], 'chefia@example.com');
    ($this->enter)($claims)->assertRedirect(route('login'));
    $this->assertGuest();
    expect(UserIdentity::sole()->user_id)->toBeNull();
})->with([[['email' => 'chefia@example.com', 'email_verified' => false]], [['regions' => []]]]);

test('resposta adulterada não entra', function (array $claims) {
    ($this->enter)($claims)->assertRedirect(route('login'));
    $this->assertGuest();
    expect(User::count())->toBe(0);
})->with([[['nonce' => 'outro']], [['aud' => 'outro-sistema']], [['iss' => 'https://falsa.example.com']], [['exp' => 1]]]);

test('state diferente não entra', function () {
    $this->get(route('login.redirect'));
    $this->get(route('login.callback', ['code' => 'x', 'state' => 'errado']))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('pessoa desativada não entra', function () {
    person(email: 'pessoa@example.com')->update(['active' => false]);
    ($this->enter)()->assertRedirect(route('login'));
    $this->assertGuest();
});

test('aviso de saída da central derruba as sessões; id_token comum não serve', function () {
    $user = person();
    $user->identities()->create(['provider' => 'central', 'subject' => 'abc', 'name' => 'x', 'email' => null]);
    $session = fn () => DB::table('sessions')->where('user_id', $user->id)->count();
    DB::table('sessions')->insert(['id' => 's1', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

    $this->post(route('login.backchannel'), ['logout_token' => token(['nonce' => 'n'])])->assertStatus(400);
    expect($session())->toBe(1);
    $this->post(route('login.backchannel'), ['logout_token' => token(['events' => ['http://schemas.openid.net/event/backchannel-logout' => new stdClass()]])])->assertOk();
    expect($session())->toBe(0);
});

test('entrada de demonstração só existe com o driver demo e fora de produção', function () {
    $user = person();
    $this->post(route('login.demo'), ['user' => $user->id])->assertNotFound();
    config(['desk.identity.driver' => 'demo']);
    $this->app['env'] = 'production';
    expect(App\Http\Controllers\LoginController::demoEnabled())->toBeFalse();
    $this->app['env'] = 'testing';
    $this->post(route('login.demo'), ['user' => $user->id])->assertRedirect(route('home'));
    $this->assertAuthenticatedAs($user);
});

test('o comando cria o primeiro administrador e preserva perfis de quem já existe', function () {
    $this->artisan('desk:administrador', ['nome' => 'Chefia', 'email' => 'Chefia@Example.com'])->assertSuccessful();
    expect(User::sole()->roles)->toBe(['admin'])->and(User::sole()->email)->toBe('chefia@example.com');
    $developer = person(['agent']);
    $this->artisan('desk:administrador', ['nome' => 'x', 'email' => $developer->email])->assertSuccessful();
    expect($developer->refresh()->roles)->toBe(['agent', 'admin']);
});
