<?php

namespace App\Policies;

use App\Enums\{Role, TicketStatus};
use App\Models\{Setting, Ticket, User};
use App\Services\Sla\WorkCalendar;

/** Quem pode o quê em cada situação. As telas escondem o botão com a mesma regra que a ação confere. */
class TicketPolicy
{
    public function view(User $user, Ticket $ticket): bool
    {
        return $ticket->requester_id === $user->id
            || ($user->isTeam() && $user->inRegion($ticket->region))
            || $ticket->watchers()->whereKey($user->id)->exists();
    }

    public function viewInternal(User $user, Ticket $ticket): bool
    {
        return $user->isTeam() && $user->inRegion($ticket->region);
    }

    public function comment(User $user, Ticket $ticket): bool
    {
        return $ticket->status->isOpen() && $this->view($user, $ticket);
    }

    /** Priorizar, atribuir, rejeitar, pausar, ordenar. */
    public function manage(User $user, Ticket $ticket): bool
    {
        return $user->isManager() && $user->inRegion($ticket->region);
    }

    public function triage(User $user, Ticket $ticket): bool
    {
        return $this->manage($user, $ticket) && $ticket->triaged_at === null
            && in_array($ticket->status, [TicketStatus::New, TicketStatus::Waiting], true);
    }

    public function assign(User $user, Ticket $ticket): bool
    {
        return $this->prioritize($user, $ticket) && $ticket->status !== TicketStatus::Validation;
    }

    public function prioritize(User $user, Ticket $ticket): bool
    {
        return $this->manage($user, $ticket) && $ticket->triaged_at !== null && $ticket->status->isOpen();
    }

    /** Corrigir categoria e equipe: enquanto o chamado está aberto e já triado (antes disso, a triagem faz isso). */
    public function classify(User $user, Ticket $ticket): bool
    {
        return $this->manage($user, $ticket) && $ticket->triaged_at !== null && $ticket->status->isOpen();
    }

    public function changeDifficulty(User $user, Ticket $ticket): bool
    {
        return $this->manage($user, $ticket) && $ticket->triaged_at !== null
            && !in_array($ticket->status, [TicketStatus::Rejected, TicketStatus::Canceled], true);
    }

    public function reject(User $user, Ticket $ticket): bool
    {
        return $this->manage($user, $ticket) && $ticket->status->allows(TicketStatus::Rejected);
    }

    public function hold(User $user, Ticket $ticket): bool
    {
        return $this->manage($user, $ticket) && $ticket->triaged_at !== null && $ticket->status->allows(TicketStatus::OnHold);
    }

    public function claim(User $user, Ticket $ticket): bool
    {
        return $user->hasRole(Role::Agent) && $user->inRegion($ticket->region) && $user->inTeam($ticket->team_id)
            && $ticket->status === TicketStatus::Queued && $ticket->assignee_id === null
            && Setting::value('self_assign');
    }

    public function start(User $user, Ticket $ticket): bool
    {
        return $ticket->status === TicketStatus::Queued && $ticket->assignee_id !== null && $this->works($user, $ticket);
    }

    public function release(User $user, Ticket $ticket): bool
    {
        return $ticket->status === TicketStatus::OnHold && $this->manage($user, $ticket);
    }

    public function askRequester(User $user, Ticket $ticket): bool
    {
        return $ticket->status->allows(TicketStatus::Waiting) && $this->works($user, $ticket);
    }

    /** Retomar sem esperar a resposta (ex.: respondeu por telefone). */
    public function resume(User $user, Ticket $ticket): bool
    {
        return $ticket->status === TicketStatus::Waiting && $this->works($user, $ticket);
    }

    public function resolve(User $user, Ticket $ticket): bool
    {
        return $ticket->status === TicketStatus::InProgress && $this->works($user, $ticket);
    }

    public function accept(User $user, Ticket $ticket): bool
    {
        return $ticket->status === TicketStatus::Validation
            && ($ticket->requester_id === $user->id || $this->manage($user, $ticket));
    }

    public function reopen(User $user, Ticket $ticket): bool
    {
        if ($ticket->requester_id !== $user->id && !$this->manage($user, $ticket)) {
            return false;
        }

        return $ticket->status === TicketStatus::Validation
            || ($ticket->status === TicketStatus::Done && $ticket->closed_at !== null
                && now() <= WorkCalendar::for($ticket->region)->addDays($ticket->closed_at, Setting::value('reopen_days')));
    }

    public function cancel(User $user, Ticket $ticket): bool
    {
        return $ticket->requester_id === $user->id && $ticket->status->allows(TicketStatus::Canceled);
    }

    private function works(User $user, Ticket $ticket): bool
    {
        return $this->manage($user, $ticket)
            || ($user->hasRole(Role::Agent) && $user->inRegion($ticket->region) && $ticket->isAssignedTo($user));
    }
}
