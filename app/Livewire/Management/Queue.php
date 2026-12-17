<?php

namespace App\Livewire\Management;

use App\Enums\TicketStatus;
use App\Livewire\Tickets\TicketList;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;

class Queue extends TicketList
{
    protected function heading(): array
    {
        return ['eyebrow' => 'Controle', 'title' => 'Fila geral', 'control' => true, 'empty' => 'Nenhum chamado aberto neste recorte.',
            'subtitle'    => $this->sortable() ? 'Todos os chamados abertos. Arraste pela alça para mudar a ordem de atendimento.' : 'Todos os chamados abertos, na ordem de atendimento.'];
    }

    protected function base(): Builder
    {
        return Ticket::open()->whereIn('region', auth()->user()->regions);
    }

    protected function stats(): array
    {
        return [TicketStatus::New, TicketStatus::Queued, TicketStatus::InProgress, TicketStatus::Waiting, TicketStatus::OnHold, TicketStatus::Validation];
    }

    protected function sortable(): bool
    {
        return auth()->user()->isManager();
    }
}
