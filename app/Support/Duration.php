<?php

namespace App\Support;

/** Minutos úteis em texto curto. Um dia = jornada de 8 h, a mesma base dos prazos. */
final class Duration
{
    public const DAY = 480;

    public static function text(int|float|null $minutes): string
    {
        if ($minutes === null) {
            return '—';
        }

        $minutes = (int) round($minutes);

        return match (true) {
            $minutes < 60        => $minutes . ' min',
            $minutes < self::DAY => self::number($minutes / 60) . ' h',
            default              => self::number($minutes / self::DAY) . ($minutes < self::DAY * 2 && $minutes / self::DAY < 1.05 ? ' dia útil' : ' dias úteis'),
        };
    }

    private static function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',');
    }
}
