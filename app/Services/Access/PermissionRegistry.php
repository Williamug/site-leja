<?php

namespace App\Services\Access;

use App\Models\User;
use App\Support\AccessCache;
use App\Support\PermissionCatalogue;
use Illuminate\Support\Facades\DB;

/**
 * The one place that answers "may this user do this?".
 *
 * Every Gate ability resolves through here, with these rules:
 *
 * 1. A deactivated user, or one with no company, may do nothing.
 * 2. Otherwise the answer is the permission set of the active role they hold
 *    in their own company. No role means no abilities: failing closed is the
 *    only safe direction.
 * 3. A role that grants everything (the Director) holds every ability in the
 *    catalogue, including ones added after it was created (D19).
 *
 * There is no bypass, platform administrators included. A system administrator
 * is not a business approver (PRD §4.8); platform abilities, when they exist,
 * are separate gates.
 */
class PermissionRegistry
{
    public function allows(User $user, string $ability): bool
    {
        return in_array($ability, $this->permissionsFor($user), true);
    }

    /**
     * @return array<int, string>
     */
    public function permissionsFor(User $user): array
    {
        return $this->resolve($user)['permissions'];
    }

    public function roleFor(User $user): ?string
    {
        return $this->resolve($user)['role'];
    }

    /**
     * One query, one cache entry: the role and everything it grants.
     *
     * The role must belong to the user's own company, so a role id pointing
     * across a company boundary grants nothing.
     *
     * @return array{role: ?string, permissions: array<int, string>}
     */
    private function resolve(User $user): array
    {
        if ($user->company_id === null || ! $user->is_active || $user->role_id === null) {
            return ['role' => null, 'permissions' => []];
        }

        return AccessCache::remember($user->company_id, $user->id, function () use ($user): array {
            $rows = DB::table('users')
                ->join('roles', function ($join): void {
                    $join->on('roles.id', '=', 'users.role_id')
                        ->on('roles.company_id', '=', 'users.company_id')
                        ->where('roles.is_active', true);
                })
                ->leftJoin('permission_role', 'permission_role.role_id', '=', 'roles.id')
                ->leftJoin('permissions', 'permissions.id', '=', 'permission_role.permission_id')
                ->where('users.id', $user->id)
                ->get(['roles.name as role_name', 'roles.grants_everything', 'permissions.name as permission_name']);

            if ((bool) $rows->first()?->grants_everything) {
                return ['role' => $rows->first()->role_name, 'permissions' => PermissionCatalogue::names()];
            }

            return [
                'role' => $rows->first()?->role_name,
                'permissions' => $rows->pluck('permission_name')->filter()->unique()->values()->all(),
            ];
        });
    }
}
