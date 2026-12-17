@props(['ticket'])
{{-- A jornada do chamado em cinco etapas, para o solicitante saber onde está sem ler o histórico. Pausa e encerramento sem solução aparecem na etapa em que pararam. --}}
@php
    use App\Enums\TicketStatus as S;
    $steps = ['Aberto', 'Triagem', 'Em atendimento', 'Validação', 'Concluído'];
    $at = match ($ticket->status) {
        S::New => 1, S::Queued => 2, S::InProgress => 2, S::Waiting, S::OnHold => $ticket->triaged_at ? 2 : 1,
        S::Validation => 3, S::Done => 4, S::Rejected, S::Canceled => $ticket->triaged_at ? 2 : 1,
    };
    $stopped = in_array($ticket->status, [S::Rejected, S::Canceled], true);
    $paused  = in_array($ticket->status, [S::Waiting, S::OnHold], true);
    if ($ticket->status === S::Queued) { $at = 2; }
@endphp
<ol class="desk-journey {{ $stopped ? 'is-stopped' : '' }}" aria-label="Etapas do chamado" data-tour="chamado.jornada">
    @foreach ($steps as $i => $label)
        @php $state = $i < $at || ($i === $at && $ticket->status === S::Done) ? 'is-done' : ($i === $at ? 'is-now' : ''); @endphp
        <li class="desk-journey-step {{ $state }} {{ $i === $at ? ($stopped ? 'is-stopped' : ($paused ? 'is-paused' : '')) : '' }}" @if ($i === $at) aria-current="step" @endif>
            <span class="desk-journey-dot">@if ($state === 'is-done')<i class="ri-check-line" aria-hidden="true"></i>@else{{ $i + 1 }}@endif</span>
            <span class="desk-journey-label">{{ $label }}@if ($i === $at && ($paused || $stopped))<small>{{ $ticket->status->label() }}</small>@elseif ($i === $at && $ticket->status === S::Queued)<small>Na fila</small>@endif</span>
        </li>
    @endforeach
</ol>
