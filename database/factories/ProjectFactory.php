<?php

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Models\Company;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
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
            'reference' => 'PRJ-'.fake()->unique()->numerify('####'),
            'name' => fake()->streetName().' '.fake()->randomElement(['Apartments', 'Road', 'Warehouse', 'School']),
            'client_name' => fake()->company(),
            'location' => fake()->city(),
            'contract_value' => (string) (fake()->numberBetween(100, 9000) * 1000000),
            'start_date' => now()->subMonths(2)->toDateString(),
            'expected_completion_date' => now()->addYear()->toDateString(),
            'status' => ProjectStatus::Active,
            'created_by' => fn (array $attributes) => User::factory()->state(['company_id' => $attributes['company_id']]),
        ];
    }

    public function status(ProjectStatus $status): static
    {
        return $this->state(fn (array $attributes) => ['status' => $status]);
    }

    public function managedBy(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $user->company_id,
            'project_manager_id' => $user->id,
        ]);
    }

    public function forCompanyOf(User $user): static
    {
        return $this->state(fn (array $attributes) => ['company_id' => $user->company_id]);
    }
}
