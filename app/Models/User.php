<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\{BelongsToMany, HasMany};
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasUuids;
    use Notifiable;

    protected $fillable = ['name', 'email', 'registration', 'company', 'roles', 'regions', 'active', 'last_login_at'];

    protected $attributes = ['active' => true];

    protected function casts(): array
    {
        return ['roles' => 'array', 'regions' => 'array', 'active' => 'boolean', 'last_login_at' => 'datetime'];
    }

    /** Não há senha aqui: quem autentica é a central de identidade. */
    public function getAuthPassword(): string
    {
        return '';
    }

    /** Nem "lembrar de mim": vazio faz o Laravel pular esse recurso. */
    public function getRememberTokenName(): string
    {
        return '';
    }

    public function identities(): HasMany
    {
        return $this->hasMany(UserIdentity::class);
    }

    public function absences(): HasMany
    {
        return $this->hasMany(Absence::class);
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class);
    }

    /** Atende chamados desta equipe. Chamado sem equipe é de qualquer atendente. */
    public function inTeam(?int $teamId): bool
    {
        return $teamId === null || ($this->relationLoaded('teams') ? $this->teams->contains('id', $teamId) : $this->teams()->whereKey($teamId)->exists());
    }

    public function hasRole(Role ...$roles): bool
    {
        return array_intersect(array_column($roles, 'value'), $this->roles ?? []) !== [];
    }

    /** Gestor, ou administrador: o administrador pode tudo o que o gestor pode. */
    public function isManager(): bool
    {
        return $this->hasRole(Role::Manager, Role::Admin);
    }

    /** Vê a fila e as notas internas. */
    public function isTeam(): bool
    {
        return $this->hasRole(Role::Agent, Role::Manager, Role::Admin);
    }

    public function inRegion(string $region): bool
    {
        return in_array($region, $this->regions ?? [], true);
    }

    public function scopeWithRole(Builder $query, Role $role): void
    {
        $query->where('active', true)->whereJsonContains('roles', $role->value);
    }

    public function scopeInTeam(Builder $query, int $teamId): void
    {
        $query->whereHas('teams', fn (Builder $t) => $t->whereKey($teamId));
    }

    public function scopeInRegion(Builder $query, string $region): void
    {
        $query->whereJsonContains('regions', $region);
    }

    public function firstName(): string
    {
        return explode(' ', trim($this->name))[0];
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name));

        return mb_strtoupper(mb_substr($parts[0], 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
    }
}
