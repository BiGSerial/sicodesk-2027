<?php

namespace App\Models;

use App\Models\Concerns\IsCatalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsToMany, HasMany};

/** Equipe que executa os chamados: desenvolvimento, infraestrutura, dados, suporte… */
class Team extends Model
{
    use IsCatalog;

    /** Tons aceitos (os mesmos dos selos `<x-ops.badge>`). */
    public const TONES = ['teal' => 'Verde-azulado', 'blue' => 'Azul', 'green' => 'Verde', 'amber' => 'Âmbar', 'red' => 'Vermelho', 'muted' => 'Cinza'];

    protected $fillable = ['icon', 'tone'];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
