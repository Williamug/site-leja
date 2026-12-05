<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Site>
 */
class SiteFactory extends Factory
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
            'reference' => fn (array $attributes) => 'SITE-'.fake()->unique()->numerify('####'),
            'code' => fake()->unique()->bothify('?#'),
            'name' => fake()->randomElement(['Main block', 'External works', 'Plant yard', 'Section A']),
            'location' => fake()->city(),
        ];
    }
}
