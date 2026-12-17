@if ($modal)
@php
    ['ticket' => $mt, 'developers' => $developers, 'tree' => $tree, 'teams' => $teams, 'difficulties' => $difficulties, 'causes' => $causes, 'articles' => $articles, 'reasons' => $reasons] = $modalData;
    $titles = ['triage' => 'Triar chamado', 'classify' => 'Reclassificar', 'assign' => 'Definir responsável', 'unassign' => 'Devolver à fila', 'priority' => 'Mudar prioridade', 'agreedDate' => 'Mudar data combinada',
        'difficulty' => 'Mudar dificuldade', 'hold' => 'Colocar em espera', 'askRequester' => 'Pedir informação', 'resolve' => 'Entregar solução', 'reopen' => 'Ainda não resolveu',
        'rework' => 'Corrigir retrabalho', 'reject' => 'Rejeitar chamado', 'cancel' => 'Cancelar chamado'];
    $notes = [
        'unassign' => 'O chamado volta para a fila sem responsável, no mesmo lugar da ordem.', 'priority' => 'O prazo é refeito desde a triagem. O solicitante é avisado com o motivo.',
        'hold' => 'O prazo para de correr até alguém tirar da espera. Na data de revisão, os gestores são lembrados.', 'askRequester' => 'A pergunta vai para o solicitante e o prazo para até a resposta.',
        'difficulty' => 'A mudança altera os pontos do chamado nos relatórios e fica no histórico interno.', 'rework' => 'Retrabalho conta só quando a solução entregue falhou. Corrija aqui se a reabertura foi marcada por engano.',
        'reject' => 'O solicitante recebe o motivo e a explicação.', 'classify' => 'A mudança fica no histórico com o motivo. Os relatórios passam a contar o chamado na nova categoria.', 'cancel' => 'O atendimento para. Para retomar, será preciso abrir outro chamado.',
    ];
@endphp
<form wire:submit="submitModal">
    <x-ops.modal :title="$titles[$modal]" :eyebrow="$mt->code . ' · ' . $mt->title" close="closeModal" :tour="['triage' => 'triagem', 'resolve' => 'entregar'][$modal] ?? null" :size="in_array($modal, ['triage', 'resolve', 'classify'], true) ? 'modal-lg modal-dialog-scrollable' : ''">
        @isset($notes[$modal])<p class="ops-modal-note">{{ $notes[$modal] }}</p>@endisset

        @if ($modal === 'triage')
            <div class="desk-card desk-text small mb-3">{{ $mt->description }}</div>
            <h3 class="desk-card-title">Classificação <small class="text-muted fw-normal">escolhida pelo solicitante; corrija se precisar</small></h3>
            <div data-tour="triagem.classificacao"><x-desk.catalog-select :tree="$tree" :values="$form" :teams="$teams" /></div>
            <div class="row g-3 mb-3">
                <div class="col-sm-6"><label class="form-label" for="m-nature">Natureza</label>
                    <select id="m-nature" class="form-select" wire:model.live="form.nature">@foreach (\App\Enums\Nature::cases() as $n)<option value="{{ $n->value }}">{{ $n->label() }}</option>@endforeach</select></div>
                @if (($form['nature'] ?? '') === 'improvement')
                    <div class="col-sm-6"><label class="form-label" for="m-date">Data combinada</label><input id="m-date" type="date" class="form-control" wire:model="form.agreed_date" min="{{ today()->toDateString() }}"><x-desk.error field="form.agreed_date" /></div>
                @endif
            </div>
        @endif

        @if ($modal === 'classify')
            <x-desk.catalog-select :tree="$tree" :values="$form" :teams="$teams" />
        @endif

        @if (in_array($modal, ['triage', 'priority'], true))
            <fieldset class="mb-3" data-tour="triagem.prioridade"><legend class="form-label">Prioridade @if ($modal === 'triage')<small class="text-muted text-lowercase fw-normal">(impacto informado: {{ $mt->impact->label() }})</small>@endif</legend>
                <x-ops.segmented name="m-priority" :options="collect(\App\Enums\Priority::cases())->mapWithKeys(fn ($p) => [$p->value => $p->label()])->all()" label="Prioridade" wire:model="form.priority" />
                <x-desk.error field="form.priority" /></fieldset>
        @endif

        @if ($modal === 'agreedDate')
            <div class="mb-3"><label class="form-label" for="m-date">Nova data</label><input id="m-date" type="date" class="form-control" wire:model="form.agreed_date" min="{{ today()->toDateString() }}"><x-desk.error field="form.agreed_date" /></div>
        @endif

        @if (in_array($modal, ['triage', 'difficulty'], true))
            <fieldset class="mb-3" data-tour="triagem.dificuldade"><legend class="form-label">Dificuldade</legend>
                <div class="desk-choices">
                    @foreach ($difficulties as $d)
                        <div><input type="radio" class="btn-check" id="m-dif-{{ $d->id }}" name="m-dif" value="{{ $d->id }}" wire:model="form.difficulty_id">
                            <label class="desk-choice" for="m-dif-{{ $d->id }}"><strong>{{ $d->name }} · {{ $d->points }} pt</strong><small>{{ $d->hint }}</small></label></div>
                    @endforeach
                </div><x-desk.error field="form.difficulty_id" /></fieldset>
        @endif

        @if (in_array($modal, ['triage', 'assign'], true))
            @php $many = count(array_filter($form['team'] ?? [])) > 1; @endphp
            <fieldset class="mb-2" data-tour="triagem.responsavel"><legend class="form-label">Responsável @if ($modal === 'triage')<small class="text-muted text-lowercase fw-normal">(opcional: sem ninguém, fica na fila)</small>@endif</legend>
                @forelse ($developers as $dev)
                    <div class="d-flex align-items-center gap-2 py-1" wire:key="dev-{{ $dev['id'] }}">
                        <div class="form-check flex-grow-1 mb-0"><input class="form-check-input" type="checkbox" id="m-dev-{{ $dev['id'] }}" wire:model.live="form.team.{{ $dev['id'] }}">
                            <label class="form-check-label {{ $dev['match'] ? '' : 'text-muted' }}" for="m-dev-{{ $dev['id'] }}">{{ $dev['name'] }} @if ($dev['teams'])<x-ops.badge sm :tone="$dev['match'] ? 'teal' : 'muted'" :label="$dev['teams']" />@endif <small class="text-muted">{{ $dev['total'] }} {{ $dev['total'] === 1 ? 'aberto' : 'abertos' }}, {{ $dev['points'] }} pt</small>
                                @if ($dev['away'])<x-ops.badge sm tone="amber" :label="'ausente até ' . $dev['away']" />@endif</label></div>
                        @if ($many && !empty($form['team'][$dev['id']]))
                            <div class="input-group input-group-sm" style="width:110px"><input type="number" min="1" max="99" class="form-control" wire:model="form.share.{{ $dev['id'] }}" aria-label="Participação de {{ $dev['name'] }}"><span class="input-group-text">%</span></div>
                        @endif
                    </div>
                @empty
                    <p class="text-muted small mb-0">Nenhum atendente ativo nesta unidade.</p>
                @endforelse
                @if ($many)<p class="small text-muted mb-0">A participação divide os pontos e precisa somar 100%.</p>@endif
                <x-desk.error field="form.team" /></fieldset>
        @endif

        @if ($modal === 'hold')
            <div class="mb-3"><label class="form-label" for="m-review">Revisar em</label><input id="m-review" type="date" class="form-control" wire:model="form.review_on" min="{{ today()->addDay()->toDateString() }}"><x-desk.error field="form.review_on" /></div>
        @endif

        @if ($modal === 'resolve')
            <div data-tour="entregar.causa"><div class="mb-3"><label class="form-label" for="m-root">Causa raiz</label>
                <select id="m-root" class="form-select" wire:model="form.root_cause_id"><option value="">Escolha…</option>@foreach ($causes as $c)<option value="{{ $c->id }}">{{ $c->name }}{{ $c->hint ? ' · ' . $c->hint : '' }}</option>@endforeach</select><x-desk.error field="form.root_cause_id" /></div>
            <div class="mb-3"><label class="form-label" for="m-cause">O que causou</label><textarea id="m-cause" rows="3" class="form-control" wire:model="form.cause"></textarea><x-desk.error field="form.cause" /></div></div>
            <div class="mb-3" data-tour="entregar.solucao"><label class="form-label" for="m-solution">O que foi feito</label><textarea id="m-solution" rows="4" class="form-control" wire:model="form.solution"></textarea><div class="form-text">O solicitante lê este texto.</div><x-desk.error field="form.solution" /></div>
            <div class="mb-3"><label class="form-label" for="m-prev">Como evitar de novo <small class="text-muted text-lowercase fw-normal">(opcional)</small></label><textarea id="m-prev" rows="2" class="form-control" wire:model="form.prevention"></textarea></div>
            @if ($articles->isNotEmpty())
                <div class="mb-3"><label class="form-label" for="m-article">Um artigo da base ajudou? <small class="text-muted text-lowercase fw-normal">(opcional)</small></label>
                    <select id="m-article" class="form-select" wire:model="form.article_id"><option value="">Não</option>@foreach ($articles as $id => $title)<option value="{{ $id }}">{{ $title }}</option>@endforeach</select></div>
            @endif
            <div class="form-check" data-tour="entregar.artigo"><input class="form-check-input" type="checkbox" id="m-draft" wire:model="form.draft"><label class="form-check-label" for="m-draft">Criar rascunho de artigo na base de conhecimento</label></div>
        @endif

        @if ($modal === 'reopen')
            <fieldset class="mb-3"><legend class="form-label">O que aconteceu</legend>
                <div class="form-check"><input class="form-check-input" type="radio" id="m-f1" value="1" wire:model="form.failed"><label class="form-check-label" for="m-f1">A solução não funcionou</label></div>
                <div class="form-check"><input class="form-check-input" type="radio" id="m-f0" value="0" wire:model="form.failed"><label class="form-check-label" for="m-f0">Funcionou, mas preciso de algo a mais</label></div></fieldset>
        @endif

        @if ($modal === 'rework')
            <div class="mb-3"><label class="form-label" for="m-count">Reaberturas por falha da solução (de {{ $mt->reopen_count }})</label><input id="m-count" type="number" min="0" max="{{ $mt->reopen_count }}" class="form-control" wire:model="form.count"><x-desk.error field="form.count" /></div>
        @endif

        @if ($modal === 'reject')
            <div class="mb-3"><label class="form-label" for="m-rej">Motivo</label>
                <select id="m-rej" class="form-select" wire:model="form.rejection_reason_id"><option value="">Escolha…</option>@foreach ($reasons as $r)<option value="{{ $r->id }}">{{ $r->name }}{{ $r->hint ? ' · ' . $r->hint : '' }}</option>@endforeach</select><x-desk.error field="form.rejection_reason_id" /></div>
            <div class="mb-3"><label class="form-label" for="m-dup">Chamado original <small class="text-muted text-lowercase fw-normal">(se for duplicado)</small></label><input id="m-dup" class="form-control" placeholder="SD-26-00001" wire:model="form.duplicate"><x-desk.error field="form.duplicate" /></div>
        @endif

        @if (!in_array($modal, ['triage', 'assign', 'resolve'], true))
            <div><label class="form-label" for="m-reason">{{ match ($modal) { 'askRequester' => 'O que você precisa saber?', 'reopen' => 'Conte o que ainda falta', 'reject' => 'Explicação', default => 'Motivo' } }}</label>
                <textarea id="m-reason" rows="3" class="form-control" wire:model="form.reason"></textarea><x-desk.error field="form.reason" /></div>
        @endif

        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" wire:click="closeModal">Fechar</button>
            <button type="submit" class="btn {{ in_array($modal, ['reject', 'cancel'], true) ? 'btn-danger' : 'btn-primary' }}" wire:loading.attr="disabled"><i class="ri-check-line" aria-hidden="true"></i> {{ match ($modal) { 'triage' => 'Concluir triagem', 'askRequester' => 'Enviar pergunta', 'resolve' => 'Entregar', 'reopen' => 'Reabrir', 'reject' => 'Rejeitar', 'cancel' => 'Cancelar chamado', default => 'Salvar' } }}</button>
        </x-slot:footer>
    </x-ops.modal>
</form>
@endif
