<?php

namespace App\Services\Access;

use App\Models\Company;
use App\Models\Permission;
use App\Models\Role;
use App\Support\AccessCache;
use App\Support\PermissionCatalogue;
use Illuminate\Support\Facades\DB;

/**
 * Writes the catalogue's abilities and system roles into the database.
 *
 * Idempotent: safe to run on every deploy and for every company. A missing
 * system role is created with its catalogue abilities; an existing one is
 * left as the company edited it (D19: roles are the company's to change).
 * The Director needs no refresh: it grants everything by its flag.
 */
class RoleProvisioningService
{
    /**
     * Make the `permissions` rows match PermissionCatalogue.
     */
    public function syncPermissions(): void
    {
        $now = now();
        $rows = [];

        foreach (PermissionCatalogue::modules() as $module => $definition) {
            foreach ($definition['verbs'] as $verb => $description) {
                $rows[] = [
                    'name' => "{$module}.{$verb}",
                    'module' => $module,
                    'verb' => $verb,
                    'description' => $description,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        Permission::query()->upsert($rows, ['name'], ['module', 'verb', 'description', 'updated_at']);
        Permission::query()->whereNotIn('name', PermissionCatalogue::names())->delete();
    }

    /**
     * Create any of the company's system roles that don't exist yet.
     */
    public function provisionSystemRoles(Company $company): void
    {
        DB::transaction(function () use ($company): void {
            $this->syncPermissions();

            $permissionIds = Permission::query()->pluck('id', 'name');

            foreach (PermissionCatalogue::systemRoles() as $name => $definition) {
                $role = Role::query()->acrossAllCompanies()->firstOrCreate(
                    ['company_id' => $company->id, 'name' => $name],
                    [
                        'description' => $definition['description'],
                        'is_system' => true,
                        'grants_everything' => $definition['grants_everything'] ?? false,
                        'is_active' => true,
                    ],
                );

                if (! $role->wasRecentlyCreated) {
                    continue;
                }

                $role->permissions()->sync(
                    collect($definition['abilities'])->map(fn (string $ability) => $permissionIds[$ability])->all()
                );
            }
        });

        AccessCache::bump($company->id);
    }
}
