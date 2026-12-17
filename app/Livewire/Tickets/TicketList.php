<?php

namespace App\Livewire\Tickets;

use App\Enums\{Nature, Priority, Role, TicketStatus};
use App\Livewire\Concerns\{HandlesTickets, WithListFilters};
use App\Models\{Category, Team, Ticket, Unit, User};
use App\Services\Tickets\TicketFlow;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\{Component, WithPagination};

/** Base das listas de chamados. Cada tela diz o título, o recorte e a ordem; tabela, filtros e ações são os mesmos. */
abstract class TicketList extends Component
{
    use HandlesTickets;
    use WithListFilters;
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'venc', except: false)]
    public bool $late = false;

    #[Url(as: 'sit', except: '')]
    public string $status = '';

    /** @var array<string, array<int, string>> */
    #[Url(as: 'f', except: [])]
    public array $filters = [];

    #[Url(as: 'pp', except: 25)]
    public int $perPage = 25;

    /** @return array{eyebrow: string, title: string, subtitle: string, control?: bool, empty: string} */
    abstract protected function heading(): array;

    /** O recorte da tela, sem busca nem filtros. @return Builder<Ticket> */
    abstract protected function base(): Builder;

    protected function ordered(Builder $query): Builder
    {
        return $query->orderByRaw('queue_position is null')->orderBy('queue_position')->orderByDesc('priority_weight')->orderBy('created_at');
    }

    /** Situações que viram cartões de contagem; vazio = sem cartões. @return array<int, TicketStatus> */
    protected function stats(): array
    {
        return [];
    }

    protected function sortable(): bool
    {
        return false;
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'late', 'status', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function toggleLate(): void
    {
        $this->late = !$this->late;
        $this->resetPage();
    }

    public function toggleStatus(string $status): void
    {
        $this->status = $this->status === $status ? '' : $status;
        $this->resetPage();
    }

    public function clearAll(): void
    {
        $this->reset('search', 'late', 'status');
        $this->clearListFilters();
    }

    /** Arrastou uma linha: vai para antes do chamado que estava naquela posição da lista visível. */
    public function reorder(int|string $id, int $position): void
    {
        $ticket = Ticket::visibleTo(auth()->user())->findOrFail($id);
        $ids    = $this->ordered($this->query())->paginate($this->size())->pluck('id')->reject(fn ($other) => $other === $ticket->id)->values();
        $next   = $ids->get($position);

        $this->attempt(function () use ($ticket, $ids, $next) {
            // Soltou no fim da página: fica logo depois do último visível, não no fim da fila inteira.
            $next ??= Ticket::open()->whereKeyNot($ticket->id)->where('queue_position', '>', Ticket::whereKey($ids->last())->value('queue_position'))->orderBy('queue_position')->value('id');
            app(TicketFlow::class)->placeBefore($ticket, auth()->user(), $next);
        }, 'Ordem da fila atualizada.');
    }

    public function render(): View
    {
        $tickets = $this->ordered($this->query())
            ->with(['category:id,name,icon', 'subcategory:id,name', 'topic:id,name', 'team:id,name,tone', 'requester:id,name', 'assignee:id,name', 'assignees', 'difficulty:id,name'])
            ->paginate($this->size());

        return view('livewire.tickets.list', [
            'heading'    => $this->heading(),
            'tickets'    => $tickets,
            'statCounts' => $this->statCounts(),
            'sortable'   => $this->sortable(),
            'team'       => auth()->user()->isTeam(),
            'filtered'   => $this->search !== '' || $this->late || $this->status !== '' || $this->hasListFilters(),
        ] + ['modalData' => $this->modalData()])->title($this->heading()['title']);
    }

    /** @return Builder<Ticket> */
    private function query(bool $withStatus = true): Builder
    {
        return $this->base()
            ->when($this->search !== '', fn ($q) => $q->search($this->search))
            ->when($this->late, fn ($q) => $q->late())
            ->when($withStatus && TicketStatus::tryFrom($this->status), fn ($q) => $q->where('status', $this->status))
            ->when($this->filterValues('region'), fn ($q, $v) => $q->whereIn('region', $v))
            ->when($this->filterValues('category'), fn ($q, $v) => $q->whereIn('category_id', $v))
            ->when($this->filterValues('subcategory'), fn ($q, $v) => $q->whereIn('subcategory_id', $v))
            ->when($this->filterValues('team'), fn ($q, $v) => $q->where(fn ($q) => $q->whereIn('team_id', array_diff($v, ['none']))
                ->when(in_array('none', $v, true), fn ($q) => $q->orWhereNull('team_id'))))
            ->when($this->filterValues('priority'), fn ($q, $v) => $q->whereIn('priority', $v))
            ->when($this->filterValues('nature'), fn ($q, $v) => $q->whereIn('nature', $v))
            ->when($this->filterValues('assignee'), fn ($q, $v) => $q->where(fn ($q) => $q
                ->whereHas('assignees', fn ($a) => $a->whereIn('users.id', $v))
                ->when(in_array('none', $v, true), fn ($q) => $q->orWhereNull('assignee_id'))));
    }

    private function size(): int
    {
        return in_array($this->perPage, [25, 50, 100], true) ? $this->perPage : 25;
    }

    /** Contagem no mesmo recorte da lista, sem o próprio filtro de situação. */
    private function statCounts(): array
    {
        if ($this->stats() === []) {
            return [];
        }

        $counts = $this->query(withStatus: false)->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return array_map(fn (TicketStatus $s) => ['status' => $s, 'total' => (int) ($counts[$s->value] ?? 0)], $this->stats());
    }

    protected function listFilterDefinitions(): array
    {
        $filters = ['category' => ['label' => 'Categoria'], 'subcategory' => ['label' => 'Subcategoria', 'depends' => ['category']], 'priority' => ['label' => 'Prioridade'], 'nature' => ['label' => 'Natureza']];

        if (!auth()->user()->isTeam() || count(auth()->user()->regions) > 1) {
            $filters = ['region' => ['label' => 'Unidade']] + $filters;
        }

        return auth()->user()->isTeam() ? $filters + ['team' => ['label' => 'Equipe'], 'assignee' => ['label' => 'Responsável']] : $filters;
    }

    protected function listFilterOptions(): array
    {
        $enum = fn (array $cases) => array_map(fn ($case) => ['v' => $case->value, 'l' => $case->label()], $cases);

        return [
            'region'      => array_map(fn ($code, $name) => ['v' => $code, 'l' => $name], array_keys(Unit::names()), Unit::names()),
            'category'    => Category::roots()->orderBy('position')->orderBy('name')->get()->map(fn ($c) => ['v' => (string) $c->id, 'l' => $c->name])->all(),
            'subcategory' => Category::where('level', 2)->with('parent:id,name')->orderBy('position')->orderBy('name')->get()
                ->map(fn ($c) => ['v' => (string) $c->id, 'l' => $c->name, 'p' => ['category' => (string) $c->parent_id]])->all(),
            'team'     => Team::orderBy('position')->orderBy('name')->get()->map(fn ($t) => ['v' => (string) $t->id, 'l' => $t->name])->prepend(['v' => 'none', 'l' => 'Sem equipe'])->all(),
            'priority' => $enum(Priority::cases()),
            'nature'   => $enum(Nature::cases()),
            'assignee' => auth()->user()->isTeam()
                ? User::withRole(Role::Agent)->orderBy('name')->get()->map(fn ($u) => ['v' => $u->id, 'l' => $u->name])->prepend(['v' => 'none', 'l' => 'Sem responsável'])->all()
                : [],
        ];
    }
}
