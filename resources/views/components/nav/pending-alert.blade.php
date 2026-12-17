{{-- Aviso diário de pendências (docs/AVISO_DE_PENDENCIAS.md): só o gancho; a janela vem de pending_alert.show depois que a página abre. --}}
@if (app(\App\Services\PendingAlert\PendingAlertService::class)->shouldAsk(auth()->user()))
    <div data-pending-alert data-url="{{ route('pending_alert.show') }}" data-token="{{ csrf_token() }}"></div>
@endif
