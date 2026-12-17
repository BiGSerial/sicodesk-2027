<?php

namespace App\Livewire\Management;

use App\Livewire\Tickets\TicketList;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;

class Triage extends TicketList
{
    protected function heading(): array
    {
        return ['eyebrow' => 'Gestão', 'title' => 'Triagem', 'subtitle' => 'Chamados novos: defina natureza, prioridade, dificuldade e quem atende.', 'empty' => 'Nenhum chamado esperando triagem.'];
    }

    protected function base(): Builder
    {
        return Ticket::open()->whereIn('region', auth()->user()->regions)->whereNull('triaged_at');
    }

    protected function ordered(Builder $query): Builder
    {
        return $query->orderBy('triage_due_at');
    }
}
