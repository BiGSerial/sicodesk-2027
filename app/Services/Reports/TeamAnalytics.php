<?php

namespace App\Services\Reports;

use App\Enums\{Role, TicketStatus};
use App\Models\{Article, Setting, Ticket, User};
use App\Services\Sla\WorkCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Desempenho ponderado pela dificuldade. Regras:
 *  - só conta chamado Concluído, na data da conclusão; reabrir não dá ponto de novo;
 *  - pontos e SLA são divididos pela participação de cada pessoa;
 *  - ritmo usa dias úteis disponíveis (sem feriado, férias ou ausência) até hoje;
 *  - tempo compara com a mediana de chamados do MESMO grau; só conta "Em atendimento", então espera não pesa;
 *  - grau ou pessoa com menos chamados que o mínimo não recebe comparação;
 *  - sem nota única e sem ranking: a lista sai em ordem alfabética.
 */
final class TeamAnalytics
{
    private readonly int $minSample;

    public function __construct(private readonly User $viewer, private readonly Period $period, private readonly string $region = '')
    {
        $this->minSample = Setting::value('min_sample');
    }

    /** @return array{people: array<int, array<string, mixed>>, team: array<string, mixed>, difficulties: array<int, array<string, mixed>>, min_sample: int} */
    public function all(): array
    {
        $regions = $this->region !== '' ? array_intersect([$this->region], $this->viewer->regions) : $this->viewer->regions;
        $done    = Ticket::where('status', TicketStatus::Done)->whereBetween('closed_at', [$this->period->from, $this->period->to])->whereIn('region', $regions)
            ->withSum(['periods as active_time' => fn ($q) => $q->where('status', TicketStatus::InProgress)], 'minutes')
            ->with(['assignees', 'difficulty:id,name'])->get();

        // Tempo de referência: mediana por grau, com amostra suficiente.
        $medians = $done->groupBy('points')->map(fn ($g) => $g->count() >= $this->minSample ? Stats::median($g->pluck('active_time')) : null);

        $people = User::withRole(Role::Agent)->orderBy('name')->with('absences')->get()
            ->filter(fn (User $u) => array_intersect($u->regions, $regions) !== [])
            ->map(fn (User $u) => $this->person($u, $done->filter(fn ($t) => $t->assignees->contains($u)), $medians))->values();

        return [
            'people'       => ($this->viewer->isManager() ? $people : $people->where('id', $this->viewer->id))->values()->all(),
            'team'         => $this->team($people, $done),
            'difficulties' => $done->groupBy('points')->sortKeys()->map(fn ($g, $points) => [
                'name' => $g->first()->difficulty->name, 'points' => $points, 'total' => $g->count(), 'median' => $medians[$points],
            ])->values()->all(),
            'min_sample' => $this->minSample,
        ];
    }

    /** @param Collection<int, Ticket> $tickets */
    private function person(User $user, Collection $tickets, Collection $medians): array
    {
        $share  = fn (Ticket $t) => $t->assignees->find($user->id)->pivot->share / 100;
        $points = $tickets->sum(fn ($t) => $t->points * $share($t));
        $timed  = $tickets->whereNotNull('sla_met');
        $days   = $this->availableDays($user);
        $ratios = $tickets->filter(fn ($t) => ($medians[$t->points] ?? 0) > 0)->map(fn ($t) => $t->active_time / $medians[$t->points]);

        return [
            'id'        => $user->id,
            'name'      => $user->name,
            'tickets'   => $tickets->count(),
            'points'    => round($points, 1),
            'days'      => $days,
            'pace'      => $days > 0 ? round($points / $days, 2) : null,
            'sla'       => Stats::percent($timed->where('sla_met', true)->sum(fn ($t) => $t->points * $share($t)), $timed->sum(fn ($t) => $t->points * $share($t))),
            'time'      => $ratios->count() >= $this->minSample ? round(Stats::median($ratios), 2) : null,
            'rework'    => Stats::percent($tickets->where('rework_count', '>', 0)->sum(fn ($t) => $t->points * $share($t)), $points),
            'articles'  => Article::where('author_id', $user->id)->where('status', 'published')->whereBetween('published_at', [$this->period->from, $this->period->to])->count(),
            'small'     => $tickets->count() < $this->minSample,
            'by_points' => $tickets->countBy('points')->all(),
        ];
    }

    private function team(Collection $people, Collection $done): array
    {
        $days  = $people->sum('days');
        $timed = $done->whereNotNull('sla_met');

        return [
            'tickets' => $done->count(),
            'points'  => (int) $done->sum('points'),
            'pace'    => $days > 0 ? round($people->sum('points') / $days, 2) : null,
            'sla'     => Stats::percent($timed->where('sla_met', true)->sum('points'), $timed->sum('points')),
            'rework'  => Stats::percent($done->where('rework_count', '>', 0)->sum('points'), $done->sum('points')),
        ];
    }

    private function availableDays(User $user): int
    {
        $calendar = WorkCalendar::for($user->regions[0]);
        $start    = $this->period->from->max(CarbonImmutable::instance($user->created_at)->startOfDay());
        $days     = 0;

        for ($day = $start; $day <= $this->period->to; $day = $day->addDay()) {
            $away = $user->absences->contains(fn ($a) => $a->starts_on->toDateString() <= $day->toDateString() && $a->ends_on->toDateString() >= $day->toDateString());
            $days += !$away && $calendar->isWorkingDay($day) ? 1 : 0;
        }

        return $days;
    }
}
