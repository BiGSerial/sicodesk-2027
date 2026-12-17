<?php

namespace App\Support\Tours;

use App\Models\{User, UserTour};
use Illuminate\Database\QueryException;

/** Qual tutorial a página oferece ao usuário e o registro de quem já viu (docs/TOURS.md). */
class TourService
{
    public function __construct(private readonly TourRegistry $registry)
    {
    }

    /**
     * Tours da página, do primeiro ao último; `auto` = abre sozinho (novidade na validade que o usuário não viu nesta versão).
     * Em visão de outro usuário nada abre sozinho: o tutorial é da pessoa.
     *
     * @return list<array{key: string, version: int, topic: string, title: string, modal: ?string, summary: string, auto: bool, seen: bool, demo: ?string, intro: array{title: string, text: string}|null, steps: list<array<string, string>>}>
     */
    public function forPage(User $user, ?string $route): array
    {
        $tours = $this->registry->forRoute($route);

        if ($tours === []) {
            return [];
        }

        // O tutorial é acessório e está no topo de toda página: sem a tabela (código novo antes da migration) ele só não abre sozinho.
        try {
            $seen = UserTour::query()->where('user_id', $user->id)->whereIn('tour_key', array_map(fn (Tour $t) => $t->key, $tours))->pluck('version', 'tour_key');
        } catch (QueryException $e) {
            report($e);
            $seen = null;
        }

        return array_map(fn (Tour $t) => [
            'key'     => $t->key,
            'version' => $t->version,
            'topic'   => $t->topic,
            'title'   => $t->title,
            'modal'   => $t->modal,
            'summary' => $t->summary,
            'auto'    => $seen !== null && !session('impersonate') && $t->isFresh() && (int) ($seen[$t->key] ?? 0) < $t->version,
            'seen'    => (int) ($seen[$t->key] ?? 0) >= $t->version,
            'demo'    => $t->demoView(),
            'intro'   => $t->intro,
            'steps'   => $t->steps,
        ], $tours);
    }

    /** Rever pelo "?" e pular não apaga que a pessoa já tinha concluído a mesma versão. */
    public function record(User $user, Tour $tour, string $status, int $lastStep): void
    {
        if (session('impersonate')) {
            return;
        }

        $row = UserTour::query()->firstOrNew(['user_id' => $user->id, 'tour_key' => $tour->key]);

        if ($row->exists && $row->version >= $tour->version && $row->status === UserTour::DONE) {
            return;
        }

        $row->fill(['version' => $tour->version, 'status' => $status, 'last_step' => min($lastStep, count($tour->steps)), 'seen_at' => now()])->save();
    }
}
