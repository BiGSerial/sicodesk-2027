<?php

namespace App\Support\Ops;

use Carbon\CarbonInterface;

/**
 * Linha de baixo do selo de data (<x-ops.date>) em todas as listas: o texto diz o que o número é, nunca "12 d" solto nem dias
 * consumidos embaixo de uma data de vencimento. Dois sentidos só:
 *  - `since()`: há quanto tempo (despacho, atribuição, informe, ADS, status): "hoje", "1 dia", "12 dias".
 *  - `left()`: quanto falta para um vencimento: "faltam 12 dias", "falta 1 dia útil", "vence hoje", "117 dias vencidos" (atraso
 *    sempre em dias corridos).
 * Padrão: docs/PADRAO_LISTAS_OPERACIONAIS.md §13.
 */
final class DateLabel
{
    public static function since(?int $days, bool $business = false): ?string
    {
        return match (true) {
            $days === null => null,
            $days <= 0     => 'hoje',
            $days === 1    => $business ? '1 dia útil' : '1 dia',
            default        => $days . ($business ? ' dias úteis' : ' dias'),
        };
    }

    public static function left(?int $daysLeft, bool $business = false): ?string
    {
        $unit = fn (int $n) => $n === 1 ? ($business ? 'dia útil' : 'dia') : ($business ? 'dias úteis' : 'dias');

        return match (true) {
            $daysLeft === null => null,
            // Atraso é sempre em dias corridos (o dia útil só conta para o prazo).
            $daysLeft < 0   => abs($daysLeft) . (abs($daysLeft) === 1 ? ' dia vencido' : ' dias vencidos'),
            $daysLeft === 0 => 'vence hoje',
            $daysLeft === 1 => 'falta 1 ' . $unit(1),
            default         => 'faltam ' . $daysLeft . ' ' . $unit($daysLeft),
        };
    }

    /** Dias corridos de hoje até a data (negativo = já passou). */
    public static function daysUntil(?CarbonInterface $date): ?int
    {
        return $date ? (int) now()->startOfDay()->diffInDays($date->copy()->startOfDay(), false) : null;
    }

    /** Dias corridos desde a data até hoje. */
    public static function daysSince(?CarbonInterface $date): ?int
    {
        return $date ? (int) $date->copy()->startOfDay()->diffInDays(now()->startOfDay(), false) : null;
    }
}
