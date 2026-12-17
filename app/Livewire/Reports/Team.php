<?php

namespace App\Livewire\Reports;

use App\Services\Reports\{ExcelReport, Period, TeamAnalytics};
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class Team extends Component
{
    #[Url(as: 'de')]
    public string $from = '';

    #[Url(as: 'ate')]
    public string $to = '';

    #[Url(as: 'reg', except: '')]
    public string $region = '';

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

    public function export(): BinaryFileResponse
    {
        $data = $this->analytics()->all();

        return ExcelReport::download('Desempenho da equipe', auth()->user(), [
            'Desempenho' => [['Pessoa', 'Chamados', 'Pontos', 'Dias disponíveis', 'Pontos por dia', 'SLA ponderado (%)', 'Tempo ÷ mediana do grau', 'Retrabalho (%)', 'Artigos', 'Amostra pequena'],
                array_map(fn ($p) => [$p['name'], $p['tickets'], $p['points'], $p['days'], $p['pace'], $p['sla'], $p['time'], $p['rework'], $p['articles'], $p['small'] ? 'Sim' : 'Não'], $data['people'])],
            'Dificuldades' => [['Grau', 'Pontos', 'Chamados', 'Tempo mediano (horas úteis)'], array_map(fn ($d) => [$d['name'], $d['points'], $d['total'], $d['median'] === null ? null : round($d['median'] / 60, 2)], $data['difficulties'])],
        ], ['Período' => Period::from($this->from, $this->to)->label(), 'Região' => $this->region ?: 'Todas']);
    }

    public function render(): View
    {
        return view('livewire.reports.team', $this->analytics()->all() + ['period' => Period::from($this->from, $this->to)->label()])->title('Desempenho');
    }

    private function analytics(): TeamAnalytics
    {
        return new TeamAnalytics(auth()->user(), Period::from($this->from, $this->to), $this->region);
    }
}
