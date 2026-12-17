<?php

namespace App\Identity;

use App\Enums\Role;
use App\Models\{User, UserIdentity};
use Illuminate\Support\Facades\DB;

/**
 * Liga a identidade da central ao usuário do desk. A mesma pessoa pode ter várias (SP e ES têm cadastros separados hoje).
 * Só vincula sozinho com e-mail verificado pela central; fora disso fica pendente para um administrador.
 */
final class IdentityLinker
{
    public function resolve(Claims $claims): User
    {
        $user = DB::transaction(function () use ($claims) {
            $identity = UserIdentity::firstOrCreate(
                ['provider' => $claims->provider, 'subject' => $claims->subject],
                ['name' => $claims->name, 'email' => $claims->email],
            );

            if ($identity->user_id === null && $claims->emailVerified && $claims->email) {
                $identity->user_id = (User::firstWhere('email', $claims->email) ?? $this->register($claims))?->id;
            }

            $identity->fill(['name' => $claims->name, 'email' => $claims->email, 'last_login_at' => now()])->save();

            return $identity->user;
        });

        if (!$user) {
            throw new IdentityException('Seu acesso foi registrado e espera a liberação de um administrador do SICODESK.');
        }

        if (!$user->active) {
            throw new IdentityException('Seu acesso ao SICODESK está desativado. Fale com um administrador.');
        }

        return $user;
    }

    /** Primeiro acesso: entra como solicitante. Sem região informada, um administrador precisa dizer qual é. */
    private function register(Claims $claims): ?User
    {
        return $claims->regions === [] ? null : User::create([
            'name'         => $claims->name,
            'email'        => $claims->email,
            'registration' => $claims->registration,
            'company'      => $claims->company,
            'roles'        => [Role::Requester->value],
            'regions'      => $claims->regions,
        ]);
    }
}
