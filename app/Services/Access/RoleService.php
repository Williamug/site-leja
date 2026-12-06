<?php

namespace App\Services\Access;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserInvitation;
use App\Support\AccessCache;
use App\Support\AuditTrail;
use App\Support\PermissionCatalogue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
 * abilities bumps the company's access cache here, and is written to the
 * audit trail by name ("Gave Site Manager: Propose budgets"), not as ids.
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

            AuditTrail::record(
                'roles.manage',
                "Created the {$role->name} role with ".count($abilities).' '.Str::plural('permission', count($abilities)).'.',
                $role,
                after: ['permissions' => array_values($abilities)],
            );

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

        $before = $role->permissions()->pluck('name')->all();
        $this->assertHeldBy($actor, $abilities, $before);

        return DB::transaction(function () use ($role, $name, $description, $abilities, $before): Role {
            $role->update(['name' => $name, 'description' => $description]);
            $this->syncAbilities($role, $abilities);

            $gave = array_values(array_diff($abilities, $before));
            $tookAway = array_values(array_diff($before, $abilities));

            if ($gave !== [] || $tookAway !== []) {
                AuditTrail::record(
                    'roles.manage',
                    "Changed the {$role->name} role's permissions. ".collect([
                        $gave === [] ? null : 'Gave: '.$this->describe($gave).'.',
                        $tookAway === [] ? null : 'Took away: '.$this->describe($tookAway).'.',
                    ])->filter()->implode(' '),
                    $role,
                    before: ['permissions' => array_values($before)],
                    after: ['permissions' => array_values($abilities)],
                );
            }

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
            $before = $role->permissions()->pluck('name')->all();
            $role->permissions()->detach();
            $role->delete();

            AuditTrail::record('roles.manage', "Deleted the {$role->name} role.", $role, before: ['permissions' => $before]);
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
     * Permissions in plain words, as the role editor shows them.
     *
     * @param  array<int, string>  $abilities
     */
    private function describe(array $abilities): string
    {
        return collect($abilities)->map(function (string $ability): string {
            [$module, $verb] = explode('.', $ability, 2);

            return rtrim(PermissionCatalogue::modules()[$module]['verbs'][$verb] ?? $ability, '.');
        })->implode('; ');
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
