{{-- Simulação de um tutorial (docs/TOURS.md): casca única por cima da página, com as cenas no slot. Só HTML: nunca `wire:*`, rota ou dado real. --}}
<div class="tour-demo closure-dash my-panel ops-list" data-tour-stage role="region" aria-label="Simulação do tutorial">
    <div class="tour-demo-flag"><i class="ri-flask-line" aria-hidden="true"></i> <strong>Simulação</strong> <span>Chamado, pessoas e datas fictícios. Nada é gravado.</span></div>
    {{ $slot }}
</div>
