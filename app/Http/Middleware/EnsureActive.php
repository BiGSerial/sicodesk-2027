<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Usuário desativado sai na próxima requisição, sem esperar a sessão vencer. */
class EnsureActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && !$request->user()->active) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login')->with('login_error', 'Seu acesso ao SICODESK está desativado. Fale com um administrador.');
        }

        return $next($request);
    }
}
