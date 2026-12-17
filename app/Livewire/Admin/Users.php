<?php

namespace App\Livewire\Admin;

use App\Enums\Role;
use App\Models\{Audit, User, UserIdentity};
use App\Models\Unit;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\{Locked, Url};
use Livewire\{Component, WithPagination};

class Users extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** null = fechado · '' = novo · id = edição */
    #[Locked]
    public ?string $editing = null;

    /** @var array<string, mixed> */
    public array $form = [];

    /** identidade pendente => usuário escolhido @var array<int, string> */
    public array $link = [];

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function edit(string $id = ''): void
    {
        $user          = $id !== '' ? User::findOrFail($id) : null;
        $this->editing = $id;
        $this->form    = [
            'name'  => $user?->name ?? '', 'email' => $user?->email ?? '', 'registration' => $user?->registration ?? '', 'company' => $user?->company ?? '',
            'roles' => $user?->roles ?? [Role::Requester->value], 'regions' => $user?->regions ?? [], 'active' => $user?->active ?? true,
            'teams' => $user ? $user->teams()->pluck('teams.id')->map(fn ($id) => (string) $id)->all() : [],
        ];
        $this->resetValidation();
    }

    public function close(): void
    {
        $this->reset('editing', 'form');
    }

    public function save(): void
    {
        $data = $this->validate([
            'form.name'         => ['required', 'string', 'max:255'],
            'form.email'        => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editing ?: null)],
            'form.registration' => ['nullable', 'string', 'max:255'],
            'form.company'      => ['nullable', 'string', 'max:255'],
            'form.roles'        => ['required', 'array'],
            'form.roles.*'      => [Rule::enum(Role::class)],
            'form.regions'      => ['required', 'array'],
            'form.regions.*'    => [Rule::in(Unit::codes())],
            'form.active'       => ['boolean'],
            'form.teams'        => ['array'],
            'form.teams.*'      => [Rule::exists('teams', 'id')],
        ], ['form.name.*' => 'Informe o nome.', 'form.email.unique' => 'Já existe usuário com este e-mail.', 'form.email.*' => 'Informe um e-mail válido.', 'form.roles.*' => 'Escolha ao menos um perfil.', 'form.regions.*' => 'Escolha ao menos uma unidade.', 'form.teams.*' => 'Equipe inválida.'])['form'];
        $teams = array_map('intval', $data['teams'] ?? []);
        unset($data['teams']);
        $data['email'] = mb_strtolower($data['email']);
        $user          = $this->editing ? User::findOrFail($this->editing) : new User();

        // Ninguém se tranca para fora: o próprio acesso de administrador só outro administrador tira.
        if ($user->is(auth()->user()) && (!$data['active'] || !in_array(Role::Admin->value, $data['roles'], true))) {
            $this->addError('form.roles', 'Você não pode tirar o seu próprio acesso de administrador.');

            return;
        }

        $before = $user->exists ? $user->only(array_keys($data)) : [];
        $user->fill($data)->save();
        $user->teams()->sync($user->hasRole(Role::Agent, Role::Manager) ? $teams : []);
        Audit::record($before ? 'Usuário alterado' : 'Usuário criado', $user->name, ['antes' => $before, 'depois' => $data + ['equipes' => $teams]]);

        if (!$user->active) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $this->close();
        $this->dispatch('desk-toast', message: 'Usuário salvo.', icon: 'success');
    }

    /** Identidade que chegou pela central sem dar para vincular sozinha. */
    public function linkIdentity(int $id): void
    {
        $identity = UserIdentity::whereNull('user_id')->findOrFail($id);
        $user     = User::find($this->link[$id] ?? '');

        if (!$user) {
            $this->addError("link.{$id}", 'Escolha a pessoa.');

            return;
        }

        $identity->update(['user_id' => $user->id]);
        Audit::record('Identidade vinculada', $user->name, ['provider' => $identity->provider, 'subject' => $identity->subject, 'email' => $identity->email]);
        $this->dispatch('desk-toast', message: 'Identidade vinculada.', icon: 'success');
    }

    public function render(): View
    {
        $like = '%' . addcslashes(trim($this->search), '%_\\') . '%';

        return view('livewire.admin.users', [
            'users' => User::when(trim($this->search) !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('registration', 'like', $like)))
                ->with('teams:id,name,tone')->withCount('identities')->orderBy('name')->paginate(25),
            'pending' => UserIdentity::whereNull('user_id')->latest()->get(),
            'people'  => User::where('active', true)->orderBy('name')->pluck('name', 'id'),
        ])->title('Usuários');
    }
}
