<div class="closure-dash my-panel ops-list {{ ($heading['control'] ?? false) ? 'ops-control' : '' }}" @unless ($modal) wire:poll.visible.30s @endunless>
    <x-ops.hero :eyebrow="$heading['eyebrow']" :title="$heading['title']" :subtitle="$heading['subtitle']" class="{{ ($heading['control'] ?? false) ? 'ops-hero--control' : '' }}">
        <x-ops.legend />
    </x-ops.hero>

    @if ($statCounts)
        <div class="ops-stats">
            @foreach ($statCounts as $stat)
                <x-ops.stat :tone="$stat['status']->tone()" :icon="$stat['status']->icon()" :label="$stat['status']->label()" :value="$stat['total']" :active="$status === $stat['status']->value" wire:click="toggleStatus('{{ $stat['status']->value }}')" />
            @endforeach
        </div>
    @endif

    <section class="ops-toolbar" aria-label="Busca e filtros">
        @isset($heading['switch'])<div class="ops-toolbar-row" data-tour="pilha.visao"><x-ops.segmented name="list-view" :options="$heading['switch']" label="Mostrar" wire:model.live="view" /></div>@endisset
        <div class="ops-toolbar-row">
            <x-ops.search placeholder="Número, título, erro ou pessoa" label="Buscar chamado" wire:model.live.debounce.500ms="search" />
            <x-ops.toggle label="Vencidos" icon="ri-alarm-warning-line" :on="$late" wire:click="toggleLate" />
            <span data-tour="lista.filtros"><x-ops.filters :payload="$this->listFilterPayload()" /></span>
            @if ($filtered)<button type="button" class="ops-chips-clear ms-auto" wire:click="clearAll">Limpar tudo</button>@endif
        </div>
        <x-ops.chips :chips="$this->listFilterChips()" />
    </section>

    <section class="mp-panel">
        <div class="mp-panel-head">
            <h2 class="mp-panel-title">{{ $tickets->total() }} {{ $tickets->total() === 1 ? 'chamado' : 'chamados' }}</h2>
            <span class="small text-muted" wire:loading.delay>Atualizando…</span>
        </div>

        @if ($tickets->isEmpty())
            <x-closure.empty-state :title="$filtered ? 'Nada com esses filtros' : 'Tudo em dia'" :text="$filtered ? 'Mude a busca ou limpe os filtros.' : $heading['empty']" icon="{{ $filtered ? 'ri-search-line' : 'ri-checkbox-circle-line' }}" />
        @else
            <div class="ops-table-wrap" wire:loading.class="is-loading-soft" wire:target="search,toggleLate,toggleStatus,applyListFilters,clearAll">
                <table class="ops-table desk-cards">
                    <colgroup>
                        @if ($sortable)<col style="width:30px">@endif
                        <col style="width:105px"><col style="width:215px"><col style="width:185px"><col style="width:105px">
                        @if ($team)<col style="width:105px">@endif
                        <col style="width:135px"><col style="width:165px">
                    </colgroup>
                    <thead>
                        <tr>
                            @if ($sortable)<th scope="col"><span class="visually-hidden">Ordem</span></th>@endif
                            <th scope="col">Chamado</th><th scope="col" class="is-left">Assunto</th><th scope="col">Situação</th><th scope="col">Prioridade</th>
                            @if ($team)<th scope="col">Responsável</th>@endif
                            <th scope="col">Prazo</th><th scope="col">Ações</th>
                        </tr>
                    </thead>
                    <tbody @if ($sortable) wire:sort="reorder" @endif>
                        @foreach ($tickets as $ticket)
                            <tr wire:key="t-{{ $ticket->id }}" class="ops-row-{{ $ticket->rowState() }}" @if ($sortable) wire:sort:item="{{ $ticket->id }}" @endif>
                                @if ($sortable)
                                    <td class="is-drag">@if ($ticket->queue_position)<span class="desk-drag" wire:sort:handle @if ($loop->first) data-tour="lista.arrastar" @endif title="Arraste para mudar a ordem"><i class="ri-draggable" aria-hidden="true"></i></span>@endif</td>
                                @endif
                                <td><a href="{{ route('tickets.show', $ticket) }}" class="desk-code" @if ($loop->first) data-tour="lista.chamado" @endif>{{ $ticket->code }}</a><div class="desk-meta">{{ $ticket->region }}</div></td>
                                <td class="is-left">
                                    <a href="{{ route('tickets.show', $ticket) }}" class="desk-title" title="{{ $ticket->title }}">{{ $ticket->title }}</a>
                                    <span class="desk-meta"><i class="{{ $ticket->category->icon ?: 'ri-price-tag-3-line' }}" aria-hidden="true"></i> {{ $ticket->catalogPath() }} · {{ $ticket->requester->name }} · {{ $ticket->created_at->diffForHumans() }}</span>
                                </td>
                                <td><x-desk.status :status="$ticket->status" /></td>
                                <td><x-ops.badge :tone="$ticket->priority->tone()" :label="$ticket->priority->label()" />@if ($ticket->nature)<div class="desk-meta">{{ $ticket->nature->label() }}</div>@endif @if ($team && $ticket->difficulty)<div class="desk-meta">{{ $ticket->difficulty->name }}</div>@endif</td>
                                @if ($team)<td>{{ $ticket->assignee?->name ?? '—' }}@if ($ticket->assignees->count() > 1)<div class="desk-meta">+{{ $ticket->assignees->count() - 1 }}</div>@endif @if ($ticket->team)<div><x-ops.badge sm :tone="$ticket->team->tone" :label="$ticket->team->name" /></div>@endif</td>@endif
                                <td><x-desk.due :ticket="$ticket" /></td>
                                <td @if ($loop->first) data-tour="lista.acoes" @endif><x-desk.menu :ticket="$ticket" :actions="\App\Support\TicketActions::for(auth()->user(), $ticket)" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-ops.pager :paginator="$tickets" :per-page="$perPage" />
        @endif
    </section>

    @include('livewire.tickets.modals')
</div>
