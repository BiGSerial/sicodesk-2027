<?php

namespace App\Livewire\Management;

use App\Enums\{Role, TicketStatus};
use App\Livewire\Concerns\HandlesTickets;
use App\Models\{Team, Ticket, User};
use App\Services\Tickets\TicketFlow;
use App\Support\TicketActions;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * A fila em colunas. Arrastar o cartão para outra coluna dispara a ação daquela passagem: a que pede dados (triagem, solução,
 * motivo) abre o formulário; a outra roda direto. Arrastar dentro da coluna muda a ordem da fila.
 */
class Board extends Component
{
    use HandlesTickets;

    private const PER_COLUMN = 30;

    #[Url(as: 'reg', except: '')]
    public string $region = '';

    #[Url(as: 'eq', except: '')]
    public string $team = '';

    #[Url(as: 'resp', except: '')]
    public string $assignee = '';

    /** Para cada coluna de destino, as ações que levam até ela, na ordem de preferência. */
    private const DROP_ACTIONS = [
        'queued'      => ['triage', 'resume', 'release', 'unassign'],
        'in_progress' => ['start', 'claim', 'resume', 'release', 'assign'],
        'waiting'     => ['askRequester'],
        'on_hold'     => ['hold'],
        'validation'  => ['resolve'],
        'new'         => [],
    ];

    /** Soltou um cartão (`wire:sort` com grupo): na mesma coluna muda a ordem; em outra, roda a ação da passagem. */
    public function drop(int|string $id, int $position, string $to): void
    {
        $ticket = $this->ticketFor((int) $id);
        $target = TicketStatus::tryFrom($to);

        if ($target === null) {
            return;
        }

        if ($ticket->status === $target) {
            $this->reorderIn($ticket, $position);

            return;
        }

        $actions = TicketActions::for(auth()->user(), $ticket);
        $action  = collect(self::DROP_ACTIONS[$target->value] ?? [])->first(fn (string $a) => isset($actions[$a]));

        if ($action === null) {
            $this->toast($target === TicketStatus::New
                ? 'Chamado já triado não volta para Novo.'
                : "Não dá para levar {$ticket->code} de “{$ticket->status->label()}” para “{$target->label()}”. Veja as ações do cartão.", 'warning');

            return;
        }

        // Assumir para "Em atendimento" já inicia o atendimento.
        if ($action === 'claim') {
            $flow = app(TicketFlow::class);
            $this->attempt(function () use ($flow, $ticket) {
                $flow->claim($ticket, auth()->user());
                $flow->start($ticket->refresh(), auth()->user());
            }, "{$ticket->code} é seu e já está em atendimento.");

            return;
        }

        if ($action === 'assign') {
            $this->toast('Defina quem atende. Depois, a pessoa inicia o atendimento.', 'info');
        }

        $this->act($action, $ticket->id);
    }

    /** Vai para antes do cartão que estava naquela posição da coluna. */
    private function reorderIn(Ticket $ticket, int $position): void
    {
        if (!Gate::allows('prioritize', $ticket)) {
            $this->toast('Só o gestor muda a ordem da fila.', 'warning');

            return;
        }

        $ids  = $this->columnQuery($ticket->status)->limit(self::PER_COLUMN)->pluck('id')->reject(fn ($other) => $other === $ticket->id)->values();
        $next = $ids->get($position);

        $this->attempt(fn () => app(TicketFlow::class)->placeBefore($ticket, auth()->user(), $next), 'Ordem atualizada.');
    }

    private function columnQuery(TicketStatus $status): \Illuminate\Database\Eloquent\Builder
    {
        return Ticket::where('status', $status)->whereIn('region', auth()->user()->regions)
            ->when($this->region !== '', fn ($q) => $q->where('region', $this->region))
            ->when($this->team !== '', fn ($q) => $q->where('team_id', $this->team))
            ->when($this->assignee !== '', fn ($q) => $q->whereHas('assignees', fn ($a) => $a->whereKey($this->assignee)))
            ->orderByRaw('queue_position is null')->orderBy('queue_position')->orderBy('created_at');
    }

    public function render(): View
    {
        $columns = [];

        foreach (TicketStatus::open() as $status) {
            $query = $this->columnQuery($status);

            $columns[] = [
                'status'  => $status,
                'total'   => (clone $query)->reorder()->count(),
                'tickets' => $query->with(['category:id,name,icon', 'subcategory:id,name', 'topic:id,name', 'team:id,name,tone', 'assignee:id,name', 'assignees'])
                    ->limit(self::PER_COLUMN)->get(),
            ];
        }

        return view('livewire.management.board', [
            'columns'    => $columns,
            'developers' => User::withRole(Role::Agent)->orderBy('name')->pluck('name', 'id'),
            'teams'      => Team::options(),
            'modalData'  => $this->modalData(),
        ])->title('Quadro');
    }
}
