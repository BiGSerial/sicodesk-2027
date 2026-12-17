<?php

namespace App\Livewire\Admin;

use App\Enums\{Nature, Role};
use App\Models\{Audit, Category, Difficulty, RejectionReason, RootCause, Team, Unit, User};
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Livewire\Attributes\{Locked, Url};
use Livewire\Component;

/**
 * Todos os cadastros que o administrador mantém, numa tela só. O catálogo de serviços é uma árvore de até três níveis
 * (categoria › subcategoria › sub-tópico); os demais são listas simples.
 */
class Catalogs extends Component
{
    /** aba => [modelo, rótulo, explicação] */
    private const CATALOGS = [
        'categories'   => [Category::class, 'Categorias', 'Sobre o que é o chamado, em até três níveis. Cada item pode indicar a equipe que executa, fazer perguntas próprias e exigir anexo.'],
        'teams'        => [Team::class, 'Equipes', 'Quem executa: desenvolvimento, infraestrutura, dados, suporte… O atendente vê como "livres" os chamados das equipes dele.'],
        'units'        => [Unit::class, 'Unidades', 'A unidade afetada que o solicitante escolhe. Cada unidade tem o seu calendário de horas úteis.'],
        'causes'       => [RootCause::class, 'Causas raiz', 'O que o atendente escolhe ao entregar a solução.'],
        'difficulties' => [Difficulty::class, 'Dificuldades', 'Os pontos que equilibram os relatórios. Mudar aqui vale só para as próximas triagens.'],
        'reasons'      => [RejectionReason::class, 'Motivos de rejeição', 'O que o gestor escolhe ao rejeitar.'],
    ];

    #[Url(as: 'lista')]
    public string $tab = 'categories';

    /** null = fechado · 0 = novo */
    #[Locked]
    public ?int $editing = null;

    /** Pai do item novo da árvore (null = categoria). */
    #[Locked]
    public ?int $parentId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    public function updatedTab(): void
    {
        $this->close();
    }

    public function edit(int $id = 0, ?int $parent = null): void
    {
        $model = $this->model();
        $item  = $id ? $model::findOrFail($id) : null;
        abort_if(!$item && $parent && Category::whereKey($parent)->value('level') >= 3, 422, 'O catálogo tem no máximo três níveis.');
        $this->editing  = $id;
        $this->parentId = $item?->parent_id ?? $parent;
        $base           = ['name' => $item?->name ?? '', 'hint' => $item?->hint ?? '', 'active' => $item?->active ?? true,
            'position'            => $item?->position ?? (int) $model::when($this->tab() === 'categories', fn ($q) => $q->where('parent_id', $parent))->max('position') + 1];

        $this->form = $base + match ($this->tab()) {
            'difficulties' => ['points' => $item?->points ?? 1],
            'units'        => ['code' => $item?->code ?? ''],
            'teams'        => ['icon' => $item?->icon ?? 'ri-team-line', 'tone' => $item?->tone ?? 'teal', 'members' => $item ? $item->users()->pluck('users.id')->mapWithKeys(fn ($u) => [$u => true])->all() : []],
            'categories'   => [
                'icon'        => $item?->icon ?? '', 'team_id' => (string) ($item?->team_id ?? ''), 'nature' => $item?->nature?->value ?? '',
                'asks_system' => $this->tri($item?->asks_system), 'requires_files' => $this->tri($item?->requires_files),
                'own_fields'  => $item?->fields !== null, 'fields' => $item?->fields ?? [],
            ],
            default => [],
        };
        $this->resetValidation();
    }

    public function addField(): void
    {
        $this->form['own_fields'] = true;
        $this->form['fields'][]   = ['label' => '', 'type' => 'textarea', 'required' => false, 'hint' => ''];
    }

    public function removeField(int $index): void
    {
        unset($this->form['fields'][$index]);
        $this->form['fields'] = array_values($this->form['fields']);
    }

    public function close(): void
    {
        $this->reset('editing', 'parentId', 'form');
    }

    public function save(): void
    {
        $tab   = $this->tab();
        $model = $this->model();
        $item  = $this->editing ? $model::findOrFail($this->editing) : new $model();
        $data  = $this->validate($this->rules($tab, $item), [
            'form.name.unique'      => 'Já existe um item com este nome aqui.', 'form.name.*' => 'Informe o nome.', 'form.points.*' => 'Os pontos vão de 1 a 100.',
            'form.position.*'       => 'Informe a ordem.', 'form.code.*' => 'Use de 2 a 10 letras ou números, sem espaço, e que ainda não exista.',
            'form.fields.*.label.*' => 'Escreva a pergunta.', 'form.icon.*' => 'Use um ícone Remix (ri-…).',
        ])['form'];

        $before = $item->exists ? $item->only(array_keys($data)) : [];
        $fill   = collect($data)->except(['members', 'own_fields', 'code'])->all();

        if ($tab === 'categories') {
            $fill = [
                'parent_id'   => $this->parentId, 'icon' => ($data['icon'] ?? '') ?: null, 'team_id' => ($data['team_id'] ?? '') ?: null, 'nature' => ($data['nature'] ?? '') ?: null,
                'asks_system' => $this->bool($data['asks_system'] ?? ''), 'requires_files' => $this->bool($data['requires_files'] ?? ''),
                'fields'      => $data['own_fields'] ? array_values(array_map(fn ($f) => ['label' => trim($f['label']), 'type' => $f['type'], 'required' => (bool) ($f['required'] ?? false), 'hint' => trim($f['hint'] ?? '') ?: null], $data['fields'] ?? [])) : null,
            ] + collect($data)->only(['name', 'hint', 'active', 'position'])->all();
        }

        if ($tab === 'units' && !$item->exists) {
            $item->code = mb_strtoupper($data['code']);
        }

        $item->fill($fill)->save();

        if ($tab === 'teams') {
            $item->users()->sync(array_keys(array_filter($data['members'] ?? [])));
        }

        Audit::record('Catálogo: ' . self::CATALOGS[$tab][1], $item->name, ['antes' => $before, 'depois' => $data]);
        $this->close();
        $this->dispatch('desk-toast', message: 'Item salvo.', icon: 'success');
    }

    public function render(): View
    {
        $tab = $this->tab();

        return view('livewire.admin.catalogs', [
            'tabs'        => array_map(fn ($c) => $c[1], self::CATALOGS),
            'hint'        => self::CATALOGS[$tab][2],
            'current'     => $tab,
            'tree'        => $tab === 'categories' ? Category::with('team:id,name,tone')->orderBy('position')->orderBy('name')->get()->groupBy(fn ($c) => (int) $c->parent_id) : collect(),
            'items'       => $tab === 'categories' ? collect() : $this->model()::when($tab === 'teams', fn ($q) => $q->withCount('users'))->orderBy('position')->orderBy('name')->get(),
            'teams'       => Team::orderBy('position')->orderBy('name')->pluck('name', 'id'),
            'agents'      => $tab === 'teams' ? User::withRole(Role::Agent)->orderBy('name')->pluck('name', 'id') : collect(),
            'parent'      => $this->parentId ? Category::find($this->parentId) : null,
            'editingItem' => $this->editing ? $this->model()::find($this->editing) : null,
        ])->title('Catálogos');
    }

    /** @return array<string, mixed> */
    private function rules(string $tab, Model $item): array
    {
        $unique = Rule::unique($item->getTable(), 'name')->ignore($item->exists ? $item->id : null);

        if ($tab === 'categories') {
            $unique = $this->parentId ? $unique->where('parent_id', $this->parentId) : $unique->whereNull('parent_id');
        }

        $rules = [
            'form.name'     => ['required', 'string', 'max:80', $unique],
            'form.hint'     => ['nullable', 'string', 'max:255'],
            'form.position' => ['required', 'integer', 'min:0', 'max:999'],
            'form.active'   => ['boolean'],
        ];

        return $rules + match ($tab) {
            'difficulties' => ['form.points' => ['required', 'integer', 'min:1', 'max:100']],
            'units'        => $item->exists ? [] : ['form.code' => ['required', 'regex:/^[A-Za-z0-9]{2,10}$/', Rule::unique('units', 'code')]],
            'teams'        => ['form.icon' => ['required', 'regex:/^ri-[a-z0-9-]+$/'], 'form.tone' => ['required', Rule::in(array_keys(Team::TONES))], 'form.members' => ['array']],
            'categories'   => [
                'form.icon'              => ['nullable', 'regex:/^ri-[a-z0-9-]+$/'],
                'form.team_id'           => ['nullable', Rule::exists('teams', 'id')],
                'form.nature'            => ['nullable', Rule::enum(Nature::class)],
                'form.asks_system'       => ['present', 'nullable', Rule::in(['', '1', '0'])],
                'form.requires_files'    => ['present', 'nullable', Rule::in(['', '1', '0'])],
                'form.own_fields'        => ['boolean'],
                'form.fields'            => ['array', 'max:8'],
                'form.fields.*.label'    => ['required', 'string', 'max:120'],
                'form.fields.*.type'     => ['required', Rule::in(Category::FIELD_TYPES)],
                'form.fields.*.required' => ['boolean'],
                'form.fields.*.hint'     => ['nullable', 'string', 'max:200'],
            ],
            default => [],
        };
    }

    /** Herdar (vazio), sim (1) ou não (0). */
    private function tri(?bool $value): string
    {
        return $value === null ? '' : ($value ? '1' : '0');
    }

    private function bool(string $value): ?bool
    {
        return $value === '' ? null : $value === '1';
    }

    private function tab(): string
    {
        return isset(self::CATALOGS[$this->tab]) ? $this->tab : 'categories';
    }

    /** @return class-string<Model> */
    private function model(): string
    {
        return self::CATALOGS[$this->tab()][0];
    }
}
