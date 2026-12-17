<?php

namespace App\Models;

use App\Enums\{Impact, Nature, Priority, TicketStatus};
use App\Support\Ops\RowState;
use Illuminate\Database\Eloquent\{Builder, Model};
use Illuminate\Database\Eloquent\Relations\{BelongsTo, BelongsToMany, HasMany, HasOne};

class Ticket extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['status' => 'new'];

    protected function casts(): array
    {
        return [
            'status'          => TicketStatus::class,
            'details'         => 'array',
            'nature'          => Nature::class,
            'priority'        => Priority::class,
            'impact'          => Impact::class,
            'triage_due_at'   => 'datetime',
            'triaged_at'      => 'datetime',
            'solution_due_at' => 'datetime',
            'agreed_date'     => 'date',
            'hold_review_on'  => 'date',
            'resolved_at'     => 'datetime',
            'closed_at'       => 'datetime',
            'triage_met'      => 'boolean',
            'sla_breached'    => 'boolean',
            'sla_met'         => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(fn (self $ticket) => $ticket->priority_weight = $ticket->priority->weight());
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** Item mais específico escolhido no catálogo. */
    public function leafCategory(): Category
    {
        return $this->topic ?? $this->subcategory ?? $this->category;
    }

    /** "Sistemas › Erro em tela › Relatório". Precisa de category, subcategory e topic carregados. */
    public function catalogPath(): string
    {
        return collect([$this->category, $this->subcategory, $this->topic])->filter()->pluck('name')->implode(' › ');
    }

    public function difficulty(): BelongsTo
    {
        return $this->belongsTo(Difficulty::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'ticket_assignees')->withPivot('share')->orderByDesc('share')->orderBy('name');
    }

    public function watchers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'ticket_watchers');
    }

    public function rejectionReason(): BelongsTo
    {
        return $this->belongsTo(RejectionReason::class);
    }

    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(self::class);
    }

    public function periods(): HasMany
    {
        return $this->hasMany(TicketPeriod::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(TicketEvent::class);
    }

    public function resolutions(): HasMany
    {
        return $this->hasMany(TicketResolution::class);
    }

    public function resolution(): HasOne
    {
        return $this->hasOne(TicketResolution::class)->latestOfMany();
    }

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class);
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', TicketStatus::open());
    }

    /** Vencido agora: na triagem ou na solução. Igual a `isLate()`. */
    public function scopeLate(Builder $query): void
    {
        $query->open()->where(fn (Builder $q) => $q
            ->where(fn (Builder $q) => $q->where('status', TicketStatus::New)->where('triage_due_at', '<', now()))
            ->orWhere(fn (Builder $q) => $q->where('status', '!=', TicketStatus::New)
                ->where(fn (Builder $q) => $q->where('solution_due_at', '<', now())->orWhere('sla_breached', true))));
    }

    /** O que a pessoa pode ver. Mesma regra de `TicketPolicy::view`. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where(function (Builder $q) use ($user) {
            $q->where('requester_id', $user->id)
                ->orWhereHas('watchers', fn (Builder $w) => $w->whereKey($user->id));

            if ($user->isTeam()) {
                $q->orWhereIn('region', $user->regions);
            }
        });
    }

    public function scopeSearch(Builder $query, string $term): void
    {
        $like = '%' . addcslashes(trim($term), '%_\\') . '%';

        $query->where(fn (Builder $q) => $q->where('code', 'like', $like)
            ->orWhere('title', 'like', $like)
            ->orWhere('description', 'like', $like)
            ->orWhere('error_ref', 'like', $like)
            ->orWhereHas('category', fn (Builder $c) => $c->where('name', 'like', $like))
            ->orWhereHas('requester', fn (Builder $u) => $u->where('name', 'like', $like)));
    }

    public function isLate(): bool
    {
        return match (true) {
            !$this->status->isOpen()            => false,
            $this->status === TicketStatus::New => $this->triage_due_at?->isPast() ?? false,
            default                             => $this->sla_breached || ($this->solution_due_at?->isPast() ?? false),
        };
    }

    /** Vencimento que vale agora (nulo = relógio parado). */
    public function dueAt(): ?\Carbon\CarbonInterface
    {
        return $this->status === TicketStatus::New ? $this->triage_due_at : $this->solution_due_at;
    }

    public function rowState(): string
    {
        return match (true) {
            $this->isLate() => RowState::LATE,
            $this->status === TicketStatus::Validation,
            $this->status === TicketStatus::Done                           => RowState::DONE,
            $this->assignee_id !== null && $this->status->isOpen()         => RowState::ASSIGNED,
            $this->status !== TicketStatus::New && $this->status->isOpen() => RowState::STACK,
            default                                                        => RowState::FREE,
        };
    }

    public function isAssignedTo(User $user): bool
    {
        return $this->assignees->contains($user);
    }
}
