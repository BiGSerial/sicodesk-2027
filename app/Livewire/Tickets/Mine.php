<?php

namespace App\Livewire\Tickets;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;

/** Abertos por mim ou que acompanho. O que espera resposta minha vem primeiro. */
class Mine extends TicketList
{
    protected function heading(): array
    {
        return ['eyebrow' => 'Chamados', 'title' => 'Meus chamados', 'subtitle' => 'O que você abriu ou acompanha, com a situação e o prazo de cada um.', 'empty' => 'Quando você abrir um chamado, ele aparece aqui.'];
    }

    protected function base(): Builder
    {
        $id = auth()->id();

        return Ticket::where(fn ($q) => $q->where('requester_id', $id)->orWhereHas('watchers', fn ($w) => $w->whereKey($id)));
    }

    protected function ordered(Builder $query): Builder
    {
        return $query->orderByRaw("field(status, 'waiting', 'validation') desc")
            ->orderByRaw("status in ('done', 'rejected', 'canceled')")->orderByDesc('created_at');
    }

    protected function stats(): array
    {
        return [TicketStatus::Waiting, TicketStatus::Validation, TicketStatus::New, TicketStatus::Queued, TicketStatus::InProgress, TicketStatus::Done];
    }
}
