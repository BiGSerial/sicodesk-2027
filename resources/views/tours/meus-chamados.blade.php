<x-tour.demo>
    <x-tour.scene title="Meus chamados" sub="1 chamado de exemplo" intro='Esta é a sua lista, com um chamado de exemplo. Cada linha mostra a situação e o prazo.'>
        <div class="ops-table-wrap">
            <table class="ops-table">
                <thead><tr><th>Chamado</th><th class="is-left">Assunto</th><th>Situação</th><th>Prazo</th></tr></thead>
                <tbody>
                    <tr>
                        <td><span class="desk-code" data-tour="lista.chamado" data-tour-next>SD-00-00000</span><div class="desk-meta">SP</div></td>
                        <td class="is-left"><span class="desk-title">Relatório de exemplo não abre</span><span class="desk-meta">SICODE › Bug › Lentidão · Ana Exemplo</span></td>
                        <td><x-ops.badge tone="green" label="Em validação" /></td>
                        <td><x-ops.badge tone="green" label="No prazo" /></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </x-tour.scene>
    <x-tour.scene title="SD-00-00000 · Relatório de exemplo não abre" sub="SICODE › Bug › Lentidão" intro='Esta é a ficha do chamado. Tudo sobre ele fica numa tela só.'>
        <div class="mp-panel-body">
            <ol class="desk-journey" data-tour="demo.jornada">
                @foreach (['Aberto', 'Triagem', 'Em atendimento', 'Validação', 'Concluído'] as $i => $step)
                    <li class="desk-journey-step {{ $i < 3 ? 'is-done' : ($i === 3 ? 'is-now' : '') }}"><span class="desk-journey-dot">@if ($i < 3)<i class="ri-check-line" aria-hidden="true"></i>@else{{ $i + 1 }}@endif</span><span class="desk-journey-label">{{ $step }}</span></li>
                @endforeach
            </ol>
            <div class="desk-card mt-3" data-tour="demo.conversa">
                <article class="desk-msg"><span class="desk-avatar" aria-hidden="true">BE</span><div class="desk-msg-box"><div class="desk-msg-head"><strong>Bruno Exemplo</strong></div><div class="desk-text">Ajustei a consulta. Pode conferir?</div></div></article>
                <label class="form-label fw-bold mt-2" for="tour-msg">Escrever</label>
                <textarea id="tour-msg" rows="2" class="form-control">Conferi, está abrindo rápido agora.</textarea>
            </div>
            <div class="d-flex gap-2 justify-content-end" data-tour="demo.validar">
                <button type="button" class="btn btn-outline-secondary" data-tour-next><i class="ri-restart-line" aria-hidden="true"></i> Ainda não resolveu</button>
                <button type="button" class="btn btn-primary" data-tour-next><i class="ri-check-double-line" aria-hidden="true"></i> Confirmar solução</button>
            </div>
        </div>
    </x-tour.scene>
</x-tour.demo>
