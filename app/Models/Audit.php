<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Trilha das mudanças administrativas. O histórico do chamado fica em `TicketEvent`. */
class Audit extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'subject', 'data'];

    protected $casts = ['data' => 'array'];

    public static function record(string $action, string $subject, array $data = []): void
    {
        static::create(['user_id' => auth()->id(), 'action' => $action, 'subject' => mb_substr($subject, 0, 255), 'data' => $data ?: null]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
