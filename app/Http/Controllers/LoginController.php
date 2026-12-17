<?php

namespace App\Http\Controllers;

use App\Identity\{IdentityException, IdentityLinker, IdentityProvider};
use App\Models\{User, UserIdentity};
use Illuminate\Http\{RedirectResponse, Request, Response};
use Illuminate\Support\Facades\{Auth, DB};
use Illuminate\View\View;

class LoginController extends Controller
{
    /** Acesso de demonstração: só com o driver `demo` e nunca em produção, mesmo que alguém erre o .env. */
    public static function demoEnabled(): bool
    {
        return config('desk.identity.driver') === 'demo' && !app()->isProduction();
    }

    public function show(): View
    {
        return view('auth.login', ['people' => self::demoEnabled() ? User::where('active', true)->orderBy('created_at')->orderBy('name')->get() : null]);
    }

    public function demo(Request $request): RedirectResponse
    {
        abort_unless(self::demoEnabled(), 404);

        return $this->enter($request, User::where('active', true)->findOrFail($request->input('user')));
    }

    public function redirect(Request $request, IdentityProvider $provider): RedirectResponse
    {
        return $this->guarded(fn () => $provider->redirect($request));
    }

    public function callback(Request $request, IdentityProvider $provider, IdentityLinker $linker): RedirectResponse
    {
        return $this->guarded(fn () => $this->enter($request, $linker->resolve($provider->identify($request))));
    }

    public function logout(Request $request, IdentityProvider $provider): RedirectResponse
    {
        $idToken = $request->session()->get('id_token');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        try {
            $url = $idToken ? $provider->logoutUrl($idToken) : null;
        } catch (IdentityException $e) {
            report($e);
            $url = null;
        }

        return $url ? redirect()->away($url) : redirect()->route('login');
    }

    /** A central avisa (servidor a servidor) que a pessoa saiu: derruba as sessões dela aqui. */
    public function backchannelLogout(Request $request, IdentityProvider $provider): Response
    {
        try {
            $subject = $provider->loggedOutSubject($request);
        } catch (IdentityException $e) {
            report($e);

            return response('', 400);
        }

        $userId = UserIdentity::where('provider', $provider->name())->where('subject', $subject)->value('user_id');

        if ($userId) {
            DB::table(config('session.table'))->where('user_id', $userId)->delete();
        }

        return response('', 200)->header('Cache-Control', 'no-store');
    }

    private function enter(Request $request, User $user): RedirectResponse
    {
        // Sem "lembrar de mim": a duração da sessão é a da central.
        Auth::login($user);
        $user->update(['last_login_at' => now()]);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    private function guarded(\Closure $step): RedirectResponse
    {
        try {
            return $step();
        } catch (IdentityException $e) {
            report($e);

            return redirect()->route('login')->with('login_error', $e->getMessage());
        }
    }
}
