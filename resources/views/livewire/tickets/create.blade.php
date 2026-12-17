<div class="closure-dash my-panel ops-list">
    <x-ops.hero eyebrow="Chamados" title="Abrir chamado" subtitle="Diga sobre o que é, onde afeta e o quanto atrapalha. O resto é com a equipe." />
    <div class="row g-3">
        <div class="col-12 col-xl-8">
            <form wire:submit="save" class="desk-steps">
                {{-- 1. Catálogo: cartões da categoria, depois as subcategorias e sub-tópicos dela. --}}
                <section class="desk-step" data-tour="abrir.categoria">
                    <header class="desk-step-head"><span class="desk-step-n">1</span><div><h2 class="desk-step-title">Sobre o que é?</h2><p class="desk-step-sub">Escolha a categoria. Isso leva o chamado direto para a equipe certa.</p></div></header>
                    <div class="desk-tiles" role="radiogroup" aria-label="Categoria">
                        @foreach ($tree as $c)
                            <button type="button" role="radio" aria-checked="{{ $categoryId === (string) $c['id'] ? 'true' : 'false' }}" class="desk-tile {{ $categoryId === (string) $c['id'] ? 'is-on' : '' }} {{ $categoryId && $categoryId !== (string) $c['id'] ? 'is-dim' : '' }}" wire:click="pick('category', {{ $c['id'] }})" wire:key="cat-{{ $c['id'] }}">
                                <i class="{{ $c['icon'] ?: 'ri-price-tag-3-line' }}" aria-hidden="true"></i><strong>{{ $c['name'] }}</strong>@if ($c['hint'])<small>{{ $c['hint'] }}</small>@endif
                            </button>
                        @endforeach
                    </div>
                    <x-desk.error field="categoryId" />
                    @if (!empty($category['children']))
                        <div class="desk-subpick" wire:key="subs-{{ $categoryId }}" data-tour="abrir.subcategoria">
                            <span class="desk-subpick-label">{{ $category['name'] }} ›</span>
                            <div class="desk-chips-pick">
                                @foreach ($category['children'] as $s)
                                    <button type="button" class="desk-pick {{ $subcategoryId === (string) $s['id'] ? 'is-on' : '' }}" wire:click="pick('sub', {{ $s['id'] }})" wire:key="sub-{{ $s['id'] }}" @if ($s['hint']) title="{{ $s['hint'] }}" @endif>{{ $s['name'] }}</button>
                                @endforeach
                            </div>
                            <x-desk.error field="subcategoryId" />
                        </div>
                    @endif
                    @if (!empty($sub['children']))
                        <div class="desk-subpick" wire:key="topics-{{ $subcategoryId }}">
                            <span class="desk-subpick-label">{{ $sub['name'] }} › <small>(opcional)</small></span>
                            <div class="desk-chips-pick">
                                @foreach ($sub['children'] as $t)
                                    <button type="button" class="desk-pick is-soft {{ $topicId === (string) $t['id'] ? 'is-on' : '' }}" wire:click="pick('topic', {{ $t['id'] }})" wire:key="top-{{ $t['id'] }}" @if ($t['hint']) title="{{ $t['hint'] }}" @endif>{{ $t['name'] }}</button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    @if ($leaf?->hint && $leaf->level > 1)<p class="desk-step-hint"><i class="ri-information-line" aria-hidden="true"></i> {{ $leaf->hint }}</p>@endif
                </section>

                {{-- 2. Onde afeta. --}}
                <section class="desk-step" data-tour="abrir.unidade">
                    <header class="desk-step-head"><span class="desk-step-n">2</span><div><h2 class="desk-step-title">Qual unidade é afetada?</h2><p class="desk-step-sub">Pode ser diferente da sua.</p></div></header>
                    <div class="desk-chips-pick" role="radiogroup" aria-label="Unidade afetada">
                        @foreach ($units as $code => $name)
                            <label class="desk-pick {{ $region === $code ? 'is-on' : '' }}" wire:key="unit-{{ $code }}"><input type="radio" class="visually-hidden" name="unit" value="{{ $code }}" wire:model.live="region"><i class="ri-map-pin-2-line" aria-hidden="true"></i> {{ $name }}</label>
                        @endforeach
                    </div>
                    <x-desk.error field="region" />
                </section>

                {{-- 3. O pedido, com as perguntas próprias da categoria. --}}
                <section class="desk-step desk-drop" data-desk-drop data-tour="abrir.descricao">
                    <header class="desk-step-head"><span class="desk-step-n">3</span><div><h2 class="desk-step-title">Conte o que precisa</h2><p class="desk-step-sub">Enquanto você escreve, mostramos artigos e chamados parecidos ao lado.</p></div></header>
                    <div class="mb-3"><label class="form-label fw-bold" for="t-title">Resumo</label>
                        <input id="t-title" class="form-control" maxlength="160" placeholder="Ex.: Exportar Excel da Lista para Pagamento dá erro" wire:model.live.debounce.600ms="title"><x-desk.error field="title" /></div>
                    <div class="mb-3"><label class="form-label fw-bold" for="t-desc">Detalhes</label>
                        <textarea id="t-desc" rows="5" class="form-control" placeholder="O que você estava fazendo, o que esperava e o que aconteceu. Para um pedido novo, diga o objetivo." wire:model.live.debounce.1000ms="description"></textarea><x-desk.error field="description" /></div>
                    @foreach ($fields as $i => $field)
                        <div class="mb-3 desk-extra" wire:key="f-{{ $leaf->id }}-{{ $i }}"><label class="form-label fw-bold" for="t-f{{ $i }}">{{ $field['label'] }} @unless ($field['required'])<small class="text-muted fw-normal">(opcional)</small>@endunless</label>
                            @if ($field['type'] === 'textarea')
                                <textarea id="t-f{{ $i }}" rows="4" class="form-control" wire:model="details.{{ $i }}"></textarea>
                            @else
                                <input id="t-f{{ $i }}" type="{{ $field['type'] === 'date' ? 'date' : 'text' }}" class="form-control" wire:model="details.{{ $i }}">
                            @endif
                            @if ($field['hint'])<div class="form-text">{{ $field['hint'] }}</div>@endif
                            <x-desk.error :field="'details.' . $i" /></div>
                    @endforeach
                    <div class="mb-1" data-tour="abrir.anexos"><span class="form-label fw-bold d-block">Anexos @if ($needsFile)<x-ops.badge sm tone="amber" label="obrigatório nesta categoria" />@else<small class="text-muted fw-normal">(opcional)</small>@endif</span>
                        <x-desk.upload :files="$files" /><x-desk.error field="files" /></div>
                    @if ($system)
                        <details class="mt-3" @if ($errorRef || $screen) open @endif><summary class="fw-bold">Tenho um código de erro ou sei o nome da tela</summary>
                            <div class="row g-3 mt-0">
                                <div class="col-md-6"><label class="form-label" for="t-ref">Código do erro</label><input id="t-ref" class="form-control" placeholder="DES-307-261210143205-K3XQ" wire:model.blur="errorRef">
                                    @if ($ref)<div class="form-text">Erro no SICODE {{ $ref->region }} em {{ $ref->at->format('d/m/Y H:i') }}. @if ($ref->isRule())<strong>Este código é de uma regra do sistema</strong>: a mensagem na tela explica o motivo do bloqueio.@endif</div>@endif</div>
                                <div class="col-md-6"><label class="form-label" for="t-screen">Tela</label><input id="t-screen" class="form-control" maxlength="190" placeholder="Nome ou endereço" wire:model="screen"></div>
                            </div></details>
                    @endif
                </section>

                {{-- 4. Impacto. --}}
                <section class="desk-step" data-tour="abrir.impacto">
                    <header class="desk-step-head"><span class="desk-step-n">4</span><div><h2 class="desk-step-title">Quanto atrapalha?</h2><p class="desk-step-sub">Vira a prioridade sugerida. O gestor confirma.</p></div></header>
                    <div class="desk-choices">
                        @foreach (\App\Enums\Impact::cases() as $option)
                            <div><input type="radio" class="btn-check" name="impact" id="i-{{ $option->value }}" value="{{ $option->value }}" wire:model="impact">
                                <label class="desk-choice" for="i-{{ $option->value }}"><i class="{{ $option->icon() }}" aria-hidden="true"></i><strong>{{ $option->label() }}</strong><small>{{ $option->hint() }}</small></label></div>
                        @endforeach
                    </div><x-desk.error field="impact" />
                </section>

                <div class="desk-submit" data-tour="abrir.enviar">
                    @if ($leaf)<span class="desk-submit-path"><i class="{{ $leaf->iconOrInherited() }}" aria-hidden="true"></i> {{ $leaf->path() }}</span>@endif
                    <button class="btn btn-primary btn-lg" wire:loading.attr="disabled" wire:target="save,newFiles"><span wire:loading.remove wire:target="save"><i class="ri-send-plane-line" aria-hidden="true"></i> Abrir chamado</span><span wire:loading wire:target="save"><span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Enviando…</span></button>
                </div>
            </form>
        </div>
        <aside class="col-12 col-xl-4 desk-aside" aria-live="polite">
            @if ($articles->isNotEmpty())
                <div class="desk-card desk-pop" wire:key="art-{{ md5($articles->pluck('id')->implode(',')) }}"><h2 class="desk-card-title"><i class="ri-lightbulb-flash-line" aria-hidden="true"></i> Talvez isto já resolva</h2>
                    @foreach ($articles as $a)<a class="d-block mb-2 fw-bold" href="{{ route('knowledge.show', $a) }}" target="_blank" rel="noopener">{{ $a->title }}</a>@endforeach</div>
            @endif
            @if ($similar->isNotEmpty())
                <div class="desk-card desk-pop" wire:key="sim-{{ md5($similar->pluck('id')->implode(',')) }}"><h2 class="desk-card-title"><i class="ri-file-copy-2-line" aria-hidden="true"></i> Chamados parecidos em aberto</h2>
                    @foreach ($similar as $s)<div class="mb-2"><a class="desk-title" href="{{ route('tickets.show', $s) }}" target="_blank" rel="noopener">{{ $s->title }}</a><span class="desk-meta">{{ $s->code }} · {{ $s->status->label() }}</span></div>@endforeach</div>
            @endif
            <div class="desk-card"><h2 class="desk-card-title">O que acontece depois</h2>
                <ol class="desk-next"><li><strong>Triagem.</strong> O gestor confere a categoria e define a prioridade.</li><li><strong>Atendimento.</strong> Alguém da equipe assume e pode fazer perguntas por aqui.</li><li><strong>Validação.</strong> Você recebe a solução e confirma se resolveu.</li></ol></div>
        </aside>
    </div>
</div>
