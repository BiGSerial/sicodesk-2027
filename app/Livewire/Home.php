<?php

namespace App\Livewire;

use App\Enums\{Role, TicketStatus};
use App\Models\Ticket;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** Responde "o que precisa de mim agora?". Cada cartão leva à lista já filtrada. */
class Home extends Component
{
    public function render(): View
    {
        $user    = auth()->user();
        $cards   = [];
        $mine    = fn () => Ticket::where('requester_id', $user->id);
        $region  = fn () => Ticket::whereIn('region', $user->regions);
        $stack   = fn () => Ticket::open()->whereHas('assignees', fn ($a) => $a->whereKey($user->id));
        $urgents = [];

        if ($user->isManager()) {
            $cards[]   = ['blue', 'ri-filter-3-line', 'Para triar', $region()->open()->whereNull('triaged_at')->count(), 'Chamados novos', route('management.triage')];
            $cards[]   = ['red', 'ri-alarm-warning-line', 'Vencidos', $region()->late()->count(), 'Triagem ou solução fora do prazo', route('management.queue', ['venc' => 1])];
            $cards[]   = ['amber', 'ri-user-unfollow-line', 'Sem responsável', $region()->where('status', TicketStatus::Queued)->whereNull('assignee_id')->count(), 'Triados, esperando alguém', route('management.queue', ['sit' => 'queued', 'f' => ['assignee' => ['none']]])];
            $urgents[] = $region()->late();
            $urgents[] = $region()->where('status', TicketStatus::New);
        }

        if ($user->hasRole(Role::Agent)) {
            $cards[]   = ['blue', 'ri-stack-line', 'Na minha pilha', $stack()->count(), 'Chamados abertos com você', route('work.stack')];
            $cards[]   = ['red', 'ri-timer-flash-line', 'Meus vencidos', $stack()->late()->count(), 'Passaram do prazo', route('work.stack', ['venc' => 1])];
            $urgents[] = $stack()->whereIn('status', [TicketStatus::Queued, TicketStatus::InProgress]);
        }

        $cards[]   = ['amber', 'ri-question-answer-line', 'Esperam você', $mine()->whereIn('status', [TicketStatus::Waiting, TicketStatus::Validation])->count(), 'Pergunta para responder ou solução para conferir', route('tickets.mine')];
        $cards[]   = ['green', 'ri-inbox-line', 'Meus em aberto', $mine()->open()->count(), 'Chamados que você abriu', route('tickets.mine')];
        $urgents[] = $mine()->open();
        array_unshift($urgents, $mine()->whereIn('status', [TicketStatus::Waiting, TicketStatus::Validation]));

        return view('livewire.home', [
            'cards'   => $cards,
            'tickets' => collect($urgents)
                ->flatMap(fn ($query) => $query->with(['category:id,name,icon', 'subcategory:id,name', 'topic:id,name', 'team:id,name,tone', 'assignee:id,name'])->orderByDesc('priority_weight')->orderBy('created_at')->limit(8)->get())
                ->unique('id')->take(8),
        ])->title('Início');
    }
}
