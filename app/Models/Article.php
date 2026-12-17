<?php

namespace App\Models;

use Illuminate\Database\Eloquent\{Builder, Model};
use Illuminate\Database\Eloquent\Relations\{BelongsTo, BelongsToMany, HasMany};

class Article extends Model
{
    public const CONTENT = ['title', 'category_id', 'subcategory_id', 'problem', 'cause', 'solution', 'prevention', 'visibility'];

    protected $fillable = [...self::CONTENT, 'status', 'author_id', 'reviewer_id', 'published_at', 'review_on'];

    protected $attributes = ['status' => 'draft', 'visibility' => 'team'];

    protected $casts = ['published_at' => 'datetime', 'review_on' => 'date'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** "Categoria › Subcategoria". */
    public function topic(): string
    {
        return $this->category->name . ($this->subcategory ? ' › ' . $this->subcategory->name : '');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tickets(): BelongsToMany
    {
        return $this->belongsToMany(Ticket::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ArticleVersion::class);
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(ArticleFeedback::class);
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function needsReview(): bool
    {
        return $this->isPublished() && $this->review_on?->isPast();
    }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (!$user->isTeam()) {
            $query->where('status', 'published')->where('visibility', 'all');
        }
    }

    /** Relevância por FULLTEXT: qualquer palavra serve, as mais raras pesam mais. */
    public function scopeMatching(Builder $query, string $text): void
    {
        $query->whereFullText(['title', 'problem', 'solution'], $text)
            ->orderByRaw('MATCH (title, problem, solution) AGAINST (?) DESC', [$text]);
    }
}
