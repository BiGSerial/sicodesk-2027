<?php

namespace App\Services\Reports;

final class Stats
{
    /** @param iterable<int|float> $values */
    public static function median(iterable $values): ?float
    {
        $values = collect($values)->filter(fn ($v) => $v !== null)->sort()->values();
        $n      = $values->count();

        return $n === 0 ? null : ($values[intdiv($n - 1, 2)] + $values[intdiv($n, 2)]) / 2;
    }

    public static function percent(int|float $part, int|float $total): ?float
    {
        return $total > 0 ? round($part / $total * 100, 1) : null;
    }

    public static function show(int|float|null $value, string $suffix = '', int $decimals = 1): string
    {
        if ($value === null) {
            return '—';
        }

        return number_format($value, fmod(round($value, $decimals), 1) == 0 ? 0 : $decimals, ',', '.') . $suffix;
    }
}
