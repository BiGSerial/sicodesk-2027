<?php

namespace App\Livewire\Admin;

use App\Enums\Role;
use App\Models\{Absence, Audit, User};
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Absences extends Component
{
    /** @var array<string, string> */
    public array $form = ['user_id' => '', 'starts_on' => '', 'ends_on' => '', 'reason' => 'Férias'];

    public function save(): void
    {
        $data = $this->validate([
            'form.user_id'   => ['required', 'exists:users,id'],
            'form.starts_on' => ['required', 'date'],
            'form.ends_on'   => ['required', 'date', 'after_or_equal:form.starts_on'],
            'form.reason'    => ['required', Rule::in(['Férias', 'Licença', 'Treinamento', 'Outro'])],
        ], ['form.user_id.*' => 'Escolha a pessoa.', 'form.starts_on.*' => 'Informe o início.', 'form.ends_on.*' => 'O fim não pode ser antes do início.'])['form'];
        $absence = Absence::create($data);
        Audit::record('Ausência incluída', $absence->user->name, $data);
        $this->reset('form');
        $this->dispatch('desk-toast', message: 'Ausência registrada.', icon: 'success');
    }

    public function remove(int $id): void
    {
        $absence = Absence::with('user')->findOrFail($id);
        $absence->delete();
        Audit::record('Ausência removida', $absence->user->name, ['de' => $absence->starts_on->toDateString(), 'ate' => $absence->ends_on->toDateString()]);
    }

    public function render(): View
    {
        return view('livewire.admin.absences', ['people' => User::withRole(Role::Agent)->orderBy('name')->pluck('name', 'id'), 'absences' => Absence::with('user:id,name')->latest('starts_on')->limit(100)->get()])->title('Ausências');
    }
}
