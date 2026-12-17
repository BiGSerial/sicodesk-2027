<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Cadastro simples: nome, dica, ordem e ativo. Item usado em chamado se desativa, não se apaga. */
trait IsCatalog
{
    public function initializeIsCatalog(): void
    {
        $this->mergeFillable(['name', 'hint', 'active', 'position']);
        $this->mergeCasts(['active' => 'boolean']);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('active', true)->orderBy('position')->orderBy('name');
    }

    /** @return Collection<int, string> */
    public static function options(): Collection
    {
        return static::active()->pluck('name', 'id');
    }
}
