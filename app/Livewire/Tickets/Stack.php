<?php

namespace App\Livewire\Tickets;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class Stack extends TicketList
{
    /** '' = comigo · livres = triados, sem responsável, das equipes da pessoa */
    #[Url(as: 'ver', except: '')]
    public string $view = '';

    public function updatedView(): void
    {
        $this->reset('status');
        $this->resetPage();
    }

    protected function heading(): array
    {
        return ['eyebrow' => 'Atendimento', 'title' => 'Minha pilha', 'empty' => $this->view === 'livres' ? 'Nenhum chamado livre para as suas equipes agora.' : 'Nada com você agora. Veja em "Livres da minha equipe" se há chamado esperando alguém.',
            'subtitle'    => $this->view === 'livres' ? 'Chamados já triados das suas equipes que ainda não têm responsável. Assuma o que for seu.' : 'Seus chamados abertos, na ordem definida pelo gestor. Comece pelo primeiro.',
            'switch'      => ['' => 'Comigo', 'livres' => 'Livres da minha equipe']];
    }

    protected function base(): Builder
    {
        $user = auth()->user();

        return $this->view === 'livres'
            ? Ticket::open()->whereIn('region', $user->regions)->where('status', TicketStatus::Queued)->whereNull('assignee_id')
                ->where(fn ($q) => $q->whereIn('team_id', $user->teams()->pluck('teams.id'))->orWhereNull('team_id'))
            : Ticket::visibleTo($user)->open()->whereHas('assignees', fn ($a) => $a->whereKey($user->id));
    }

    protected function stats(): array
    {
        return $this->view === 'livres' ? [] : [TicketStatus::Queued, TicketStatus::InProgress, TicketStatus::Waiting, TicketStatus::OnHold, TicketStatus::Validation];
    }
}
