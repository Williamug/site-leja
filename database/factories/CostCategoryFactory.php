<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\CostCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CostCategory>
 */
class CostCategoryFactory extends Factory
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
            'code' => fake()->unique()->lexify('???'),
            'name' => fake()->unique()->words(2, true),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }

    public function system(): static
    {
        return $this->state(fn (array $attributes) => [
            'code' => CostCategory::WRITTEN_OFF_ADVANCES,
            'name' => 'Written-off advances',
            'is_system' => true,
        ]);
    }
}
