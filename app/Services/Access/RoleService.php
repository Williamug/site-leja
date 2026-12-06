<?php

namespace App\Services\Access;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserInvitation;
use App\Support\AccessCache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates, changes and deletes a company's roles (D19).
 *
 * What it refuses, whoever asks:
 * - giving a role an ability the person editing it doesn't hold;
 * - changing what the Director role grants (it grants everything);
 * - renaming or deleting a system role;
 * - deleting a role someone holds or is invited into.
 *
 * Syncing a pivot fires no model event, so every change to a role's
 * abilities bumps the company's access cache here.
 */
class RoleService
{
    public function __construct(private PermissionRegistry $registry) {}

    /**
     * @param  array<int, string>  $abilities
     */
    public function create(string $name, ?string $description, array $abilities, User $actor): Role
    {
        $this->assertHeldBy($actor, $abilities, []);

        return DB::transaction(function () use ($name, $description, $abilities): Role {
            $role = Role::query()->create(['name' => $name, 'description' => $description]);
            $this->syncAbilities($role, $abilities);

            return $role;
        });
    }

    /**
     * @param  array<int, string>  $abilities
     */
    public function update(Role $role, string $name, ?string $description, array $abilities, User $actor): Role
    {
        if ($role->grants_everything) {
            throw ValidationException::withMessages([
                'abilities' => "The {$role->name} role holds every ability and can't be changed, so the company can always be run.",
            ]);
        }

        if ($role->is_system && $name !== $role->name) {
            throw ValidationException::withMessages(['name' => 'A system role keeps its name.']);
        }

        $this->assertHeldBy($actor, $abilities, $role->permissions()->pluck('name')->all());

        return DB::transaction(function () use ($role, $name, $description, $abilities): Role {
            $role->update(['name' => $name, 'description' => $description]);
            $this->syncAbilities($role, $abilities);

            return $role;
        });
    }

    public function delete(Role $role): void
    {
        if ($role->is_system) {
            throw ValidationException::withMessages(['role' => 'System roles can\'t be deleted.']);
        }

        if (User::query()->where('role_id', $role->id)->exists()) {
            throw ValidationException::withMessages(['role' => "Move everyone off {$role->name} before deleting it: deleting it would leave them with no access."]);
        }

        if (UserInvitation::query()->pending()->where('role_id', $role->id)->exists()) {
            throw ValidationException::withMessages(['role' => "Cancel the invitations into {$role->name} before deleting it."]);
        }

        DB::transaction(function () use ($role): void {
            $role->permissions()->detach();
            $role->delete();
        });

        AccessCache::bump($role->company_id);
    }

    /**
     * Nobody gives more than they hold. Abilities the role already had may
     * stay, so a Finance Manager can rename a role without being refused for
     * abilities they never touched.
     *
     * @param  array<int, string>  $abilities
     * @param  array<int, string>  $already
     */
    private function assertHeldBy(User $actor, array $abilities, array $already): void
    {
        $held = $this->registry->permissionsFor($actor);
        $beyond = array_values(array_diff($abilities, $held, $already));

        if ($beyond !== []) {
            throw ValidationException::withMessages([
                'abilities' => 'You can only give abilities you hold yourself. Not yours: '.implode(', ', $beyond).'.',
            ]);
        }
    }

    /**
     * @param  array<int, string>  $abilities
     */
    private function syncAbilities(Role $role, array $abilities): void
    {
        $role->permissions()->sync(Permission::query()->whereIn('name', $abilities)->pluck('id')->all());
        AccessCache::bump($role->company_id);
    }
}
