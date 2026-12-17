<div class="closure-dash my-panel ops-list ops-control" @unless ($modal) wire:poll.visible.30s @endunless>
    <x-ops.hero eyebrow="Controle" title="Quadro" subtitle="Os chamados abertos por situação. Arraste o cartão para outra coluna para mudar a situação, ou dentro da coluna para mudar a ordem." class="ops-hero--control" />
    <section class="ops-toolbar"><div class="ops-toolbar-row">
        @if (count(auth()->user()->regions) > 1)
            <select class="form-select form-select-sm w-auto" wire:model.live="region" aria-label="Unidade"><option value="">Todas as unidades</option>@foreach (auth()->user()->regions as $r)<option value="{{ $r }}">{{ \App\Models\Unit::nameOf($r) }}</option>@endforeach</select>
        @endif
        <select class="form-select form-select-sm w-auto" wire:model.live="team" aria-label="Equipe"><option value="">Todas as equipes</option>@foreach ($teams as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>
        <select class="form-select form-select-sm w-auto" wire:model.live="assignee" aria-label="Responsável"><option value="">Todos os responsáveis</option>@foreach ($developers as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>
    </div></section>
    <div class="desk-board" wire:loading.class="is-loading-soft">
        @foreach ($columns as $column)
            <section class="desk-col tone-{{ $column['status']->tone() }}" wire:key="col-{{ $column['status']->value }}" aria-label="{{ $column['status']->label() }}">
                <h2 class="desk-col-head"><i class="{{ $column['status']->icon() }}" aria-hidden="true"></i> {{ $column['status']->label() }} <span class="ms-auto text-muted">{{ $column['total'] }}</span></h2>
                <ul wire:sort="drop" wire:sort:group="quadro" wire:sort:group-id="{{ $column['status']->value }}" @if ($loop->first) data-tour="quadro.coluna" @endif>
                    @foreach ($column['tickets'] as $ticket)
                        <li class="desk-ticket {{ $ticket->isLate() ? 'is-late' : '' }}" wire:key="b-{{ $ticket->id }}-{{ $ticket->updated_at->timestamp }}" wire:sort:item="{{ $ticket->id }}" title="Arraste para outra coluna ou para mudar a ordem">
                            <span class="desk-meta"><i class="{{ $ticket->category->icon ?: 'ri-price-tag-3-line' }}" aria-hidden="true"></i> {{ $ticket->code }} · {{ $ticket->region }} · {{ $ticket->catalogPath() }}</span>
                            <a href="{{ route('tickets.show', $ticket) }}">{{ $ticket->title }}</a>
                            <div class="d-flex flex-wrap align-items-center gap-1">
                                <x-ops.badge sm :tone="$ticket->priority->tone()" :label="$ticket->priority->label()" />
                                @if ($ticket->isLate())<x-ops.badge sm tone="red" label="Vencido" />@endif
                                @if ($ticket->team)<x-ops.badge sm :tone="$ticket->team->tone" :label="$ticket->team->name" />@endif
                                @if ($ticket->assignee)<span class="desk-avatar is-sm" title="{{ $ticket->assignee->name }}">{{ $ticket->assignee->initials() }}</span>@endif
                                <span class="ms-auto" wire:sort:ignore><x-desk.menu :ticket="$ticket" :actions="\App\Support\TicketActions::for(auth()->user(), $ticket)" :primary="false" /></span>
                            </div>
                        </li>
                    @endforeach
                </ul>
                @if ($column['total'] > $column['tickets']->count())<a class="small" href="{{ route('management.queue', ['sit' => $column['status']->value]) }}">Ver os {{ $column['total'] }} na Fila geral</a>@endif
            </section>
        @endforeach
    </div>
    @include('livewire.tickets.modals')
</div>
