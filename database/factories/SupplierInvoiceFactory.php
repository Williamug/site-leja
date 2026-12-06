<?php

namespace Database\Factories;

use App\Models\CostCategory;
use App\Models\Project;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupplierInvoice>
 */
class SupplierInvoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'supplier_id' => Supplier::factory(),
            'company_id' => fn (array $attributes) => Supplier::query()->acrossAllCompanies()->whereKey($attributes['supplier_id'])->value('company_id'),
            'project_id' => fn (array $attributes) => Project::factory()->state(['company_id' => $attributes['company_id']]),
            'cost_category_id' => fn (array $attributes) => CostCategory::factory()->state(['company_id' => $attributes['company_id']]),
            'invoice_number' => 'INV-'.fake()->unique()->numerify('#####'),
            'description' => fake()->sentence(3),
            'invoice_date' => now()->subDays(10)->toDateString(),
            'due_date' => now()->addDays(20)->toDateString(),
            'amount' => (string) (fake()->numberBetween(1, 90) * 1000000),
            'recorded_by' => fn (array $attributes) => User::factory()->state(['company_id' => $attributes['company_id']]),
        ];
    }

    public function forSupplier(Supplier $supplier): static
    {
        return $this->state(fn (array $attributes) => [
            'supplier_id' => $supplier->id,
            'company_id' => $supplier->company_id,
        ]);
    }

    public function overdue(int $days = 5): static
    {
        return $this->state(fn (array $attributes) => [
            'invoice_date' => now()->subDays($days + 30)->toDateString(),
            'due_date' => now()->subDays($days)->toDateString(),
        ]);
    }
}
