<?php

namespace App\Livewire\Tickets;

use App\Livewire\Concerns\{CollectsFiles, HandlesTickets};
use App\Models\Ticket;
use App\Services\Sla\SlaClock;
use App\Services\Tickets\{TicketDesk, TicketFlow};
use App\Support\TicketActions;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Show extends Component
{
    use CollectsFiles;
    use HandlesTickets;

    #[Locked]
    public Ticket $ticket;

    public string $body = '';

    public function mount(Ticket $ticket): void
    {
        $this->authorize('view', $ticket);
    }

    /** A equipe escolhe o destino no botão, a cada mensagem: não há padrão que possa vazar uma nota interna. */
    public function send(bool $internal, TicketDesk $desk, TicketFlow $flow): void
    {
        $this->ticket->refresh();
        $this->validate(['body' => ['required', 'string', 'min:2', 'max:10000']], ['body.*' => 'Escreva a mensagem.']);

        $sent = $this->attempt(function () use ($desk, $flow, $internal) {
            $desk->comment($this->ticket, auth()->user(), $this->body, $internal, $this->files);

            if (!$internal) {
                $flow->requesterAnswered($this->ticket, auth()->user());
            }
        }, $internal ? 'Nota interna salva.' : 'Mensagem enviada.');

        if ($sent) {
            $this->reset('body', 'files');
        }
    }

    public function follow(): void
    {
        $this->authorize('view', $this->ticket);
        // Solicitante já acompanha; quem chegou como observador perderia o acesso ao sair, então só a equipe alterna.
        $this->authorize('viewInternal', $this->ticket);
        $this->ticket->watchers()->toggle(auth()->id());
    }

    public function render(SlaClock $clock): View
    {
        $ticket = $this->ticket->refresh();
        $user   = auth()->user();
        $this->authorize('view', $ticket);
        $ticket->load(['category', 'subcategory', 'topic', 'team', 'requester', 'assignees', 'difficulty', 'rejectionReason', 'duplicateOf', 'watchers', 'articles']);

        $internal = $user->can('viewInternal', $ticket);
        $public   = fn ($query) => $internal ? $query : $query->where('internal', false);
        $consumed = $ticket->solution_minutes ? $clock->consumed($ticket, now()) : null;

        return view('livewire.tickets.show', [
            'internal'    => $internal,
            'comments'    => $public($ticket->comments())->with(['user', 'attachments'])->oldest('id')->get(),
            'attachments' => $public($ticket->attachments())->whereNull('comment_id')->get(),
            'events'      => $public($ticket->events())->with('user:id,name')->latest('id')->get(),
            'resolution'  => $ticket->resolution()->with(['user:id,name', 'rootCause'])->first(),
            'actions'     => TicketActions::for($user, $ticket),
            'consumed'    => $consumed,
            'modalData'   => $this->modalData(),
        ])->title("{$ticket->code} · {$ticket->title}");
    }
}
