<?php

namespace App\Support;

use App\Models\{Ticket, User};
use Illuminate\Support\Facades\Gate;

/**
 * O que a pessoa pode fazer com o chamado agora, na ordem de importância. Lista, ficha e quadro leem daqui.
 * `modal` abre formulário; sem ele, a ação roda direto.
 */
final class TicketActions
{
    /** ação => [permissão, rótulo, ícone, abre modal?] */
    private const ACTIONS = [
        'triage'       => ['triage', 'Triar', 'ri-filter-3-line', true],
        'claim'        => ['claim', 'Assumir', 'ri-hand', false],
        'start'        => ['start', 'Iniciar', 'ri-play-line', false],
        'resolve'      => ['resolve', 'Entregar solução', 'ri-check-line', true],
        'accept'       => ['accept', 'Confirmar solução', 'ri-check-double-line', false],
        'reopen'       => ['reopen', 'Ainda não resolveu', 'ri-restart-line', true],
        'release'      => ['release', 'Tirar da espera', 'ri-play-line', false],
        'resume'       => ['resume', 'Retomar', 'ri-play-line', false],
        'askRequester' => ['askRequester', 'Pedir informação', 'ri-question-line', true],
        'assign'       => ['assign', 'Definir responsável', 'ri-user-add-line', true],
        'classify'     => ['classify', 'Reclassificar', 'ri-price-tag-3-line', true],
        'priority'     => ['prioritize', 'Mudar prioridade', 'ri-flag-line', true],
        'agreedDate'   => ['prioritize', 'Mudar data combinada', 'ri-calendar-line', true],
        'difficulty'   => ['changeDifficulty', 'Mudar dificuldade', 'ri-scales-3-line', true],
        'moveToTop'    => ['prioritize', 'Levar ao topo da fila', 'ri-skip-up-line', false],
        'hold'         => ['hold', 'Colocar em espera', 'ri-pause-line', true],
        'unassign'     => ['assign', 'Devolver à fila', 'ri-user-unfollow-line', true],
        'rework'       => ['manage', 'Corrigir retrabalho', 'ri-loop-left-line', true],
        'reject'       => ['reject', 'Rejeitar', 'ri-close-circle-line', true],
        'cancel'       => ['cancel', 'Cancelar chamado', 'ri-forbid-line', true],
    ];

    /** @return array<string, array{label: string, icon: string, modal: bool}> */
    public static function for(User $user, Ticket $ticket): array
    {
        $gate    = Gate::forUser($user);
        $actions = [];

        foreach (self::ACTIONS as $key => [$ability, $label, $icon, $modal]) {
            $applies = match ($key) {
                'agreedDate' => $ticket->nature === \App\Enums\Nature::Improvement,
                'unassign'   => $ticket->assignee_id !== null,
                'rework'     => $ticket->reopen_count > 0,
                'moveToTop'  => $ticket->queue_position !== 1,
                default      => true,
            };

            if ($applies && $gate->allows($ability, $ticket)) {
                $actions[$key] = ['label' => $label, 'icon' => $icon, 'modal' => $modal];
            }
        }

        return $actions;
    }

    /** Ações que valem botão em destaque; as demais ficam no menu. */
    public static function isPrimary(string $key): bool
    {
        return in_array($key, ['triage', 'claim', 'start', 'resolve', 'accept', 'release', 'resume'], true);
    }
}
