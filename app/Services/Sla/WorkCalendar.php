<?php

namespace App\Services\Sla;

use App\Models\Calendar;
use Carbon\{CarbonImmutable, CarbonInterface};

/** Conta em minutos úteis: só dentro da jornada da região e fora dos feriados. */
final class WorkCalendar
{
    /** Folga contra calendário vazio: nenhum prazo real passa disto. */
    private const MAX_DAYS = 1500;

    /**
     * @param array<int|string, array<int, array{0: string, 1: string}>> $week     dia ISO => turnos
     * @param array<string, mixed>                                       $holidays 'Y-m-d' => qualquer valor
     */
    public function __construct(private readonly array $week, private readonly array $holidays = [])
    {
        if (array_filter($week) === []) {
            throw new \InvalidArgumentException('O calendário precisa de ao menos um turno de trabalho.');
        }
    }

    public static function for(string $region): self
    {
        return once(function () use ($region) {
            $calendar = Calendar::with('holidays')->where('region', $region)->firstOrFail();

            return new self($calendar->week, $calendar->holidays->keyBy(fn ($h) => $h->date->toDateString())->all());
        });
    }

    public function add(CarbonInterface $start, int $minutes): CarbonImmutable
    {
        $cursor    = CarbonImmutable::instance($start)->startOfSecond();
        $remaining = $minutes * 60;

        for ($i = 0; $i < self::MAX_DAYS; $i++) {
            foreach ($this->shifts($cursor) as [$from, $to]) {
                $begin = $cursor->max($from);

                if ($begin >= $to) {
                    continue;
                }

                $available = $to->getTimestamp() - $begin->getTimestamp();

                if ($remaining <= $available) {
                    return $begin->addSeconds($remaining);
                }

                $remaining -= $available;
            }

            $cursor = $cursor->addDay()->startOfDay();
        }

        throw new \RuntimeException('Prazo fora do alcance do calendário.');
    }

    public function between(CarbonInterface $start, CarbonInterface $end): int
    {
        $cursor  = CarbonImmutable::instance($start);
        $end     = CarbonImmutable::instance($end);
        $seconds = 0;

        while ($cursor < $end) {
            foreach ($this->shifts($cursor) as [$from, $to]) {
                $begin = $cursor->max($from);
                $stop  = $end->min($to);

                if ($begin < $stop) {
                    $seconds += $stop->getTimestamp() - $begin->getTimestamp();
                }
            }

            $cursor = $cursor->addDay()->startOfDay();
        }

        return intdiv($seconds, 60);
    }

    public function isWorkingDay(CarbonInterface $day): bool
    {
        return $this->shifts(CarbonImmutable::instance($day)) !== [];
    }

    /** Fim da jornada do dia; num dia sem expediente, o fim do próximo dia útil. */
    public function endOfDay(CarbonInterface $day): CarbonImmutable
    {
        $cursor = CarbonImmutable::instance($day)->startOfDay();

        while (!$this->isWorkingDay($cursor)) {
            $cursor = $cursor->addDay();
        }

        $shifts = $this->shifts($cursor);

        return end($shifts)[1];
    }

    /** Data após N dias úteis inteiros (para encerramento automático e prazo de reabertura). */
    public function addDays(CarbonInterface $start, int $days): CarbonImmutable
    {
        $cursor = CarbonImmutable::instance($start);

        while ($days > 0) {
            $cursor = $cursor->addDay();
            $days -= $this->isWorkingDay($cursor) ? 1 : 0;
        }

        return $cursor;
    }

    public function minutesPerDay(): int
    {
        $days = array_filter($this->week);
        $sum  = 0;

        foreach ($days as $shifts) {
            foreach ($shifts as [$from, $to]) {
                $sum += (strtotime($to) - strtotime($from)) / 60;
            }
        }

        return (int) round($sum / count($days));
    }

    /** @return array<int, array{0: CarbonImmutable, 1: CarbonImmutable}> */
    private function shifts(CarbonImmutable $day): array
    {
        if (isset($this->holidays[$day->toDateString()])) {
            return [];
        }

        return array_map(
            fn (array $shift) => [$day->setTimeFromTimeString($shift[0]), $day->setTimeFromTimeString($shift[1])],
            array_values($this->week[$day->dayOfWeekIso] ?? []),
        );
    }
}
