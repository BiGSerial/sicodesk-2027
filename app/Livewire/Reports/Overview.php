<?php

namespace App\Livewire\Reports;

use App\Enums\{Nature, Priority, Role};
use App\Models\{Category, Setting, Team, Unit, User};
use App\Services\Reports\{ExcelReport, OverviewAnalytics, Period, ReportCharts, Stats};
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Painel analítico. Só filtros e cliques aqui; os números vêm do `OverviewAnalytics` e os gráficos do `ReportCharts`. */
class Overview extends Component
{
    #[Url(as: 'de')]
    public string $from = '';

    #[Url(as: 'ate')]
    public string $to = '';

    /** @var array<string, string> */
    #[Url(as: 'f', except: [])]
    public array $filters = [];

    public function mount(): void
    {
        $this->preset($this->from === '' && $this->to === '' ? 90 : 0);
    }

    public function preset(int $days): void
    {
        $period     = $days > 0 ? Period::from(today()->subDays($days - 1)->toDateString(), null) : Period::from($this->from, $this->to);
        $this->from = $period->from->toDateString();
        $this->to   = $period->to->toDateString();
    }

    /** Clique num gráfico: a barra vira filtro. No catálogo, desce um nível (categoria › subcategoria › sub-tópico). */
    public function drill(string $chart, string $key): void
    {
        if ($key === 'none' && $chart === 'catalog') {
            return;
        }

        match ($chart) {
            'catalog' => $this->filters[(new OverviewAnalytics(auth()->user(), $this->period(), $this->clean()))->catalogLevel()] = $key,
            'teams'   => $this->filters['team']                                                                                   = $key,
            'units'   => $this->filters['region']                                                                                 = $key,
            default   => null,
        };
    }

    /** Tira um filtro. Tirar um nível do catálogo tira também os de baixo. */
    public function unfilter(string $key): void
    {
        $chain         = ['category', 'subcategory', 'topic'];
        $drop          = in_array($key, $chain, true) ? array_slice($chain, array_search($key, $chain, true)) : [$key];
        $this->filters = array_diff_key($this->filters, array_flip($drop));
    }

    public function updatedFilters(mixed $value, string $key): void
    {
        if ($key === 'category') {
            unset($this->filters['subcategory'], $this->filters['topic']);
        }

        if ($key === 'subcategory') {
            unset($this->filters['topic']);
        }
    }

    public function clear(): void
    {
        $this->filters = [];
        $this->preset(90);
    }

    public function export(): BinaryFileResponse
    {
        $d = $this->analytics()->all();
        $s = $d['summary'];

        return ExcelReport::download('Painel analítico', auth()->user(), [
            'Resumo' => [['Indicador', 'Valor', 'Período anterior'], [['Em aberto agora', $s['open'], null], ['Vencidos agora', $s['late'], null], ['Sem responsável agora', $s['free'], null],
                ['Abertos no período', $s['opened'], $d['previous']['opened']], ['Concluídos no período', $s['done'], $d['previous']['done']], ['Pontos concluídos', $s['points'], $d['previous']['points']],
                ['Cumprimento do SLA (%)', $s['sla'], $d['previous']['sla']], ['Tempo mediano de solução (dias úteis)', $s['median'] === null ? null : round($s['median'] / 480, 2), $d['previous']['median'] === null ? null : round($d['previous']['median'] / 480, 2)],
                ['Reabertos (%)', $s['reopened'], null], ['Rejeitados', $s['rejected'], null]]],
            'Semanas'            => [['Semana', 'Abertos', 'Encerrados', 'Em aberto no fim', 'SLA (%)'], array_map('array_values', $d['weekly'])],
            'Catalogo'           => [['Item', 'Abertos no período', 'Em aberto agora'], array_map(fn ($r) => [$r['name'], $r['opened'], $r['open']], $d['catalog'])],
            'Equipes'            => [['Equipe', 'Em aberto', 'Vencidos', 'Abertos no período', 'Concluídos', 'Pontos', 'SLA (%)', 'Mediana (min úteis)'], array_map(fn ($r) => [$r['name'], $r['open'], $r['late'], $r['opened'], $r['done'], $r['points'], $r['sla'], $r['median']], $d['teams'])],
            'Unidades'           => [['Unidade', 'Abertos no período', 'Em aberto agora'], array_map(fn ($r) => [$r['name'], $r['opened'], $r['open']], $d['units'])],
            'Natureza'           => [['Mês', ...collect(Nature::cases())->flatMap(fn ($n) => [$n->label(), $n->label() . ' (pt)'])], array_map(fn ($r) => [$r['month'], ...collect(Nature::cases())->flatMap(fn ($n) => [$r[$n->value]['total'], $r[$n->value]['points']])], $d['natures'])],
            'Catalogo x causa'   => [['Item', ...$d['heat']['causes']], collect($d['heat']['rows'])->map(fn ($r, $m) => [$m, ...array_map(fn ($c) => $r[$c] ?? 0, $d['heat']['causes'])])->values()->all()],
            'Causas'             => [['Causa raiz', 'Chamados', 'Pontos', '%'], array_map('array_values', $d['causes'])],
            'Idade'              => [['Prioridade', 'Total', 'Até 7 dias', '8 a 15', '16 a 30', 'Mais de 30'], array_map(fn ($r) => [$r['priority']->label(), $r['total'], $r['d7'], $r['d15'], $r['d30'], $r['more']], $d['age'])],
            'Tempo por situacao' => [['Situação', 'Média (horas úteis)'], array_map(fn ($r) => [$r['status']->label(), round($r['minutes'] / 60, 2)], $d['statuses'])],
        ], ['Período' => $this->period()->label()] + collect($this->chips())->pluck('value', 'label')->all());
    }

    public function render(): View
    {
        $analytics = $this->analytics();
        $data      = $analytics->all();
        $target    = (float) Setting::value('sla_target');
        $charts    = [
            'flow'          => ReportCharts::flow($data['weekly']),
            'sla'           => ReportCharts::sla($data['weekly'], $target),
            'catalog'       => ReportCharts::clickBars($data['catalog'], '#263cc8'),
            'teams'         => ReportCharts::teamLoad($data['teams']),
            'units'         => ReportCharts::clickBars(array_map(fn ($u) => ['id' => $u['code']] + $u, $data['units']), '#0f766e'),
            'natures'       => ReportCharts::natures($data['natures'], 'total'),
            'naturesPoints' => ReportCharts::natures($data['natures'], 'points'),
            'age'           => ReportCharts::age($data['age']),
        ];
        $this->dispatch('my-panel:charts', charts: $charts);

        return view('livewire.reports.overview', $data + [
            'charts'       => $charts,
            'target'       => $target,
            'level'        => $analytics->catalogLevel(),
            'chips'        => $this->chips(),
            'period'       => $this->period()->label(),
            'previous'     => $data['previous'],
            'prevLabel'    => $analytics->previousPeriod()->label(),
            'updatedAt'    => now()->format('H:i'),
            'teamList'     => Team::options(),
            'categoryList' => Category::roots()->active()->pluck('name', 'id'),
            'subList'      => ($this->filters['category'] ?? '') ? Category::where('parent_id', $this->filters['category'])->active()->pluck('name', 'id') : collect(),
            'agents'       => User::withRole(Role::Agent)->orderBy('name')->pluck('name', 'id'),
            'natureList'   => Nature::cases(),
            'priorities'   => Priority::cases(),
            'delta'        => fn (?float $now, ?float $before, bool $higherIsBetter = true, string $unit = '%') => self::delta($now, $before, $higherIsBetter, $unit),
        ])->title('Painel analítico');
    }

    /**
     * Variação contra o período anterior. `unit` = '%' (variação relativa) ou 'pp' (pontos percentuais).
     *
     * @return array{text: string, good: ?bool}|null
     */
    public static function delta(?float $now, ?float $before, bool $higherIsBetter = true, string $unit = '%'): ?array
    {
        if ($now === null || $before === null || ($unit === '%' && $before == 0)) {
            return null;
        }

        $change = $unit === 'pp' ? $now - $before : ($now - $before) / $before * 100;

        if (abs($change) < 0.5) {
            return ['text' => 'igual ao período anterior', 'good' => null];
        }

        return ['text' => ($change > 0 ? '▲ ' : '▼ ') . Stats::show(abs($change), $unit === 'pp' ? ' pp' : '%', 0) . ' vs. anterior', 'good' => ($change > 0) === $higherIsBetter];
    }

    /** Filtros ativos como chips (rótulo, valor, chave). @return list<array{key: string, label: string, value: string}> */
    private function chips(): array
    {
        $labels = ['region' => 'Unidade', 'team' => 'Equipe', 'category' => 'Categoria', 'subcategory' => 'Subcategoria', 'topic' => 'Sub-tópico', 'nature' => 'Natureza', 'priority' => 'Prioridade', 'assignee' => 'Responsável'];
        $chips  = [];

        foreach ($this->clean() as $key => $value) {
            $chips[] = ['key' => $key, 'label' => $labels[$key], 'value' => match ($key) {
                'region'                           => Unit::nameOf($value),
                'team'                             => $value === 'none' ? 'Sem equipe' : (string) Team::whereKey($value)->value('name'),
                'category', 'subcategory', 'topic' => (string) Category::whereKey($value)->value('name'),
                'nature'                           => Nature::tryFrom($value)?->label() ?? $value,
                'priority'                         => Priority::tryFrom($value)?->label() ?? $value,
                'assignee'                         => (string) User::whereKey($value)->value('name'),
            }];
        }

        return $chips;
    }

    /** @return array<string, string> */
    private function clean(): array
    {
        return array_filter(array_intersect_key($this->filters, array_flip(OverviewAnalytics::FILTERS)), fn ($v) => is_string($v) && $v !== '');
    }

    private function period(): Period
    {
        return Period::from($this->from, $this->to);
    }

    private function analytics(): OverviewAnalytics
    {
        return new OverviewAnalytics(auth()->user(), $this->period(), $this->clean());
    }
}
