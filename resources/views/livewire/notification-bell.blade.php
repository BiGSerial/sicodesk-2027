<div class="dropdown" wire:poll.60s>
    <button type="button" class="desk-top-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Avisos: {{ $unread }} não lidos">
        <i class="ri-notification-3-line" aria-hidden="true"></i>
        @if ($unread)<span class="desk-bell-count">{{ min($unread, 99) }}</span>@endif
    </button>
    <div class="dropdown-menu dropdown-menu-end desk-bell-menu p-0" wire:ignore.self>
        <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom">
            <strong>Avisos</strong>
            @if ($unread)<button type="button" class="btn btn-link btn-sm p-0" wire:click="readAll">Marcar todos como lidos</button>@endif
        </div>
        @forelse ($items as $item)
            <button type="button" class="dropdown-item desk-bell-item {{ $item->read_at ? '' : 'is-new' }}" wire:key="n-{{ $item->id }}" wire:click="open('{{ $item->id }}')">
                <strong>{{ $item->data['title'] }}</strong> · {{ $item->data['code'] }}
                <small>{{ $item->data['message'] }}</small>
                <small>{{ $item->created_at->diffForHumans() }}</small>
            </button>
        @empty
            <p class="text-muted text-center small p-4 mb-0">Nenhum aviso por enquanto.</p>
        @endforelse
    </div>
</div>
