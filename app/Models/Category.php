<?php

namespace App\Models;

use App\Enums\Nature;
use App\Models\Concerns\IsCatalog;
use Illuminate\Database\Eloquent\{Builder, Model};
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};
use Illuminate\Support\Collection;

/**
 * Catálogo de serviços em três níveis: categoria (1) › subcategoria (2) › sub-tópico (3).
 * Equipe, natureza e "pede tela e código de erro" são herdados do nível de cima quando o item não define o seu.
 */
class Category extends Model
{
    use IsCatalog;

    public const LEVELS = [1 => 'Categoria', 2 => 'Subcategoria', 3 => 'Sub-tópico'];

    public const FIELD_TYPES = ['text', 'textarea', 'date'];

    protected $fillable = ['parent_id', 'level', 'icon', 'team_id', 'nature', 'asks_system', 'fields', 'requires_files'];

    protected function casts(): array
    {
        return ['nature' => Nature::class, 'asks_system' => 'boolean', 'requires_files' => 'boolean', 'fields' => 'array', 'level' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $category) {
            $category->level = $category->parent_id ? (int) self::whereKey($category->parent_id)->value('level') + 1 : 1;
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class);
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position')->orderBy('name');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function scopeRoots(Builder $query): void
    {
        $query->whereNull('parent_id');
    }

    /** Do mais específico para o mais geral: [sub-tópico, subcategoria, categoria]. @return Collection<int, self> */
    public function lineage(): Collection
    {
        $chain = collect([$this]);
        $node  = $this;

        while ($node->parent_id && $chain->count() < 3) {
            $node = $node->relationLoaded('parent') ? $node->parent : $node->parent()->first();

            if (!$node) {
                break;
            }

            $chain->push($node);
        }

        return $chain;
    }

    public function effectiveTeamId(): ?int
    {
        return $this->lineage()->first(fn (self $c) => $c->team_id !== null)?->team_id;
    }

    public function effectiveNature(): ?Nature
    {
        return $this->lineage()->first(fn (self $c) => $c->nature !== null)?->nature;
    }

    public function asksSystem(): bool
    {
        return (bool) $this->lineage()->first(fn (self $c) => $c->asks_system !== null)?->asks_system;
    }

    public function requiresFiles(): bool
    {
        return (bool) $this->lineage()->first(fn (self $c) => $c->requires_files !== null)?->requires_files;
    }

    /**
     * Perguntas próprias do item, ou as do nível de cima. Lista vazia definida no item = não perguntar nada.
     *
     * @return list<array{label: string, type: string, required: bool, hint: ?string}>
     */
    public function effectiveFields(): array
    {
        $fields = $this->lineage()->first(fn (self $c) => $c->fields !== null)?->fields ?? [];

        return array_values(array_map(fn ($f) => [
            'label'    => (string) $f['label'], 'type' => in_array($f['type'] ?? '', self::FIELD_TYPES, true) ? $f['type'] : 'text',
            'required' => (bool) ($f['required'] ?? false), 'hint' => ($f['hint'] ?? null) ?: null,
        ], array_filter($fields, fn ($f) => trim((string) ($f['label'] ?? '')) !== '')));
    }

    /** "Sistemas › Erro em tela › Relatório". */
    public function path(): string
    {
        return $this->lineage()->reverse()->pluck('name')->implode(' › ');
    }

    /** Ícone do item ou o da categoria raiz. */
    public function iconOrInherited(): string
    {
        return $this->lineage()->first(fn (self $c) => $c->icon)?->icon ?? 'ri-price-tag-3-line';
    }

    /**
     * Árvore ativa para as telas: [id => [name, hint, icon, children => [...]]]. Uma consulta só.
     *
     * @return array<int, array{id: int, name: string, hint: ?string, icon: ?string, children: array<int, mixed>}>
     */
    public static function tree(bool $onlyActive = true): array
    {
        $all   = self::query()->when($onlyActive, fn ($q) => $q->where('active', true))->orderBy('position')->orderBy('name')->get();
        $build = function (?int $parent) use (&$build, $all): array {
            return $all->where('parent_id', $parent)->map(fn (self $c) => [
                'id' => $c->id, 'name' => $c->name, 'hint' => $c->hint, 'icon' => $c->icon, 'active' => $c->active, 'children' => $build($c->id),
            ])->values()->all();
        };

        return $build(null);
    }
}
