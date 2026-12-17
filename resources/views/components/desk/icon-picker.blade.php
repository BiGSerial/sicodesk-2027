@props(['model', 'id' => null, 'label' => 'Ícone'])
{{-- Seletor de ícones: busca em português ("impressora", "rede", "dinheiro") nos ícones Remix; a pessoa só clica. JS em resources/js/desk/icon-picker.js. --}}
<div class="desk-iconpick" x-data="deskIconPicker($wire.$entangle('{{ $model }}'))" @keydown.escape.stop="open = false" @click.outside="open = false">
    <span class="form-label d-block" @if ($id) id="{{ $id }}-label" @endif>{{ $label }}</span>
    <div class="desk-iconpick-field">
        <button type="button" class="desk-iconpick-current" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" @if ($id) id="{{ $id }}" aria-labelledby="{{ $id }}-label" @endif>
            <i :class="value || 'ri-image-line'" aria-hidden="true"></i>
            <span x-text="value ? 'Trocar ícone' : 'Escolher ícone'"></span>
            <i class="ri-arrow-down-s-line ms-auto" aria-hidden="true"></i>
        </button>
        <button type="button" class="btn btn-link btn-sm" x-show="value" x-cloak @click="clear()">Sem ícone</button>
    </div>
    <div class="desk-iconpick-pop" x-show="open" x-cloak x-transition.opacity.duration.150ms>
        <div class="desk-iconpick-search"><i class="ri-search-line" aria-hidden="true"></i><input type="search" x-ref="search" x-model.debounce.150ms="term" placeholder="Buscar: impressora, rede, dinheiro, acesso…" aria-label="Buscar ícone"></div>
        <p class="desk-iconpick-note" x-text="term ? results.length + (results.length === 120 ? '+' : '') + ' encontrados' : 'Sugeridos. Escreva para buscar entre 1.500 ícones.'"></p>
        <div class="desk-iconpick-grid" role="listbox" aria-label="Ícones">
            <template x-for="name in results" :key="name">
                <button type="button" role="option" :aria-selected="value === name" :class="{ 'is-on': value === name }" :title="name.replace(/^ri-|-line$/g, '').replaceAll('-', ' ')" @click="pick(name)"><i :class="name" aria-hidden="true"></i></button>
            </template>
        </div>
        <p class="desk-iconpick-note text-center" x-show="term && !results.length">Nada encontrado. Tente outra palavra, em português ou inglês.</p>
    </div>
</div>
