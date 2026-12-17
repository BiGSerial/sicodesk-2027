@props([
    'value',
    'label' => 'número',
])

{{-- Ícone único de cópia (Nota/OV, ordem, pedido): só o ícone copia; o número e os selos ao lado ficam livres para abrir detalhes.
     Comportamento em resources/js/ops/copy.js; estilo `.ops-copy` em resources/sass/ops/_ops.scss. --}}
@if (filled($value))
    <button type="button" {{ $attributes->class('ops-copy') }} data-ops-copy="{{ $value }}" title="Copiar {{ $label }}" aria-label="Copiar {{ $label }} {{ $value }}">
        <i class="ri-file-copy-line" aria-hidden="true"></i>
    </button>
@endif
