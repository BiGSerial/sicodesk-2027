<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\{Audit, User};
use App\Models\Unit;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'desk:administrador {nome} {email}';

    protected $description = 'Cria o administrador ou dá esse perfil a quem já existe';

    public function handle(): int
    {
        $email = mb_strtolower(trim($this->argument('email')));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('E-mail inválido.');

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $email], ['name' => $this->argument('nome'), 'roles' => [], 'regions' => Unit::codes()]);
        $user->fill(['roles' => array_values(array_unique([...$user->roles, Role::Admin->value])), 'active' => true])->save();
        Audit::record('Administrador definido pelo terminal', $user->name, ['email' => $email]);
        $this->info("{$user->name} é administrador.");

        return self::SUCCESS;
    }
}
