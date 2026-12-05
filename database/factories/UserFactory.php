<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Give the user a role in their company holding exactly these abilities.
     *
     * @param  array<int, string>  $abilities
     */
    public function withAbilities(array $abilities): static
    {
        return $this->state([
            'role_id' => fn (array $attributes) => Role::factory()
                ->state(['company_id' => $attributes['company_id']])
                ->withAbilities($abilities),
        ]);
    }

    /**
     * Give the user one of the catalogue's system roles, e.g. 'Site Manager'.
     */
    public function withSystemRole(string $name): static
    {
        return $this->state([
            'role_id' => fn (array $attributes) => Role::factory()
                ->state(['company_id' => $attributes['company_id']])
                ->system($name),
        ]);
    }

    /**
     * Indicate that the user has been deactivated.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }

    /**
     * A platform administrator: belongs to no company (D7).
     */
    public function platformAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => null,
            'role_id' => null,
            'is_platform_admin' => true,
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
}
