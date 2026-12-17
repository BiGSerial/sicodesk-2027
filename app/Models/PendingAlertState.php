<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Situação do aviso diário de pendências de uma pessoa (uma linha por usuário). */
class PendingAlertState extends Model
{
    protected $fillable = ['user_id', 'confirmed_on', 'snoozed_until'];

    protected $casts = ['confirmed_on' => 'date', 'snoozed_until' => 'datetime'];
}
