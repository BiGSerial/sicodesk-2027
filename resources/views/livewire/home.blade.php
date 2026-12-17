<div class="closure-dash my-panel ops-list">
    <x-ops.hero :eyebrow="now()->translatedFormat('l, d \d\e F')" :title="'Olá, ' . auth()->user()->firstName()" subtitle="O que precisa de você agora.">
        <a href="{{ route('tickets.create') }}" class="btn btn-light btn-sm btn-dash"><i class="ri-add-line" aria-hidden="true"></i> Abrir chamado</a>
    </x-ops.hero>
    <div class="row g-3 mb-3">
        @foreach ($cards as [$tone, $icon, $label, $value, $note, $url])
            <div class="col-12 col-sm-6 col-xl"><a href="{{ $url }}" class="d-block h-100 text-decoration-none"><x-home.hero-card :tone="$tone" :icon="$icon" :label="$label" :value="$value" :note="$note" class="h-100" /></a></div>
        @endforeach
    </div>
    <section class="mp-panel">
        <div class="mp-panel-head"><h2 class="mp-panel-title">Comece por aqui</h2></div>
        @if ($tickets->isEmpty())
            <x-closure.empty-state icon="ri-checkbox-circle-line" title="Tudo em dia" text="Nada espera por você agora." />
        @else
            <div class="ops-table-wrap"><table class="ops-table desk-cards">
                <colgroup><col style="width:120px"><col style="width:420px"><col style="width:180px"><col style="width:110px"><col style="width:140px"></colgroup>
                <thead><tr><th scope="col">Chamado</th><th scope="col" class="is-left">Assunto</th><th scope="col">Situação</th><th scope="col">Prioridade</th><th scope="col">Prazo</th></tr></thead>
                <tbody>@foreach ($tickets as $ticket)
                    <tr class="ops-row-{{ $ticket->rowState() }}"><td><a class="desk-code" href="{{ route('tickets.show', $ticket) }}">{{ $ticket->code }}</a></td>
                        <td class="is-left"><a class="desk-title" href="{{ route('tickets.show', $ticket) }}">{{ $ticket->title }}</a><span class="desk-meta">{{ $ticket->catalogPath() }} · {{ $ticket->assignee?->name ?? 'sem responsável' }}</span></td>
                        <td><x-desk.status :status="$ticket->status" /></td><td><x-ops.badge :tone="$ticket->priority->tone()" :label="$ticket->priority->label()" /></td><td><x-desk.due :ticket="$ticket" /></td></tr>
                @endforeach</tbody></table></div>
        @endif
    </section>
</div>
