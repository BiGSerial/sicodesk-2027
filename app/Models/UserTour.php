<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Tutorial de novidade já visto pelo usuário: a última versão, se terminou ou pulou e até que passo foi (docs/TOURS.md). */
class UserTour extends Model
{
    public const DONE = 'done';

    public const SKIPPED = 'skipped';

    protected $fillable = ['user_id', 'tour_key', 'version', 'status', 'last_step', 'seen_at'];

    protected $casts = ['version' => 'integer', 'last_step' => 'integer', 'seen_at' => 'datetime'];
}
