@php $late = $ticket->isLate(); $primary = collect($actions)->filter(fn ($a, $k) => \App\Support\TicketActions::isPrimary($k) || $k === 'reopen'); @endphp
<div class="closure-dash my-panel ops-list" wire:poll.60s.visible>
    <x-ops.hero data-tour="chamado.acoes" :eyebrow="$ticket->code . ' · ' . \App\Models\Unit::nameOf($ticket->region)" :title="$ticket->title" :subtitle="$ticket->catalogPath() . ' · aberto por ' . $ticket->requester->name . ' em ' . $ticket->created_at->format('d/m/Y H:i')">
        @foreach ($primary as $key => $action)
            <button type="button" class="btn btn-light btn-sm btn-dash" wire:click="act('{{ $key }}', {{ $ticket->id }})" wire:loading.attr="disabled"><i class="{{ $action['icon'] }}" aria-hidden="true"></i> {{ $action['label'] }}</button>
        @endforeach
    </x-ops.hero>

    <x-desk.journey :ticket="$ticket" />

    <div class="row g-3">
        <div class="col-12 col-xl-8">
            @if ($ticket->status->value === 'waiting' && $ticket->requester_id === auth()->id())
                <div class="alert alert-warning"><strong>A equipe precisa da sua resposta.</strong> Responda abaixo para o atendimento continuar.</div>
            @elseif ($ticket->status->value === 'validation' && $ticket->requester_id === auth()->id())
                <div class="alert alert-success"><strong>A solução está pronta.</strong> Confira e confirme no topo da página, ou diga o que ainda falta.</div>
            @elseif ($ticket->status->value === 'rejected')
                <div class="alert alert-danger"><strong>Rejeitado: {{ $ticket->rejectionReason?->name }}.</strong>
                    @if ($ticket->duplicateOf) Acompanhe pelo chamado <a href="{{ route('tickets.show', $ticket->duplicateOf) }}" class="fw-bold">{{ $ticket->duplicateOf->code }}</a>. @endif</div>
            @endif

            @if ($resolution)
                <section class="desk-card desk-card--solution"><h2 class="desk-card-title"><i class="ri-check-double-line" aria-hidden="true"></i> Solução @if (!in_array($ticket->status->value, ['validation', 'done'], true))<small class="text-muted fw-normal">(entrega anterior; o chamado foi reaberto)</small>@endif</h2>
                    <div class="desk-text">{{ $resolution->solution }}</div>
                    <div class="desk-meta mt-2">{{ $resolution->user->name }} · {{ $resolution->created_at->format('d/m/Y H:i') }}</div>
                    @if ($internal)<hr><dl class="desk-facts"><dt>Causa raiz</dt><dd>{{ $resolution->rootCause->name }}</dd></dl><div class="desk-text small mt-2"><strong>Causa:</strong> {{ $resolution->cause }}</div>
                        @if ($resolution->prevention)<div class="desk-text small mt-1"><strong>Como evitar:</strong> {{ $resolution->prevention }}</div>@endif @endif
                </section>
            @endif

            <section class="desk-card"><h2 class="desk-card-title">Descrição</h2><div class="desk-text">{{ $ticket->description }}</div>
                @foreach ($ticket->details ?? [] as $detail)
                    <div class="desk-detail"><h3 class="desk-detail-label">{{ $detail['label'] }}</h3><div class="desk-text">{{ $detail['value'] }}</div></div>
                @endforeach
                <x-desk.files :files="$attachments" /></section>

            <section class="desk-card" data-tour="chamado.conversa"><h2 class="desk-card-title">Conversa</h2>
                @forelse ($comments as $comment)
                    <article class="desk-msg {{ $comment->internal ? 'is-internal' : ($comment->user_id === auth()->id() ? 'is-mine' : '') }}" wire:key="c-{{ $comment->id }}">
                        <span class="desk-avatar" aria-hidden="true">{{ $comment->user->initials() }}</span>
                        <div class="desk-msg-box"><div class="desk-msg-head"><strong>{{ $comment->user->name }}</strong>@if ($comment->internal)<x-ops.badge sm tone="amber" icon="ri-lock-line" label="Nota interna" hint="Só a equipe vê" />@endif<time datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->format('d/m/Y H:i') }}</time></div>
                            <div class="desk-text">{{ $comment->body }}</div><x-desk.files :files="$comment->attachments" /></div>
                    </article>
                @empty
                    <p class="text-muted small">Nenhuma mensagem ainda.</p>
                @endforelse

                @can('comment', $ticket)
                    <div class="desk-drop mt-3" data-desk-drop>
                        <label class="form-label fw-bold" for="msg">Escrever</label>
                        <textarea id="msg" rows="3" class="form-control mb-2" wire:model="body" placeholder="Mensagem, resposta ou complemento"></textarea><x-desk.error field="body" />
                        <x-desk.upload :files="$files" />
                        <div class="d-flex flex-wrap gap-2 mt-3">
                            <button type="button" class="btn btn-primary" wire:click="send(false)" wire:loading.attr="disabled"><i class="ri-send-plane-line" aria-hidden="true"></i> {{ $internal ? 'Enviar para todos' : 'Enviar' }}</button>
                            @if ($internal)<button type="button" class="btn btn-warning" wire:click="send(true)" wire:loading.attr="disabled"><i class="ri-lock-line" aria-hidden="true"></i> Salvar nota interna</button>@endif
                        </div>
                        @if ($internal)<p class="small text-muted mt-2 mb-0">"Enviar para todos" inclui o solicitante. A nota interna só a equipe vê.</p>@endif
                    </div>
                @else
                    <p class="text-muted small mb-0">Chamado encerrado: a conversa está fechada.</p>
                @endcan
            </section>
        </div>

        <aside class="col-12 col-xl-4">
            <section class="desk-card"><div class="d-flex justify-content-between align-items-center mb-3"><x-desk.status :status="$ticket->status" /><x-desk.menu :ticket="$ticket" :actions="collect($actions)->except($primary->keys())->all()" :primary="false" /></div>
                <dl class="desk-facts">
                    <dt>Categoria</dt><dd><i class="{{ $ticket->leafCategory()->iconOrInherited() }}" aria-hidden="true"></i> {{ $ticket->catalogPath() }}</dd>
                    <dt>Unidade afetada</dt><dd>{{ \App\Models\Unit::nameOf($ticket->region) }}</dd>
                    <dt>Equipe</dt><dd>@if ($ticket->team)<x-ops.badge sm :tone="$ticket->team->tone" :label="$ticket->team->name" />@else A definir @endif</dd>
                    <dt>Prazo</dt><dd><x-desk.due :ticket="$ticket" /></dd>
                    <dt>Prioridade</dt><dd><x-ops.badge :tone="$ticket->priority->tone()" :label="$ticket->priority->label()" /></dd>
                    <dt>Natureza</dt><dd>{{ $ticket->nature?->label() ?? 'A definir na triagem' }}</dd>
                    <dt>Responsável</dt><dd>@forelse ($ticket->assignees as $person){{ $person->name }}@if ($internal && $ticket->assignees->count() > 1) ({{ $person->pivot->share }}%)@endif{{ $loop->last ? '' : ', ' }}@empty Ainda sem responsável @endforelse</dd>
                    <dt>Impacto informado</dt><dd>{{ $ticket->impact->label() }}</dd>
                    @if ($ticket->screen)<dt>Tela</dt><dd>{{ $ticket->screen }}</dd>@endif
                    @if ($ticket->error_ref)<dt>Código do erro</dt><dd>{{ $ticket->error_ref }} <x-ops.copy :value="$ticket->error_ref" label="código" /></dd>@endif
                    @if ($internal && $ticket->difficulty)<dt>Dificuldade</dt><dd>{{ $ticket->difficulty->name }} ({{ $ticket->points }} pt)</dd>@endif
                    @if ($ticket->reopen_count)<dt>Reaberto</dt><dd>{{ $ticket->reopen_count }}×@if ($internal) ({{ $ticket->rework_count }} por falha)@endif</dd>@endif
                </dl>
                @if ($consumed !== null && $ticket->status->isOpen())
                    @php $pct = min(100, (int) round($consumed / $ticket->solution_minutes * 100)); @endphp
                    <div class="mt-3 tone-{{ $late ? 'red' : ($pct >= 75 ? 'amber' : 'green') }}"><div class="d-flex justify-content-between small mb-1"><span>Tempo usado</span><strong>{{ \App\Support\Duration::text($consumed) }} de {{ \App\Support\Duration::text($ticket->solution_minutes) }}</strong></div>
                        <div class="desk-clock" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Prazo usado"><span style="--pct: {{ $pct }}"></span></div></div>
                @endif
                @if ($internal)<button type="button" class="btn btn-outline-secondary btn-sm w-100 mt-3" wire:click="follow"><i class="ri-eye-line" aria-hidden="true"></i> {{ $ticket->watchers->contains(auth()->user()) ? 'Deixar de acompanhar' : 'Acompanhar' }}</button>@endif
            </section>
            @if ($internal && $ticket->articles->isNotEmpty())
                <section class="desk-card"><h2 class="desk-card-title">Artigos deste chamado</h2>@foreach ($ticket->articles as $a)<a class="d-block" href="{{ route('knowledge.show', $a) }}">{{ $a->title }}</a>@endforeach</section>
            @endif
            <section class="desk-card" data-tour="chamado.historico"><h2 class="desk-card-title">Histórico</h2>
                <ol class="ops-tl is-compact">
                    @foreach ($events as $event)
                        <li class="ops-tl-item tone-{{ $event->tone() }}" wire:key="e-{{ $event->id }}"><div class="ops-tl-rail"><span class="ops-tl-node"><i class="{{ $event->icon() }}" aria-hidden="true"></i></span></div>
                            <div class="ops-tl-body py-2"><div class="small fw-bold">{{ $event->text }} @if ($event->internal)<i class="ri-lock-line text-muted" title="Só a equipe vê"></i>@endif</div>
                                @if ($event->reason)<div class="ops-tl-text small">{{ $event->reason }}</div>@endif
                                <div class="desk-meta">{{ $event->user?->name ?? 'Sistema' }} · {{ $event->created_at->format('d/m/Y H:i') }}</div></div></li>
                    @endforeach
                </ol></section>
        </aside>
    </div>
    @include('livewire.tickets.modals')
</div>
