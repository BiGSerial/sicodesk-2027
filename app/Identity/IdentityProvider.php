<?php

namespace App\Identity;

use Illuminate\Http\{RedirectResponse, Request};

/** Contrato com quem autentica. Trocar de central = outra implementação, sem mexer em tela nem em usuário. */
interface IdentityProvider
{
    /** Leva a pessoa para se identificar. */
    public function redirect(Request $request): RedirectResponse;

    /** Confere a volta e devolve quem é. Lança `IdentityException` se algo não fechar. */
    public function identify(Request $request): Claims;

    /** Aviso da central de que a pessoa saiu: devolve o `subject`. */
    public function loggedOutSubject(Request $request): string;

    /** Endereço para encerrar também a sessão na central, se houver. */
    public function logoutUrl(?string $idToken): ?string;

    public function name(): string;
}
