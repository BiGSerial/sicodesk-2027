<?php

namespace App\Livewire\Admin;

use App\Models\{Audit, Calendar};
use App\Models\Unit;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class Calendars extends Component
{
    public const DAYS = [1 => 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo'];

    #[Url(as: 'reg')]
    public string $region = '';

    /** dia => [início, fim, início, fim]; vazio = não trabalha @var array<int, array<int, string>> */
    public array $week = [];

    public string $date = '';

    public string $name = '';

    public function mount(): void
    {
        $this->region = in_array($this->region, Unit::codes(), true) ? $this->region : (string) (auth()->user()->regions[0] ?? Unit::codes()[0] ?? '');
        $this->load();
    }

    public function updatedRegion(): void
    {
        $this->load();
        $this->resetValidation();
    }

    public function saveWeek(): void
    {
        $time = ['nullable', 'date_format:H:i'];
        $this->validate(['week.*.*' => $time], ['week.*' => 'Use o formato 08:00.']);
        $week = [];

        foreach (array_keys(self::DAYS) as $day) {
            $shifts = [];

            foreach ([[0, 1], [2, 3]] as [$a, $b]) {
                $from = $this->week[$day][$a] ?? '';
                $to   = $this->week[$day][$b] ?? '';

                if ($from === '' && $to === '') {
                    continue;
                }

                if ($from === '' || $to === '' || $from >= $to || ($shifts && $from < end($shifts)[1])) {
                    $this->addError("week.{$day}", 'Confira os horários de ' . self::DAYS[$day] . '.');

                    return;
                }

                $shifts[] = [$from, $to];
            }

            if ($shifts) {
                $week[$day] = $shifts;
            }
        }

        if ($week === []) {
            $this->addError('week', 'Informe ao menos um turno de trabalho.');

            return;
        }

        $calendar = $this->calendar();
        Audit::record('Jornada alterada', Unit::names()[$calendar->region], ['antes' => $calendar->week, 'depois' => $week]);
        $calendar->update(['week' => $week]);
        $this->dispatch('desk-toast', message: 'Jornada salva.', icon: 'success');
    }

    public function addHoliday(): void
    {
        $this->validate(['date' => ['required', 'date'], 'name' => ['required', 'string', 'max:80']], ['date.*' => 'Informe a data.', 'name.*' => 'Informe o nome.']);
        $calendar = $this->calendar();

        if ($calendar->holidays()->whereDate('date', $this->date)->exists()) {
            $this->addError('date', 'Já há feriado nesta data.');

            return;
        }

        $calendar->holidays()->create(['date' => $this->date, 'name' => $this->name]);
        Audit::record('Feriado incluído', "{$this->name} ({$this->date})", ['regiao' => $calendar->region]);
        $this->reset('date', 'name');
    }

    public function removeHoliday(int $id): void
    {
        $holiday = $this->calendar()->holidays()->findOrFail($id);
        $holiday->delete();
        Audit::record('Feriado removido', "{$holiday->name} ({$holiday->date->toDateString()})", ['regiao' => $this->region]);
    }

    public function render(): View
    {
        return view('livewire.admin.calendars', ['holidays' => $this->calendar()->holidays()->whereDate('date', '>=', today()->startOfYear())->get()])->title('Calendário');
    }

    private function load(): void
    {
        $week       = $this->calendar()->week;
        $this->week = collect(self::DAYS)->map(fn ($name, $day) => [$week[$day][0][0] ?? '', $week[$day][0][1] ?? '', $week[$day][1][0] ?? '', $week[$day][1][1] ?? ''])->all();
    }

    private function calendar(): Calendar
    {
        return Calendar::where('region', $this->region)->firstOrFail();
    }
}
