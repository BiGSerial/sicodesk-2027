<?php

namespace App\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;

class NotificationBell extends Component
{
    public function open(string $id): void
    {
        $notification = auth()->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $this->redirectRoute('tickets.show', $notification->data['code']);
    }

    public function readAll(): void
    {
        auth()->user()->unreadNotifications()->update(['read_at' => now()]);
    }

    public function render(): View
    {
        return view('livewire.notification-bell', [
            'items'  => auth()->user()->notifications()->limit(15)->get(),
            'unread' => auth()->user()->unreadNotifications()->count(),
        ]);
    }
}
