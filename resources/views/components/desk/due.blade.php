@props(['ticket'])
{{-- Prazo que vale agora: data, quanto falta e a cor. Relógio parado diz por quê. --}}
@php
    $due  = $ticket->dueAt();
    $tone = $ticket->isLate() ? 'red' : ($due && $due->isBefore(now()->addDay()) ? 'amber' : 'green');
@endphp
@if (!$ticket->status->isOpen())
    <span class="ops-empty" aria-label="Encerrado">—</span>
@elseif ($due)
    <span class="ops-date tone-{{ $tone }} is-alert" title="{{ $ticket->triaged_at ? 'Prazo de solução' : 'Prazo de triagem' }}: {{ $due->format('d/m/Y H:i') }}">
        <span class="ops-date-day">{{ $due->format('d/m/Y') }}</span>
        <span class="ops-date-time">{{ $ticket->isLate() ? 'venceu ' . $due->diffForHumans() : ($due->isToday() ? 'hoje às ' . $due->format('H:i') : \App\Support\Ops\DateLabel::left(\App\Support\Ops\DateLabel::daysUntil($due))) }}</span>
    </span>
@elseif ($ticket->sla_breached)
    <x-ops.badge tone="red" icon="ri-alarm-warning-line" label="Prazo vencido" />
@else
    <x-ops.badge tone="muted" icon="ri-pause-line" label="Relógio parado" hint="O prazo não corre nesta situação" />
@endif
