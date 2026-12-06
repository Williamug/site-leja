<?php

namespace App\Services\Access;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Who in the company in scope holds an ability: the reverse of
 * PermissionRegistry, with the same rules (an active user, holding an active
 * role of their own company that grants it).
 */
class AbilityHolders
{
    /**
     * Active roles that grant the ability, by name.
     *
     * @return Collection<int, Role>
     */
    public function roles(string $ability): Collection
    {
        return Role::query()
            ->where('is_active', true)
            ->whereHas('permissions', fn (Builder $permissions) => $permissions->where('name', $ability))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Active users whose role grants the ability, by name.
     *
     * @return Collection<int, User>
     */
    public function users(string $ability): Collection
    {
        return User::query()
            ->inCompany()
            ->where('is_active', true)
            ->whereIn('role_id', $this->roles($ability)->modelKeys())
            ->orderBy('name')
            ->get();
    }
}
