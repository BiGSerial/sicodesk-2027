<?php

namespace App\Livewire\Admin;

use App\Enums\Priority;
use App\Models\{Audit, Setting, SlaPolicy};
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Sla extends Component
{
    /** prioridade => [triage, fix, support], em horas úteis @var array<string, array<string, int|float|string>> */
    public array $hours = [];

    /** @var array<string, mixed> */
    public array $settings = [];

    public function mount(): void
    {
        foreach (SlaPolicy::all() as $policy) {
            $this->hours[$policy->priority->value] = ['triage' => $policy->triage_minutes / 60, 'fix' => $policy->fix_minutes / 60, 'support' => $policy->support_minutes / 60];
        }

        foreach (array_keys(Setting::DEFAULTS) as $key) {
            $this->settings[$key] = Setting::value($key);
        }
    }

    public function save(): void
    {
        $this->validate([
            'hours.*.*'                => ['required', 'numeric', 'min:0.25', 'max:2000'],
            'settings.auto_close_days' => ['required', 'integer', 'min:1', 'max:60'],
            'settings.reopen_days'     => ['required', 'integer', 'min:1', 'max:90'],
            'settings.min_sample'      => ['required', 'integer', 'min:2', 'max:50'],
            'settings.sla_target'      => ['required', 'integer', 'min:50', 'max:100'],
            'settings.self_assign'     => ['boolean'],
        ], ['hours.*' => 'Informe as horas úteis (a partir de 0,25).', 'settings.*' => 'Valor fora do limite.']);

        DB::transaction(function () {
            foreach (Priority::cases() as $priority) {
                $h = $this->hours[$priority->value];
                SlaPolicy::for($priority)->update(['triage_minutes' => round($h['triage'] * 60), 'fix_minutes' => round($h['fix'] * 60), 'support_minutes' => round($h['support'] * 60)]);
            }

            foreach (array_keys(Setting::DEFAULTS) as $key) {
                Setting::updateOrCreate(['key' => $key], ['value' => $key === 'self_assign' ? (bool) $this->settings[$key] : (int) $this->settings[$key]]);
            }

            Audit::record('Prazos e regras alterados', 'SLA', ['horas' => $this->hours, 'regras' => $this->settings]);
        });
        $this->dispatch('desk-toast', message: 'Prazos e regras salvos.', icon: 'success');
    }

    public function render(): View
    {
        return view('livewire.admin.sla')->title('Prazos e regras');
    }
}
