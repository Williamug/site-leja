<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Access\PermissionRegistry;
use App\Support\PermissionCatalogue;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Turns the permission catalogue into Gate abilities.
 *
 * Abilities are defined from code, not from the `permissions` table: booting
 * needs no query, migrations and tests work on an empty database, and an
 * ability nobody declared cannot be referenced by a route without failing a
 * test. The database decides only who holds an ability (PermissionRegistry).
 */
class PermissionServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(PermissionRegistry::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(PermissionRegistry $registry): void
    {
        foreach (PermissionCatalogue::names() as $ability) {
            Gate::define($ability, fn (User $user): bool => $registry->allows($user, $ability));
        }
    }
}
