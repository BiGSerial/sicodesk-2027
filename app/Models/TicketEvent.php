<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Histórico do chamado: só inserção. */
class TicketEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['ticket_id', 'user_id', 'type', 'text', 'reason', 'data', 'internal', 'created_at'];

    protected $casts = ['data' => 'array', 'internal' => 'boolean'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('O histórico do chamado não pode ser alterado.'));
        static::deleting(fn () => throw new \LogicException('O histórico do chamado não pode ser apagado.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function icon(): string
    {
        return match ($this->type) {
            'opened'               => 'ri-add-circle-line',
            'triaged'              => 'ri-filter-3-line',
            'assigned'             => 'ri-user-add-line',
            'priority'             => 'ri-flag-line',
            'difficulty'           => 'ri-scales-3-line',
            'comment'              => 'ri-chat-3-line',
            'resolved'             => 'ri-check-line',
            'closed'               => 'ri-check-double-line',
            'reopened'             => 'ri-restart-line',
            'rejected', 'canceled' => 'ri-close-line',
            'waiting', 'hold'      => 'ri-pause-line',
            default                => 'ri-arrow-right-line',
        };
    }

    public function tone(): string
    {
        return match ($this->type) {
            'resolved', 'closed'          => 'green',
            'rejected', 'reopened'        => 'red',
            'waiting', 'hold', 'priority' => 'amber',
            'assigned', 'started'         => 'blue',
            'opened', 'triaged'           => 'teal',
            default                       => 'muted',
        };
    }
}
