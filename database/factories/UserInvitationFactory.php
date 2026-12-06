<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<UserInvitation>
 */
class UserInvitationFactory extends Factory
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
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'role_id' => fn (array $attributes) => Role::factory()->create(['company_id' => $attributes['company_id']])->id,
            'assignments' => [],
            'token_hash' => hash('sha256', Str::random(48)),
            'expires_at' => now()->addDays(UserInvitation::DAYS_VALID),
            'invited_by' => fn (array $attributes) => User::factory()->create(['company_id' => $attributes['company_id']])->id,
            'sent_at' => now(),
        ];
    }
}
