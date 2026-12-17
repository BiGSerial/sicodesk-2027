<?php

namespace App\Services\Sla;

use App\Enums\{Nature, TicketStatus};
use App\Models\{SlaPolicy, Ticket};
use Carbon\{CarbonImmutable, CarbonInterface};

/**
 * Relógios do chamado. Cada situação é um trecho em `ticket_periods`; o consumo do prazo é a soma dos trechos que correm,
 * então qualquer prazo pode ser refeito e explicado. Só altera atributos: quem grava o chamado é a ação.
 */
final class SlaClock
{
    public function open(Ticket $ticket, CarbonInterface $at): void
    {
        $policy = SlaPolicy::for($ticket->priority);

        $ticket->triage_due_at = WorkCalendar::for($ticket->region)->add($at, $policy->triage_minutes);
    }

    /** Fecha o trecho atual, abre o da nova situação e refaz o vencimento. */
    public function move(Ticket $ticket, TicketStatus $to, CarbonInterface $at): void
    {
        $calendar = WorkCalendar::for($ticket->region);

        $ticket->periods()->whereNull('ended_at')->get()
            ->each(fn ($period) => $period->update(['ended_at' => $at, 'minutes' => $calendar->between($period->started_at, $at)]));

        if ($to->isOpen()) {
            $ticket->periods()->create(['status' => $to, 'running' => $to->running(), 'started_at' => $at]);
        }

        $ticket->status = $to;
        $this->refresh($ticket, $at);
    }

    /** Aplica o prazo da natureza e da prioridade atuais, descontando o que já foi consumido. */
    public function apply(Ticket $ticket, CarbonInterface $at): void
    {
        $ticket->solution_minutes = $ticket->nature === Nature::Improvement
            ? null
            : SlaPolicy::for($ticket->priority)->solutionFor($ticket->nature);
        $ticket->sla_alert = 0;

        $this->refresh($ticket, $at);
    }

    public function refresh(Ticket $ticket, CarbonInterface $at): void
    {
        $calendar = WorkCalendar::for($ticket->region);

        // Melhoria: vale a data combinada, que não para com pausa.
        if ($ticket->nature === Nature::Improvement) {
            $ticket->solution_due_at = $ticket->agreed_date && $ticket->status->isOpen() ? $calendar->endOfDay($ticket->agreed_date) : null;
            $ticket->sla_breached    = $ticket->solution_due_at !== null && $ticket->solution_due_at < $at;

            return;
        }

        if ($ticket->solution_minutes === null) {
            return;
        }

        $consumed = $this->consumed($ticket, $at);

        $ticket->sla_breached    = $consumed > $ticket->solution_minutes;
        $ticket->solution_due_at = $ticket->status->running() ? $this->dueAt($ticket, $calendar) : null;
    }

    /** Minutos úteis já gastos do prazo de solução. */
    public function consumed(Ticket $ticket, CarbonInterface $at): int
    {
        $calendar = WorkCalendar::for($ticket->region);

        return (int) $ticket->periods()->where('running', true)->get()
            ->sum(fn ($period) => $period->minutes ?? $calendar->between($period->started_at, $at));
    }

    /** Percorre os trechos: funciona também quando o prazo já venceu (devolve o momento em que venceu). */
    private function dueAt(Ticket $ticket, WorkCalendar $calendar): ?CarbonImmutable
    {
        $left = $ticket->solution_minutes;

        foreach ($ticket->periods()->where('running', true)->orderBy('started_at')->orderBy('id')->get() as $period) {
            if ($period->ended_at === null || $period->minutes >= $left) {
                return $calendar->add($period->started_at, $left);
            }

            $left -= $period->minutes;
        }

        return null;
    }
}
