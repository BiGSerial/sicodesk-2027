<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $code, public readonly string $title, public readonly string $message)
    {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return config('desk.mail') ? ['database', 'mail'] : ['database'];
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return ['code' => $this->code, 'title' => $this->title, 'message' => $this->message];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject("[{$this->code}] {$this->title}")
            ->greeting("Olá, {$notifiable->firstName()}!")
            ->line($this->title)
            ->line($this->message)
            ->action('Abrir chamado', route('tickets.show', $this->code))
            ->salutation('SICODESK');
    }
}
