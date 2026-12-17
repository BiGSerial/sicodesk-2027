<?php

namespace App\Console\Commands;

use App\Enums\TicketStatus;
use App\Models\{Setting, Ticket};
use App\Services\Sla\{SlaClock, WorkCalendar};
use App\Services\Tickets\{TicketFlow, TicketNotifier};
use Illuminate\Console\Command;

/** Rotina da agenda: avisos de prazo, encerramento por falta de resposta e revisão do que está em espera. */
class TendTickets extends Command
{
    protected $signature = 'desk:rotina';

    protected $description = 'Avisa prazos em 75% e 100%, encerra validações sem resposta e lembra chamados em espera';

    public function handle(SlaClock $clock, TicketFlow $flow, TicketNotifier $notifier): int
    {
        $alerts = $closed = 0;

        Ticket::whereIn('status', [TicketStatus::Queued, TicketStatus::InProgress])->where('sla_alert', '<', 100)->whereNotNull('solution_due_at')
            ->eachById(function (Ticket $ticket) use ($clock, $notifier, &$alerts) {
                $level = match (true) {
                    $ticket->isLate()                                                   => 100,
                    $ticket->solution_minutes === null                                  => 0,
                    $clock->consumed($ticket, now()) >= $ticket->solution_minutes * .75 => 75,
                    default                                                             => 0,
                };

                if ($level <= $ticket->sla_alert) {
                    return;
                }

                // Direto na tabela: a rotina não pode sobrescrever uma ação feita no mesmo instante.
                Ticket::whereKey($ticket->id)->toBase()->update(['sla_alert' => $level]);
                $title = $level === 100 ? 'Prazo vencido' : 'Prazo chegando ao fim';
                $text  = "{$ticket->title} · vencimento {$ticket->solution_due_at->format('d/m/Y H:i')}";
                $notifier->team($ticket, null, $title, $text);

                if ($ticket->assignee_id) {
                    $notifier->managers($ticket, null, $title, $text);
                }

                $alerts++;
            });

        Ticket::where('status', TicketStatus::Validation)->whereNotNull('resolved_at')->eachById(function (Ticket $ticket) use ($flow, &$closed) {
            if (WorkCalendar::for($ticket->region)->addDays($ticket->resolved_at, Setting::value('auto_close_days'))->isPast()) {
                $flow->autoClose($ticket);
                $closed++;
            }
        });

        // Lembra uma vez: depois de avisar, a data de revisão é limpa.
        Ticket::where('status', TicketStatus::OnHold)->whereDate('hold_review_on', '<=', today())->eachById(function (Ticket $ticket) use ($notifier) {
            Ticket::whereKey($ticket->id)->toBase()->update(['hold_review_on' => null]);
            $notifier->managers($ticket, null, 'Revisar chamado em espera', $ticket->title);
        });

        $this->info("{$alerts} aviso(s) de prazo, {$closed} encerramento(s) automático(s).");

        return self::SUCCESS;
    }
}
