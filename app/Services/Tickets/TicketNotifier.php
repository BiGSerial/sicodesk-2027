<?php

namespace App\Services\Tickets;

use App\Enums\Role;
use App\Models\{Ticket, User};
use App\Notifications\TicketNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/** Escolhe quem recebe. Quem fez a ação nunca é avisado dela. */
final class TicketNotifier
{
    /** Solicitante, quem acompanha e responsáveis. */
    public function everyone(Ticket $ticket, ?User $actor, string $title, string $message): void
    {
        $this->send($ticket, $actor, $title, $message, collect([$ticket->requester])
            ->concat($ticket->watchers()->get())
            ->concat($ticket->assignees()->get()));
    }

    public function requester(Ticket $ticket, ?User $actor, string $title, string $message): void
    {
        $this->send($ticket, $actor, $title, $message, collect([$ticket->requester])->concat($ticket->watchers()->get()));
    }

    /** Responsáveis; sem responsável, os gestores da região. */
    public function team(Ticket $ticket, ?User $actor, string $title, string $message): void
    {
        $assignees = $ticket->assignees()->get();

        $assignees->isEmpty()
            ? $this->managers($ticket, $actor, $title, $message)
            : $this->send($ticket, $actor, $title, $message, $assignees);
    }

    public function managers(Ticket $ticket, ?User $actor, string $title, string $message): void
    {
        $this->send($ticket, $actor, $title, $message, User::withRole(Role::Manager)->inRegion($ticket->region)->get());
    }

    /** @param Collection<int, User> $users */
    private function send(Ticket $ticket, ?User $actor, string $title, string $message, Collection $users): void
    {
        $users = $users->filter(fn (User $user) => $user->active && $user->id !== $actor?->id)->unique('id');

        Notification::send($users, new TicketNotification($ticket->code, $title, $message));
    }
}
