<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'legal_name' => "{$name} Limited",
            'phone' => '+2567'.fake()->numerify('########'),
            'email' => fake()->unique()->companyEmail(),
            'address' => 'Plot '.fake()->buildingNumber().', Kampala',
        ];
    }

    /**
     * Indicate that the company has been switched off.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
