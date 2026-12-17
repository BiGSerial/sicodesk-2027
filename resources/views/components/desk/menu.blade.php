@props(['ticket', 'actions', 'primary' => true])
{{-- Botão da ação principal e menu com as demais. `actions` vem de TicketActions::for(). --}}
@php
    $main = $primary ? collect($actions)->keys()->first(fn ($key) => \App\Support\TicketActions::isPrimary($key)) : null;
    // Na linha da lista o botão usa uma palavra; o nome inteiro fica na dica e no leitor de tela.
    $short = ['resolve' => 'Entregar', 'accept' => 'Confirmar', 'release' => 'Retomar', 'resume' => 'Retomar'];
    $rest = collect($actions)->except($main ? [$main] : []);
@endphp
<div class="d-inline-flex align-items-center gap-1">
    @if ($main)
        <button type="button" class="btn btn-primary btn-sm ops-action" title="{{ $actions[$main]['label'] }}" aria-label="{{ $actions[$main]['label'] }}" wire:click="act('{{ $main }}', {{ $ticket->id }})" wire:loading.attr="disabled"><i class="{{ $actions[$main]['icon'] }}" aria-hidden="true"></i> {{ $short[$main] ?? $actions[$main]['label'] }}</button>
    @endif
    @if ($rest->isNotEmpty())
        <div class="dropdown">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-label="Mais ações de {{ $ticket->code }}"><i class="ri-more-2-fill" aria-hidden="true"></i></button>
            <div class="dropdown-menu dropdown-menu-end">
                @foreach ($rest as $key => $action)
                    <button type="button" class="dropdown-item {{ in_array($key, ['reject', 'cancel'], true) ? 'text-danger' : '' }}" wire:click="act('{{ $key }}', {{ $ticket->id }})"><i class="{{ $action['icon'] }} me-1" aria-hidden="true"></i> {{ $action['label'] }}</button>
                @endforeach
            </div>
        </div>
    @endif
</div>
