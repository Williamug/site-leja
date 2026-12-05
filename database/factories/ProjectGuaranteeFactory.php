<?php

namespace Database\Factories;

use App\Enums\GuaranteeType;
use App\Models\Project;
use App\Models\ProjectGuarantee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectGuarantee>
 */
class ProjectGuaranteeFactory extends Factory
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
            'type' => GuaranteeType::PerformanceBond,
            'reference' => 'BG/'.fake()->numerify('####/26'),
            'issuer' => fake()->randomElement(['Stanbic Bank Uganda', 'Centenary Bank', 'Absa Bank Uganda']),
            'amount' => '535000000.00',
            'issued_on' => today()->subMonths(3)->toDateString(),
            'expires_on' => today()->addMonths(9)->toDateString(),
        ];
    }

    public function expiringIn(int $days): static
    {
        return $this->state(fn (array $attributes) => ['expires_on' => today()->addDays($days)->toDateString()]);
    }
}
