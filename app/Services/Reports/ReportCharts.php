<?php

namespace App\Services\Reports;

use App\Enums\Nature;

/** Só a configuração do Chart.js (contrato de resources/js/home/my-panel.js). Quantidade e ordem das séries são fixas. */
final class ReportCharts
{
    /** @param array<int, array<string, mixed>> $weekly */
    public static function flow(array $weekly): array
    {
        return self::chart('bar', array_map(fn ($r) => $r['week']->format('d/m'), $weekly), [
            ['label' => 'Abertos', 'data' => array_column($weekly, 'opened'), 'backgroundColor' => '#f59e0b', 'borderRadius' => 4, 'order' => 2],
            ['label' => 'Encerrados', 'data' => array_column($weekly, 'closed'), 'backgroundColor' => '#0f8a77', 'borderRadius' => 4, 'order' => 2],
            ['type' => 'line', 'label' => 'Em aberto no fim da semana', 'data' => array_column($weekly, 'stock'), 'borderColor' => '#263cc8', 'backgroundColor' => '#263cc8', 'tension' => .3, 'order' => 1],
        ]);
    }

    /** Tom dos selos → cor do gráfico (as mesmas cores do SICODE2). */
    public const TONES = ['teal' => '#0f766e', 'blue' => '#263cc8', 'green' => '#0f8a77', 'amber' => '#f59e0b', 'red' => '#e32c2c', 'muted' => '#94a3b8'];

    /** Cumprimento do SLA por semana, com a meta como linha de referência no mesmo eixo (0 a 100%). */
    public static function sla(array $weekly, float $target): array
    {
        $chart = self::chart('line', array_map(fn ($r) => $r['week']->format('d/m'), $weekly), [
            ['label' => 'No prazo (%)', 'data' => array_column($weekly, 'sla'), 'borderColor' => '#0f8a77', 'backgroundColor' => '#0f8a77', 'borderWidth' => 2, 'tension' => .3, 'pointRadius' => 4, 'spanGaps' => true, 'showValues' => true, 'valueSuffix' => '%'],
            ['label' => 'Meta', 'data' => array_fill(0, count($weekly), $target), 'borderColor' => '#94a3b8', 'borderDash' => [6, 4], 'borderWidth' => 2, 'pointRadius' => 0],
        ]);
        $chart['options']['scales']['y']['max']               = 100;
        $chart['options']['scales']['y']['ticks']['stepSize'] = 25;

        return $chart;
    }

    /**
     * Barras horizontais clicáveis: cada barra filtra o painel (contrato `mpClick` do my-panel.js).
     *
     * @param list<array{id: string, name: string, opened: int, open: int}> $rows
     */
    public static function clickBars(array $rows, string $color, int $limit = 12): array
    {
        $rows  = array_slice($rows, 0, $limit);
        $chart = self::chart('bar', array_column($rows, 'name'), [
            ['label' => 'Abertos no período', 'data' => array_column($rows, 'opened'), 'backgroundColor' => $color, 'borderRadius' => 4, 'barPercentage' => .8, 'categoryPercentage' => .8],
            ['label' => 'Em aberto agora', 'data' => array_column($rows, 'open'), 'backgroundColor' => '#94a3b8', 'borderRadius' => 4, 'barPercentage' => .8, 'categoryPercentage' => .8],
        ]);
        $chart['options']['indexAxis']              = 'y';
        $chart['options']['scales']                 = ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'grid' => ['color' => '#eef2f7']], 'y' => ['grid' => ['display' => false]]];
        $chart['options']['plugins']['mpClick']     = ['keys' => array_column($rows, 'id')];
        $chart['options']['layout']                 = ['padding' => ['right' => 32]];
        $chart['options']['plugins']['mpBarLabels'] = ['outside' => true];
        $chart['options']['interaction']            = ['mode' => 'index', 'intersect' => false, 'axis' => 'y'];

        return $chart;
    }

    /** @param list<array{id: string, name: string, tone: string, open: int, late: int}> $teams */
    public static function teamLoad(array $teams): array
    {
        $chart = self::chart('bar', array_column($teams, 'name'), [
            ['label' => 'No prazo', 'data' => array_map(fn ($t) => $t['open'] - $t['late'], $teams), 'backgroundColor' => array_map(fn ($t) => self::TONES[$t['tone']] ?? '#263cc8', $teams), 'borderRadius' => 4],
            ['label' => 'Vencidos', 'data' => array_column($teams, 'late'), 'backgroundColor' => '#e32c2c', 'borderRadius' => 4],
        ], stacked: true);
        $chart['options']['plugins']['mpClick'] = ['keys' => array_column($teams, 'id')];

        return $chart;
    }

    /** @param array<int, array<string, mixed>> $natures */
    public static function natures(array $natures, string $measure): array
    {
        return self::chart('bar', array_map(fn ($r) => $r['month']->translatedFormat('M/y'), $natures), array_map(fn (Nature $n) => [
            'label' => $n->label(), 'data' => array_map(fn ($r) => $r[$n->value][$measure], $natures), 'backgroundColor' => $n->color(), 'borderRadius' => 4,
        ], Nature::cases()), stacked: true);
    }

    /** @param array<int, array<string, mixed>> $age */
    public static function age(array $age): array
    {
        $bands = ['d7' => ['Até 7 dias', '#0f8a77'], 'd15' => ['8 a 15', '#0891b2'], 'd30' => ['16 a 30', '#f59e0b'], 'more' => ['Mais de 30', '#e32c2c']];

        return self::chart('bar', array_map(fn ($r) => $r['priority']->label(), $age), array_values(array_map(
            fn ($key, $band) => ['label' => $band[0], 'data' => array_column($age, $key), 'backgroundColor' => $band[1], 'borderRadius' => 4],
            array_keys($bands),
            $bands
        )), stacked: true);
    }

    private static function chart(string $type, array $labels, array $datasets, bool $stacked = false): array
    {
        return ['type' => $type, 'data' => ['labels' => $labels, 'datasets' => $datasets], 'options' => [
            'responsive' => true, 'maintainAspectRatio' => false, 'interaction' => ['mode' => 'index', 'intersect' => false],
            'layout'     => ['padding' => ['top' => 18]],
            'plugins'    => ['legend' => ['position' => 'bottom', 'labels' => ['usePointStyle' => true, 'boxWidth' => 8]]] + ($stacked ? ['mpBarLabels' => ['segments' => true, 'totals' => true]] : []),
            'scales'     => ['x' => ['stacked' => $stacked, 'grid' => ['display' => false]], 'y' => ['stacked' => $stacked, 'beginAtZero' => true, 'ticks' => ['precision' => 0]]],
        ]];
    }
}
