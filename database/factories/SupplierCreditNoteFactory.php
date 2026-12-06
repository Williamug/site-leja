<?php

namespace Database\Factories;

use App\Models\SupplierCreditNote;
use App\Models\SupplierInvoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupplierCreditNote>
 */
class SupplierCreditNoteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'supplier_invoice_id' => SupplierInvoice::factory(),
            'supplier_id' => fn (array $attributes) => SupplierInvoice::query()->acrossAllCompanies()->whereKey($attributes['supplier_invoice_id'])->value('supplier_id'),
            'company_id' => fn (array $attributes) => SupplierInvoice::query()->acrossAllCompanies()->whereKey($attributes['supplier_invoice_id'])->value('company_id'),
            'credit_note_number' => 'CN-'.fake()->unique()->numerify('#####'),
            'reason' => 'Damaged on delivery',
            'credit_date' => now()->subDays(2)->toDateString(),
            'amount' => '1000000',
            'recorded_by' => fn (array $attributes) => User::factory()->state(['company_id' => $attributes['company_id']]),
        ];
    }

    public function against(SupplierInvoice $invoice): static
    {
        return $this->state(fn (array $attributes) => [
            'supplier_invoice_id' => $invoice->id,
            'supplier_id' => $invoice->supplier_id,
            'company_id' => $invoice->company_id,
        ]);
    }
}
