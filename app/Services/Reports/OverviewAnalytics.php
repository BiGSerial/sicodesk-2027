<?php

namespace App\Services\Reports;

use App\Enums\{Nature, Priority, TicketStatus};
use App\Models\{Category, Team, Ticket, Unit, User};
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Números do painel analítico. Tela e Excel leem daqui. Regras:
 *  - "aberto" conta pela data de abertura; "concluído", pela data de conclusão, e só situação Concluído;
 *  - cumprimento do SLA = concluídos no prazo ÷ concluídos com prazo (melhoria fica fora);
 *  - tempo de solução = minutos úteis com o relógio correndo: espera do solicitante não entra;
 *  - fila, vencidos e idade são a situação de agora, sem o filtro de período;
 *  - a comparação usa o período imediatamente anterior, com o mesmo número de dias.
 */
final class OverviewAnalytics
{
    /** Filtros aceitos, na ordem em que aparecem. */
    public const FILTERS = ['region', 'team', 'category', 'subcategory', 'topic', 'nature', 'priority', 'assignee'];

    /** @param array<string, string> $filters */
    public function __construct(private readonly User $user, private readonly Period $period, private readonly array $filters = [])
    {
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        $done = $this->done($this->period);

        return [
            'summary'  => $this->summary($this->period, $done),
            'previous' => $this->summary($this->previousPeriod(), $this->done($this->previousPeriod()), light: true),
            'weekly'   => $this->weekly($done),
            'catalog'  => $this->catalog(),
            'teams'    => $this->teams($done),
            'units'    => $this->units(),
            'arrivals' => $this->arrivals(),
            'natures'  => $this->natures($done),
            'heat'     => $this->heat($done),
            'causes'   => $this->causes($done),
            'age'      => $this->age(),
            'statuses' => $this->statuses($done),
        ];
    }

    public function previousPeriod(): Period
    {
        $days = (int) $this->period->from->diffInDays($this->period->to) + 1;

        return new Period($this->period->from->subDays($days)->startOfDay(), $this->period->from->subDay()->endOfDay());
    }

    /** O nível do catálogo que o gráfico mostra agora: categoria, subcategoria da escolhida ou sub-tópico. */
    public function catalogLevel(): string
    {
        return match (true) {
            ($this->filters['subcategory'] ?? '') !== '' => 'topic',
            ($this->filters['category'] ?? '') !== ''    => 'subcategory',
            default                                      => 'category',
        };
    }

    private function query(): Builder
    {
        $f = $this->filters;

        return Ticket::query()->whereIn('tickets.region', $this->user->regions)
            ->when($f['region'] ?? '', fn ($q, $v) => $q->where('tickets.region', $v))
            ->when($f['team'] ?? '', fn ($q, $v) => $v === 'none' ? $q->whereNull('team_id') : $q->where('team_id', $v))
            ->when($f['category'] ?? '', fn ($q, $v) => $q->where('category_id', $v))
            ->when($f['subcategory'] ?? '', fn ($q, $v) => $q->where('subcategory_id', $v))
            ->when($f['topic'] ?? '', fn ($q, $v) => $q->where('topic_id', $v))
            ->when($f['nature'] ?? '', fn ($q, $v) => $q->where('nature', $v))
            ->when($f['priority'] ?? '', fn ($q, $v) => $q->where('priority', $v))
            ->when($f['assignee'] ?? '', fn ($q, $v) => $q->whereHas('assignees', fn ($a) => $a->whereKey($v)));
    }

    /** @return Collection<int, Ticket> */
    private function done(Period $period): Collection
    {
        return $this->query()->where('status', TicketStatus::Done)->whereBetween('closed_at', [$period->from, $period->to])
            ->withSum(['periods as solution_time' => fn ($q) => $q->where('running', true)], 'minutes')
            ->with(['category:id,name', 'subcategory:id,name', 'resolution.rootCause:id,name'])->get();
    }

    /** @return array<string, mixed> */
    private function summary(Period $period, Collection $done, bool $light = false): array
    {
        $timed = $done->whereNotNull('sla_met');
        $base  = [
            'opened' => $this->query()->whereBetween('created_at', [$period->from, $period->to])->count(),
            'done'   => $done->count(),
            'points' => (int) $done->sum('points'),
            'sla'    => Stats::percent($timed->where('sla_met', true)->count(), $timed->count()),
            'median' => Stats::median($timed->pluck('solution_time')),
        ];

        return $light ? $base : $base + [
            'open'     => $this->query()->open()->count(),
            'late'     => $this->query()->late()->count(),
            'free'     => $this->query()->where('status', TicketStatus::Queued)->whereNull('assignee_id')->count(),
            'sla_base' => $timed->count(),
            'reopened' => Stats::percent($done->where('reopen_count', '>', 0)->count(), $done->count()),
            'rejected' => $this->query()->where('status', TicketStatus::Rejected)->whereBetween('closed_at', [$period->from, $period->to])->count(),
        ];
    }

    /** Entrada × saída por semana, saldo em aberto e SLA da semana. Rejeitado e cancelado também saem da fila. */
    private function weekly(Collection $done): array
    {
        $from   = $this->period->from;
        $opened = $this->query()->whereBetween('created_at', [$from, $this->period->to])->pluck('created_at');
        $closed = $this->query()->whereNotNull('closed_at')->whereBetween('closed_at', [$from, $this->period->to])->pluck('closed_at');
        $stock  = $this->query()->where('created_at', '<', $from)->where(fn ($q) => $q->whereNull('closed_at')->orWhere('closed_at', '>=', $from))->count();
        $week   = fn ($date) => CarbonImmutable::instance($date)->startOfWeek(CarbonImmutable::MONDAY)->toDateString();
        $in     = $opened->countBy($week);
        $out    = $closed->countBy($week);
        $sla    = $done->whereNotNull('sla_met')->groupBy(fn ($t) => $week($t->closed_at));
        $rows   = [];

        for ($monday = $from->startOfWeek(CarbonImmutable::MONDAY); $monday <= $this->period->to; $monday = $monday->addWeek()) {
            $key = $monday->toDateString();
            $stock += ($in[$key] ?? 0) - ($out[$key] ?? 0);
            $timed  = $sla[$key] ?? collect();
            $rows[] = ['week' => $monday, 'opened' => $in[$key] ?? 0, 'closed' => $out[$key] ?? 0, 'stock' => $stock,
                'sla'         => Stats::percent($timed->where('sla_met', true)->count(), $timed->count())];
        }

        return $rows;
    }

    /** Abertos no período no nível atual do catálogo, com quantos estão abertos e vencidos agora. */
    private function catalog(): array
    {
        $column = ['category' => 'category_id', 'subcategory' => 'subcategory_id', 'topic' => 'topic_id'][$this->catalogLevel()];
        $base   = $this->query()->toBase()->selectRaw("{$column} as id, count(*) as total")->groupBy($column);
        $opened = (clone $base)->whereBetween('created_at', [$this->period->from, $this->period->to])->pluck('total', 'id');
        $now    = $this->query()->open()->toBase()->selectRaw("{$column} as id, count(*) as total")->groupBy($column)->pluck('total', 'id');
        $names  = Category::whereIn('id', $opened->keys()->merge($now->keys())->filter())->get(['id', 'name', 'icon'])->keyBy('id');
        $blank  = fn ($id) => $id === null || $id === '';

        return $opened->keys()->merge($now->keys())->unique()->map(fn ($id) => [
            'id'   => $blank($id) ? 'none' : (string) $id, 'name' => $blank($id) ? 'Sem detalhe' : ($names[$id]->name ?? '—'),
            'icon' => $blank($id) ? null : ($names[$id]->icon ?? null), 'opened' => (int) ($opened[$id] ?? 0), 'open' => (int) ($now[$id] ?? 0),
        ])->sortByDesc('opened')->values()->all();
    }

    /** Uma linha por equipe: carga de agora e entrega do período. */
    private function teams(Collection $done): array
    {
        $open   = $this->query()->open()->toBase()->selectRaw('team_id, count(*) as total')->groupBy('team_id')->pluck('total', 'team_id');
        $late   = $this->query()->late()->toBase()->selectRaw('team_id, count(*) as total')->groupBy('team_id')->pluck('total', 'team_id');
        $opened = $this->query()->whereBetween('created_at', [$this->period->from, $this->period->to])->toBase()->selectRaw('team_id, count(*) as total')->groupBy('team_id')->pluck('total', 'team_id');
        $byTeam = $done->groupBy(fn ($t) => (string) $t->team_id);
        $teams  = Team::orderBy('position')->orderBy('name')->get(['id', 'name', 'tone', 'icon']);
        $rows   = $teams->map(fn ($t) => ['id' => (string) $t->id, 'name' => $t->name, 'tone' => $t->tone, 'icon' => $t->icon])
            ->push(['id' => 'none', 'name' => 'Sem equipe', 'tone' => 'muted', 'icon' => 'ri-question-line']);

        return $rows->map(function (array $team) use ($open, $late, $opened, $byTeam) {
            $key   = $team['id'] === 'none' ? '' : $team['id'];
            $items = $byTeam[$key] ?? collect();
            $timed = $items->whereNotNull('sla_met');

            return $team + ['open' => (int) ($open[$key] ?? 0), 'late' => (int) ($late[$key] ?? 0), 'opened' => (int) ($opened[$key] ?? 0), 'done' => $items->count(),
                'points'           => (int) $items->sum('points'), 'sla' => Stats::percent($timed->where('sla_met', true)->count(), $timed->count()), 'median' => Stats::median($timed->pluck('solution_time'))];
        })->filter(fn ($r) => $r['open'] + $r['opened'] + $r['done'] > 0)->values()->all();
    }

    private function units(): array
    {
        $opened = $this->query()->whereBetween('created_at', [$this->period->from, $this->period->to])->toBase()->selectRaw('region, count(*) as total')->groupBy('region')->pluck('total', 'region');
        $open   = $this->query()->open()->toBase()->selectRaw('region, count(*) as total')->groupBy('region')->pluck('total', 'region');

        return collect($this->user->regions)->map(fn ($code) => ['code' => $code, 'name' => Unit::nameOf($code), 'opened' => (int) ($opened[$code] ?? 0), 'open' => (int) ($open[$code] ?? 0)])
            ->filter(fn ($u) => $u['opened'] + $u['open'] > 0)->sortByDesc('opened')->values()->all();
    }

    /** Chegada por dia da semana e hora (abertos no período): mostra quando a equipe mais é procurada. */
    private function arrivals(): array
    {
        $grid = array_fill(1, 7, array_fill(7, 13, 0)); // 7h às 19h; fora disso entra na ponta

        foreach ($this->query()->whereBetween('created_at', [$this->period->from, $this->period->to])->pluck('created_at') as $at) {
            $grid[$at->isoWeekday()][min(19, max(7, $at->hour))]++;
        }

        // Sábado e domingo só aparecem se houver chamado neles.
        foreach ([6, 7] as $day) {
            if (array_sum($grid[$day]) === 0) {
                unset($grid[$day]);
            }
        }

        return ['grid' => $grid, 'max' => max(1, ...array_map('max', $grid))];
    }

    /** Concluídos por mês e natureza, em quantidade e em pontos. */
    private function natures(Collection $done): array
    {
        $rows = [];

        for ($month = $this->period->from->startOfMonth(); $month <= $this->period->to; $month = $month->addMonth()) {
            $items  = $done->filter(fn ($t) => $t->closed_at->isSameMonth($month));
            $rows[] = ['month' => $month] + collect(Nature::cases())->mapWithKeys(fn ($n) => [$n->value => [
                'total' => $items->where('nature', $n)->count(), 'points' => (int) $items->where('nature', $n)->sum('points'),
            ]])->all();
        }

        return $rows;
    }

    /** Catálogo × causa raiz, só correção e sustentação: melhoria não tem "erro". A linha segue o nível do gráfico do catálogo. */
    private function heat(Collection $done): array
    {
        $label  = fn ($t) => $this->catalogLevel() === 'category' ? $t->category->name : ($t->subcategory?->name ?? 'Sem detalhe');
        $items  = $done->whereIn('nature', [Nature::Fix, Nature::Support])->filter(fn ($t) => $t->resolution);
        $causes = $items->countBy(fn ($t) => $t->resolution->rootCause->name)->sortDesc()->keys()->all();
        $rows   = $items->groupBy($label)->sortByDesc(fn ($g) => $g->count())
            ->map(fn ($g) => $g->countBy(fn ($t) => $t->resolution->rootCause->name)->all())->all();

        return ['causes' => $causes, 'rows' => $rows, 'max' => max([1, ...array_merge(...array_values(array_map('array_values', $rows)) ?: [[]])])];
    }

    private function causes(Collection $done): array
    {
        $items = $done->filter(fn ($t) => $t->resolution);

        return $items->groupBy(fn ($t) => $t->resolution->rootCause->name)
            ->map(fn ($g, $name) => ['cause' => $name, 'total' => $g->count(), 'points' => (int) $g->sum('points'), 'share' => Stats::percent($g->count(), $items->count())])
            ->sortByDesc('total')->values()->all();
    }

    /** Idade dos abertos por prioridade, em dias corridos. */
    private function age(): array
    {
        $open = $this->query()->open()->get(['id', 'priority', 'created_at']);

        return array_map(function (Priority $priority) use ($open) {
            $days = $open->where('priority', $priority)->map(fn ($t) => (int) $t->created_at->diffInDays(now()));

            return ['priority' => $priority, 'total' => $days->count(), 'd7' => $days->filter(fn ($d) => $d <= 7)->count(), 'd15' => $days->filter(fn ($d) => $d > 7 && $d <= 15)->count(),
                'd30'          => $days->filter(fn ($d) => $d > 15 && $d <= 30)->count(), 'more' => $days->filter(fn ($d) => $d > 30)->count()];
        }, Priority::cases());
    }

    /** Média de tempo útil que cada concluído passou em cada situação: mostra o gargalo. */
    private function statuses(Collection $done): array
    {
        if ($done->isEmpty()) {
            return [];
        }

        $sums = DB::table('ticket_periods')->whereIn('ticket_id', $done->pluck('id'))->groupBy('status')->selectRaw('status, sum(minutes) as minutes')->pluck('minutes', 'status');

        return collect(TicketStatus::open())->map(fn ($s) => ['status' => $s, 'minutes' => ($sums[$s->value] ?? 0) / $done->count()])->all();
    }
}
