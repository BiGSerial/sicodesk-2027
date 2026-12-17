<?php

namespace App\Models;

use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Model;

class TicketPeriod extends Model
{
    public $timestamps = false;

    protected $fillable = ['status', 'running', 'started_at', 'ended_at', 'minutes'];

    protected $casts = ['status' => TicketStatus::class, 'running' => 'boolean', 'started_at' => 'datetime', 'ended_at' => 'datetime'];
}
