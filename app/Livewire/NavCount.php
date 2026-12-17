<?php

namespace App\Livewire;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Pílula do menu: só o que pede ação da pessoa. */
class NavCount extends Component
{
    #[Locked]
    public string $kind;

    public function render(): string
    {
        $user  = auth()->user();
        $count = match ($this->kind) {
            'mine'   => Ticket::where('requester_id', $user->id)->whereIn('status', [TicketStatus::Waiting, TicketStatus::Validation])->count(),
            'stack'  => Ticket::whereIn('status', [TicketStatus::Queued, TicketStatus::InProgress])->whereHas('assignees', fn ($a) => $a->whereKey($user->id))->count(),
            'triage' => $user->isManager() ? Ticket::where('status', TicketStatus::New)->whereIn('region', $user->regions)->count() : 0,
            default  => 0,
        };

        return '<div wire:poll.60s>' . ($count ? '<span class="badge text-bg-danger">' . $count . '</span>' : '') . '</div>';
    }
}
