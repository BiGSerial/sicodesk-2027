<?php

namespace App\Console\Commands;

use App\Models\{User, UserTour};
use Illuminate\Console\Command;

/** Faz os tutoriais de novidades abrirem de novo para um usuário (teste e suporte). */
class ResetTours extends Command
{
    protected $signature = 'tours:reset {email : E-mail do usuário} {--tour= : Só este tutorial (chave do TourRegistry)}';

    protected $description = 'Tutoriais de novidades: esquece o que o usuário já viu';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (!$user) {
            $this->error('Usuário não encontrado.');

            return self::FAILURE;
        }

        $total = UserTour::query()->where('user_id', $user->id)->when($this->option('tour'), fn ($q, $key) => $q->where('tour_key', $key))->delete();
        $this->info("{$total} tutorial(is) vão abrir de novo para {$user->name}.");

        return self::SUCCESS;
    }
}
