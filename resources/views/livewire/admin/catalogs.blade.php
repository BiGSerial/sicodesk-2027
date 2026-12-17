@php
    $natures = collect(\App\Enums\Nature::cases())->mapWithKeys(fn ($n) => [$n->value => $n->label()]);
    $tri     = ['' => 'Herdar de cima', '1' => 'Sim', '0' => 'Não'];
    $level   = $current === 'categories' ? ($parent ? $parent->level + 1 : ($editingItem?->level ?? 1)) : null;
@endphp
<div class="closure-dash my-panel ops-list">
    <x-ops.hero eyebrow="Administração" title="Catálogos" :subtitle="$hint">
        <button type="button" class="btn btn-light btn-sm btn-dash" wire:click="edit" data-tour="catalogo.novo"><i class="ri-add-line" aria-hidden="true"></i> {{ $current === 'categories' ? 'Nova categoria' : 'Novo item' }}</button>
    </x-ops.hero>
    <section class="ops-toolbar"><div class="ops-toolbar-row" data-tour="catalogo.abas"><x-ops.segmented name="cat" :options="$tabs" label="Catálogo" wire:model.live="tab" /></div></section>

    @if ($current === 'categories')
        <section class="mp-panel" data-tour="catalogo.arvore"><div class="mp-panel-body">
            @forelse ($tree[0] ?? [] as $root)
                <details class="desk-tree" wire:key="root-{{ $root->id }}" open>
                    <summary class="desk-tree-row is-root {{ $root->active ? '' : 'is-off' }}">
                        <i class="{{ $root->icon ?: 'ri-price-tag-3-line' }} desk-tree-ico" aria-hidden="true"></i>
                        <span class="desk-tree-name">{{ $root->name }}@if ($root->hint)<small>{{ $root->hint }}</small>@endif</span>
                        @include('livewire.admin.partials.category-tags', ['c' => $root])
                        <span class="desk-tree-acts"><button type="button" class="btn btn-sm btn-outline-primary" wire:click="edit(0, {{ $root->id }})"><i class="ri-add-line" aria-hidden="true"></i> Subcategoria</button><button type="button" class="btn btn-sm btn-outline-secondary" wire:click="edit({{ $root->id }})" aria-label="Editar {{ $root->name }}"><i class="ri-edit-line" aria-hidden="true"></i></button></span>
                    </summary>
                    <ul class="desk-tree-list">
                        @foreach ($tree[$root->id] ?? [] as $sub)
                            <li wire:key="sub-{{ $sub->id }}">
                                <div class="desk-tree-row {{ $sub->active ? '' : 'is-off' }}">
                                    <span class="desk-tree-name">{{ $sub->name }}@if ($sub->hint)<small>{{ $sub->hint }}</small>@endif</span>
                                    @include('livewire.admin.partials.category-tags', ['c' => $sub])
                                    <span class="desk-tree-acts"><button type="button" class="btn btn-sm btn-outline-primary" wire:click="edit(0, {{ $sub->id }})"><i class="ri-add-line" aria-hidden="true"></i> Sub-tópico</button><button type="button" class="btn btn-sm btn-outline-secondary" wire:click="edit({{ $sub->id }})" aria-label="Editar {{ $sub->name }}"><i class="ri-edit-line" aria-hidden="true"></i></button></span>
                                </div>
                                @if (!empty($tree[$sub->id]))
                                    <ul class="desk-tree-list is-leaf">
                                        @foreach ($tree[$sub->id] as $topic)
                                            <li class="desk-tree-row {{ $topic->active ? '' : 'is-off' }}" wire:key="top-{{ $topic->id }}"><span class="desk-tree-name">{{ $topic->name }}@if ($topic->hint)<small>{{ $topic->hint }}</small>@endif</span>
                                                @include('livewire.admin.partials.category-tags', ['c' => $topic])
                                                <span class="desk-tree-acts"><button type="button" class="btn btn-sm btn-outline-secondary" wire:click="edit({{ $topic->id }})" aria-label="Editar {{ $topic->name }}"><i class="ri-edit-line" aria-hidden="true"></i></button></span></li>
                                        @endforeach
                                    </ul>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </details>
            @empty
                <x-closure.empty-state icon="ri-price-tag-3-line" title="Nenhuma categoria ainda" text="Crie a primeira em Nova categoria." />
            @endforelse
        </div></section>
    @else
        <section class="mp-panel"><div class="ops-table-wrap"><table class="ops-table"><colgroup><col style="width:80px">@if ($current === 'units')<col style="width:100px">@endif<col style="width:240px"><col style="width:380px">@if (in_array($current, ['difficulties', 'teams'], true))<col style="width:110px">@endif<col style="width:110px"><col style="width:110px"></colgroup>
            <thead><tr><th>Ordem</th>@if ($current === 'units')<th>Código</th>@endif<th class="is-left">Nome</th><th class="is-left">Explicação</th>@if ($current === 'difficulties')<th>Pontos</th>@elseif ($current === 'teams')<th>Pessoas</th>@endif<th>Situação</th><th>Ações</th></tr></thead><tbody>
            @foreach ($items as $item)<tr wire:key="{{ $current }}-{{ $item->id }}"><td>{{ $item->position }}</td>@if ($current === 'units')<td><x-ops.badge sm mono tone="blue" :label="$item->code" /></td>@endif
                <td class="is-left"><strong>@if ($current === 'teams')<i class="{{ $item->icon }}" aria-hidden="true"></i> @endif{{ $item->name }}</strong>@if ($current === 'teams') <x-ops.badge sm :tone="$item->tone" label="cor" />@endif</td><td class="is-left">{{ $item->hint ?? '—' }}</td>
                @if ($current === 'difficulties')<td>{{ $item->points }}</td>@elseif ($current === 'teams')<td>{{ $item->users_count }}</td>@endif
                <td><x-ops.badge :tone="$item->active ? 'green' : 'muted'" :label="$item->active ? 'Ativo' : 'Inativo'" /></td><td><button class="btn btn-outline-secondary btn-sm" wire:click="edit({{ $item->id }})"><i class="ri-edit-line" aria-hidden="true"></i> Editar</button></td></tr>@endforeach
        </tbody></table></div></section>
    @endif

    @if ($editing !== null)
        <form wire:submit="save"><x-ops.modal :title="$editing ? 'Editar' : ($current === 'categories' ? 'Nova ' . mb_strtolower(\App\Models\Category::LEVELS[$level]) : 'Novo item')" :eyebrow="$current === 'categories' ? ($parent ? $parent->path() : \App\Models\Category::LEVELS[$level]) : ($tabs[$current] ?? '')" close="close" :size="$current === 'categories' ? 'modal-lg modal-dialog-scrollable' : ''" tour="catalogo-item">
            <div class="row g-3 mb-3">
                @if ($current === 'units')<div class="col-4"><label class="form-label" for="c-code">Código</label><input id="c-code" class="form-control text-uppercase" maxlength="10" wire:model="form.code" @disabled($editing) placeholder="SP"><x-desk.error field="form.code" /></div>@endif
                <div class="col"><label class="form-label" for="c-name">Nome</label><input id="c-name" class="form-control" maxlength="80" wire:model="form.name"><x-desk.error field="form.name" /></div>
            </div>
            <div class="mb-3"><label class="form-label" for="c-hint">Explicação</label><input id="c-hint" class="form-control" maxlength="255" wire:model="form.hint" placeholder="Aparece para quem escolhe"></div>

            @if ($current === 'teams')
                <div class="row g-3 mb-3"><div class="col"><x-desk.icon-picker model="form.icon" id="c-ico" /><x-desk.error field="form.icon" /></div>
                    <div class="col"><label class="form-label" for="c-tone">Cor</label><select id="c-tone" class="form-select" wire:model="form.tone">@foreach (\App\Models\Team::TONES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div></div>
                <fieldset class="mb-3"><legend class="form-label">Quem atende nesta equipe</legend><div class="desk-checks">
                    @forelse ($agents as $id => $name)<div class="form-check"><input class="form-check-input" type="checkbox" id="c-m-{{ $id }}" wire:model="form.members.{{ $id }}"><label class="form-check-label" for="c-m-{{ $id }}">{{ $name }}</label></div>@empty<p class="small text-muted mb-0">Nenhum atendente ativo. Dê o perfil Atendente em Usuários.</p>@endforelse
                </div></fieldset>
            @endif

            @if ($current === 'categories')
                <div class="row g-3 mb-3" data-tour="catalogo.regras">
                    @if ($level === 1)<div class="col-md-4" data-tour="catalogo.icone"><x-desk.icon-picker model="form.icon" id="c-ico" /><x-desk.error field="form.icon" /></div>@endif
                    <div class="col-md-4"><label class="form-label" for="c-team">Equipe que executa</label><select id="c-team" class="form-select" wire:model="form.team_id"><option value="">{{ $level === 1 ? 'Nenhuma (qualquer atendente)' : 'Herdar de cima' }}</option>@foreach ($teams as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></div>
                    <div class="col-md-4"><label class="form-label" for="c-nat">Natureza sugerida</label><select id="c-nat" class="form-select" wire:model="form.nature"><option value="">{{ $level === 1 ? 'Nenhuma' : 'Herdar de cima' }}</option>@foreach ($natures as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                    <div class="col-md-6"><label class="form-label" for="c-files">Exige anexo</label><select id="c-files" class="form-select" wire:model="form.requires_files">@foreach ($tri as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                    <div class="col-md-6"><label class="form-label" for="c-sys">Pede tela e código de erro</label><select id="c-sys" class="form-select" wire:model="form.asks_system">@foreach ($tri as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                </div>
                <fieldset class="mb-3 desk-fields-editor" data-tour="catalogo.perguntas"><legend class="form-label">Perguntas ao solicitante</legend>
                    <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" id="c-own" wire:model.live="form.own_fields"><label class="form-check-label" for="c-own">Este item tem perguntas próprias @if ($level > 1)<small class="text-muted">(desligado = usa as de cima)</small>@endif</label></div>
                    @if ($form['own_fields'] ?? false)
                        @foreach ($form['fields'] ?? [] as $i => $field)
                            <div class="desk-field-row" wire:key="fld-{{ $i }}">
                                <input class="form-control" placeholder="Ex.: Escopo do pedido" wire:model="form.fields.{{ $i }}.label" aria-label="Pergunta {{ $i + 1 }}">
                                <select class="form-select" wire:model="form.fields.{{ $i }}.type" aria-label="Tipo da resposta"><option value="textarea">Texto longo</option><option value="text">Texto curto</option><option value="date">Data</option></select>
                                <div class="form-check"><input class="form-check-input" type="checkbox" id="c-req-{{ $i }}" wire:model="form.fields.{{ $i }}.required"><label class="form-check-label" for="c-req-{{ $i }}">Obrigatória</label></div>
                                <button type="button" class="btn btn-sm btn-outline-danger" wire:click="removeField({{ $i }})" aria-label="Remover pergunta"><i class="ri-delete-bin-line" aria-hidden="true"></i></button>
                                <input class="form-control form-control-sm desk-field-hint" placeholder="Dica (opcional)" wire:model="form.fields.{{ $i }}.hint" aria-label="Dica da pergunta {{ $i + 1 }}">
                                <x-desk.error :field="'form.fields.' . $i . '.label'" />
                            </div>
                        @endforeach
                        <button type="button" class="btn btn-sm btn-outline-primary" wire:click="addField"><i class="ri-add-line" aria-hidden="true"></i> Pergunta</button>
                    @endif
                </fieldset>
            @endif

            <div class="row g-3 mb-3">@if ($current === 'difficulties')<div class="col"><label class="form-label" for="c-pts">Pontos</label><input id="c-pts" type="number" min="1" max="100" class="form-control" wire:model="form.points"><x-desk.error field="form.points" /></div>@endif<div class="col"><label class="form-label" for="c-pos">Ordem</label><input id="c-pos" type="number" min="0" class="form-control" wire:model="form.position"><x-desk.error field="form.position" /></div></div>
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="c-act" wire:model="form.active"><label class="form-check-label" for="c-act">Ativo (inativo some das escolhas, mas continua no histórico)</label></div>
            <x-slot:footer><button type="button" class="btn btn-outline-secondary" wire:click="close">Fechar</button><button class="btn btn-primary"><i class="ri-save-line" aria-hidden="true"></i> Salvar</button></x-slot:footer></x-ops.modal></form>
    @endif
</div>
