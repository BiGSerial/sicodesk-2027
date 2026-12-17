<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketResolution extends Model
{
    protected $fillable = ['ticket_id', 'user_id', 'root_cause_id', 'cause', 'solution', 'prevention', 'article_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rootCause(): BelongsTo
    {
        return $this->belongsTo(RootCause::class);
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
