<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectAssignment>
 */
class ProjectAssignmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'company_id' => fn (array $attributes) => Project::query()->acrossAllCompanies()->whereKey($attributes['project_id'])->value('company_id'),
            'user_id' => fn (array $attributes) => User::factory()->state(['company_id' => $attributes['company_id']]),
            'assigned_by' => fn (array $attributes) => $attributes['user_id'],
        ];
    }
}
