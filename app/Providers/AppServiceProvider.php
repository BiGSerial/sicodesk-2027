<?php

namespace App\Providers;

use App\Enums\Role;
use App\Http\Middleware\EnsureActive;
use App\Identity\{IdentityProvider, OidcProvider};
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(IdentityProvider::class, fn () => new OidcProvider(config('desk.identity.oidc')));
    }

    public function boot(): void
    {
        Model::shouldBeStrict(!$this->app->isProduction());
        Paginator::useBootstrapFive();
        // Sem isto, quem foi desativado continuaria agindo numa tela já aberta.
        Livewire::addPersistentMiddleware([EnsureActive::class]);

        Gate::define('desk.team', fn (User $user) => $user->isTeam());
        Gate::define('desk.agent', fn (User $user) => $user->hasRole(Role::Agent));
        Gate::define('desk.manager', fn (User $user) => $user->isManager());
        Gate::define('desk.admin', fn (User $user) => $user->hasRole(Role::Admin));
        Gate::define('desk.performance', fn (User $user) => $user->hasRole(Role::Agent, Role::Manager));
    }
}
