<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Permission;
use App\Models\Role;
use App\Services\Access\RoleProvisioningService;
use App\Support\PermissionCatalogue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => $this->nameClearOfSystemRoles(fake()->unique()->jobTitle()),
        ];
    }

    /**
     * Indicate that the role has been switched off.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }

    /**
     * Give the role exactly these catalogue abilities.
     *
     * @param  array<int, string>  $abilities
     */
    public function withAbilities(array $abilities): static
    {
        return $this->afterCreating(function (Role $role) use ($abilities): void {
            app(RoleProvisioningService::class)->syncPermissions();

            $role->permissions()->sync(
                Permission::query()->whereIn('name', $abilities)->pluck('id')
            );
        });
    }

    /**
     * Make this one of the catalogue's system roles, e.g. 'Finance Manager'.
     */
    public function system(string $name): static
    {
        return $this
            ->state(fn (array $attributes) => [
                'name' => $name,
                'is_system' => true,
                'grants_everything' => PermissionCatalogue::systemRoles()[$name]['grants_everything'] ?? false,
            ])
            ->withAbilities(PermissionCatalogue::systemRoles()[$name]['abilities']);
    }

    /**
     * A random job title can be "Auditor" or "Director", which a provisioned
     * company already has, so those get a suffix to stay unique.
     */
    private function nameClearOfSystemRoles(string $title): string
    {
        return array_key_exists($title, PermissionCatalogue::systemRoles()) ? "{$title} (custom)" : $title;
    }
}
