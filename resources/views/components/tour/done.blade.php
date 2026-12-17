@props(['title', 'text'])
{{-- Cena final da simulação: o que aconteceria de verdade. --}}
<div class="mp-panel-body" {{ $attributes }}>
    <x-closure.empty-state icon="ri-checkbox-circle-line" :title="$title" :text="$text" />
</div>
