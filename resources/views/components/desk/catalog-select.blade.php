@props(['tree', 'values', 'prefix' => 'form.', 'teams' => null])
{{-- Catálogo em três selects (categoria › subcategoria › sub-tópico), cada um só com os filhos do anterior. `teams` = mostra também a equipe que executa. --}}
@php
    $category = collect($tree)->firstWhere('id', (int) ($values['category_id'] ?? 0));
    $sub      = collect($category['children'] ?? [])->firstWhere('id', (int) ($values['subcategory_id'] ?? 0));
    $uid      = 'cs' . substr(md5($prefix), 0, 6);
@endphp
<div class="row g-2 mb-3" data-tour="catalogo.selecao">
    <div class="col-md-4"><label class="form-label" for="{{ $uid }}-c">Categoria</label>
        <select id="{{ $uid }}-c" class="form-select" wire:model.live="{{ $prefix }}category_id"><option value="">Escolha…</option>@foreach ($tree as $c)<option value="{{ $c['id'] }}">{{ $c['name'] }}</option>@endforeach</select>
        <x-desk.error :field="$prefix . 'category_id'" /></div>
    <div class="col-md-4"><label class="form-label" for="{{ $uid }}-s">Subcategoria</label>
        <select id="{{ $uid }}-s" class="form-select" wire:model.live="{{ $prefix }}subcategory_id" @disabled(empty($category['children']))><option value="">{{ empty($category['children']) ? '—' : 'Escolha…' }}</option>@foreach ($category['children'] ?? [] as $c)<option value="{{ $c['id'] }}">{{ $c['name'] }}</option>@endforeach</select>
        <x-desk.error :field="$prefix . 'subcategory_id'" /></div>
    <div class="col-md-4"><label class="form-label" for="{{ $uid }}-t">Sub-tópico <small class="text-muted text-lowercase fw-normal">(opcional)</small></label>
        <select id="{{ $uid }}-t" class="form-select" wire:model.live="{{ $prefix }}topic_id" @disabled(empty($sub['children']))><option value="">{{ empty($sub['children']) ? '—' : 'Nenhum' }}</option>@foreach ($sub['children'] ?? [] as $c)<option value="{{ $c['id'] }}">{{ $c['name'] }}</option>@endforeach</select>
        <x-desk.error :field="$prefix . 'topic_id'" /></div>
    @if ($teams !== null)
        <div class="col-md-6"><label class="form-label" for="{{ $uid }}-e">Equipe que executa</label>
            <select id="{{ $uid }}-e" class="form-select" wire:model.live="{{ $prefix }}team_id"><option value="">Sem equipe (qualquer atendente)</option>@foreach ($teams as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>
            <div class="form-text">Sugerida pela categoria. Troque se o chamado for de outra equipe.</div><x-desk.error :field="$prefix . 'team_id'" /></div>
    @endif
</div>
