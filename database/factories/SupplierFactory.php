<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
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
            'reference' => 'SUP-'.fake()->unique()->numerify('####'),
            'name' => fake()->unique()->company(),
            'category' => fake()->randomElement(['Cement', 'Steel & hardware', 'Equipment hire', 'Aggregates & sand']),
            'contact_person' => fake()->name(),
            'phone' => '+2567'.fake()->numerify('########'),
            'tin' => fake()->numerify('10########'),
            'created_by' => fn (array $attributes) => User::factory()->state(['company_id' => $attributes['company_id']]),
        ];
    }

    public function forCompanyOf(User $user): static
    {
        return $this->state(fn (array $attributes) => ['company_id' => $user->company_id]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }

    public function withPaymentDetails(): static
    {
        return $this->state(fn (array $attributes) => ['payment_details' => [
            'bank_name' => 'Stanbic Bank',
            'account_name' => 'Supplier Ltd',
            'account_number' => '9030012344471',
        ]]);
    }
}
