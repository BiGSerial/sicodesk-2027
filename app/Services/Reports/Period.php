<?php

namespace App\Services\Reports;

use Carbon\CarbonImmutable;

final readonly class Period
{
    public function __construct(public CarbonImmutable $from, public CarbonImmutable $to)
    {
    }

    /** Datas vindas da tela: inválida ou invertida cai nos últimos 90 dias. */
    public static function from(?string $from, ?string $to): self
    {
        $parse = fn (?string $date) => $date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date) ? CarbonImmutable::parse($date) : null;
        $end   = ($parse($to) ?? CarbonImmutable::today())->min(CarbonImmutable::today());
        $start = $parse($from) ?? $end->subDays(89);

        return new self(($start > $end ? $end->subDays(89) : $start)->startOfDay(), $end->endOfDay());
    }

    public function label(): string
    {
        return $this->from->format('d/m/Y') . ' a ' . $this->to->format('d/m/Y');
    }
}
