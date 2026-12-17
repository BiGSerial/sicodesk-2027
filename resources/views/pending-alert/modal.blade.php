@php
    $late  = $items->filter->isLate()->count();
    $soon  = $items->count() - $late;
    $title = collect([$late ? $late . ($late === 1 ? ' vencida' : ' vencidas') : null, $soon ? $soon . ($soon === 1 ? ' pede atenção' : ' pedem atenção') : null])->filter()->implode(' e ');
    $icons = ['solve' => 'ri-tools-line', 'triage' => 'ri-inbox-line', 'answer' => 'ri-question-answer-line'];
@endphp
{{-- Janela do aviso diário de pendências. Só HTML (resources/js/ops/pending-alert.js abre e fecha); não fecha por fora nem com Esc. Sem `fade`: o tutorial mede
     a janela assim que ela abre. --}}
<div class="modal ops-modal pending-alert" tabindex="-1" aria-labelledby="pendingAlertTitle" aria-hidden="true" data-tour-modal="pendencias">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content closure-dash ops-list">
            <div class="modal-header">
                <div>
                    <span class="modal-eyebrow">Suas pendências de hoje</span>
                    <h5 class="modal-title" id="pendingAlertTitle">{{ $title }}</h5>
                </div>
            </div>
            <div class="modal-body">
                <p class="ops-modal-note">Estes chamados precisam de você. Abra um para resolver agora ou confirme que está ciente.</p>
                <ul class="pending-alert-list" data-tour="pendencias.lista">
                    @foreach ($items as $item)
                        <li class="pending-alert-item {{ $item->isLate() ? 'tone-red' : 'tone-amber' }}">
                            <i class="{{ $icons[$item->kind] }} pending-alert-icon" aria-hidden="true"></i>
                            <div class="pending-alert-text">
                                <strong>{{ $item->note }} · {{ $item->subject }}</strong>
                                <span class="ops-sub">{{ $item->todo }}</span>
                            </div>
                            <x-ops.badge :tone="$item->isLate() ? 'red' : 'amber'" :label="$item->when()" />
                            <a class="btn btn-primary btn-sm btn-dash" href="{{ $item->url }}" data-pending-open aria-label="Abrir {{ $item->note }}">Abrir</a>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="modal-footer" data-tour="pendencias.confirmar">
                <span class="ops-sub me-auto">O aviso volta amanhã enquanto houver pendência.</span>
                <button type="button" class="btn btn-primary" data-pending-confirm><i class="ri-check-line" aria-hidden="true"></i> Confirmar, estou ciente</button>
            </div>
        </div>
    </div>
</div>
