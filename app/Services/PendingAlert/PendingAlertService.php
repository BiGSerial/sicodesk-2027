<?php

namespace App\Services\PendingAlert;

use App\Enums\{Role, TicketStatus};
use App\Models\{PendingAlertState, Ticket, User};
use App\Services\Sla\WorkCalendar;
use Carbon\{CarbonImmutable, CarbonInterface};
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;

/**
 * Aviso diário de pendências, no padrão da família SICODE: o que está com a pessoa e venceu, vence hoje ou no próximo dia útil. Abre
 * em qualquer tela, uma vez por dia, e insiste até ela confirmar. O prazo é o do próprio chamado, no calendário da unidade:
 *
 *  - atendente: chamados com ele em atendimento, pelo prazo de solução (o relógio parado não conta);
 *  - gestor: chamados novos das unidades dele, pelo prazo de triagem;
 *  - solicitante: chamados que esperam a resposta dele (sem prazo: o relógio está parado por ele).
 *
 * Não vale na visão de outro usuário.
 */
class PendingAlertService
{
    /** Quantos dias úteis antes do vencimento a pendência já entra. */
    public const DAYS_BEFORE = 1;

    /** Depois de abrir uma pendência, o aviso espera este tempo antes de insistir. */
    public const SNOOZE_MINUTES = 30;

    /** O aviso ainda pode aparecer agora? Barato: roda em toda página. */
    public function shouldAsk(?User $user): bool
    {
        if (!$user || session('impersonate')) {
            return false;
        }

        // Está em toda página: sem a tabela (código novo antes da migration) o aviso só não aparece.
        try {
            $state = PendingAlertState::where('user_id', $user->id)->first();
        } catch (QueryException $e) {
            report($e);

            return false;
        }

        return !$state?->confirmed_on?->isToday() && !$state?->snoozed_until?->isFuture();
    }

    /** @return Collection<int, PendingItem> vencidas primeiro, da mais atrasada para a mais folgada */
    public function itemsFor(User $user, ?CarbonInterface $now = null): Collection
    {
        $now = CarbonImmutable::instance($now ?? now());

        return collect([...$this->solving($user, $now), ...$this->triage($user, $now), ...$this->answers($user)])
            ->filter(fn (PendingItem $item) => $item->daysLeft <= self::DAYS_BEFORE)
            ->sortBy([fn (PendingItem $a, PendingItem $b) => [$a->daysLeft, $a->note] <=> [$b->daysLeft, $b->note]])
            ->values();
    }

    /** "Estou ciente": volta só no dia seguinte, se ainda houver pendência. */
    public function confirm(User $user): void
    {
        $this->save($user, ['confirmed_on' => today(), 'snoozed_until' => null]);
    }

    /** A pessoa foi resolver uma pendência: o aviso dá um tempo. */
    public function snooze(User $user): void
    {
        $this->save($user, ['snoozed_until' => now()->addMinutes(self::SNOOZE_MINUTES)]);
    }

    /**
     * Dias úteis entre hoje e o vencimento, no calendário da unidade: 0 = hoje, 1 = próximo dia útil, -1 = venceu no dia útil anterior.
     */
    public static function daysUntil(CarbonInterface $due, CarbonInterface $now, WorkCalendar $calendar): int
    {
        $today = CarbonImmutable::instance($now)->startOfDay();
        $day   = CarbonImmutable::instance($due)->startOfDay();

        if ($day->equalTo($today)) {
            return $due < $now ? -1 : 0;
        }

        [$from, $to, $sign] = $day > $today ? [$today, $day, 1] : [$day, $today, -1];
        $count              = 0;

        for ($cursor = $from->addDay(); $cursor <= $to; $cursor = $cursor->addDay()) {
            $count += $calendar->isWorkingDay($cursor) ? 1 : 0;
        }

        return $sign * max(1, $count);
    }

    private function save(User $user, array $data): void
    {
        if (!session('impersonate')) {
            PendingAlertState::updateOrCreate(['user_id' => $user->id], $data);
        }
    }

    /** @return list<PendingItem> */
    private function solving(User $user, CarbonImmutable $now): array
    {
        if (!$user->hasRole(Role::Agent)) {
            return [];
        }

        return Ticket::whereHas('assignees', fn ($q) => $q->whereKey($user->id))
            ->whereIn('status', [TicketStatus::Queued, TicketStatus::InProgress])->whereNotNull('solution_due_at')
            ->where('solution_due_at', '<', $now->addWeek())->get(['id', 'code', 'title', 'region', 'solution_due_at'])
            ->map(fn (Ticket $t) => new PendingItem('solve', $t->title, $t->code, 'Resolver o chamado', self::daysUntil($t->solution_due_at, $now, WorkCalendar::for($t->region)), route('tickets.show', $t)))
            ->all();
    }

    /** @return list<PendingItem> */
    private function triage(User $user, CarbonImmutable $now): array
    {
        if (!$user->isManager()) {
            return [];
        }

        return Ticket::whereIn('region', $user->regions)->where('status', TicketStatus::New)->whereNotNull('triage_due_at')
            ->where('triage_due_at', '<', $now->addWeek())->get(['id', 'code', 'title', 'region', 'triage_due_at'])
            ->map(fn (Ticket $t) => new PendingItem('triage', $t->title, $t->code, 'Triar o chamado', self::daysUntil($t->triage_due_at, $now, WorkCalendar::for($t->region)), route('tickets.show', $t)))
            ->all();
    }

    /** @return list<PendingItem> */
    private function answers(User $user): array
    {
        return Ticket::where('requester_id', $user->id)->where('status', TicketStatus::Waiting)->get(['id', 'code', 'title'])
            ->map(fn (Ticket $t) => new PendingItem('answer', $t->title, $t->code, 'A equipe espera a sua resposta', 0, route('tickets.show', $t), 'Espera você'))
            ->all();
    }
}
