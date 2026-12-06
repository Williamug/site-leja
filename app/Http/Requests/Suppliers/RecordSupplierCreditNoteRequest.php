<?php

namespace App\Http\Requests\Suppliers;

use App\Models\Supplier;
use App\Models\SupplierInvoice;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A credit note against one of the supplier's invoices
 * (suppliers.record-credit). That it does not exceed what is still owed is
 * checked under a lock in SupplierInvoiceService.
 */
class RecordSupplierCreditNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('recordCredit', $this->supplier());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'supplier_invoice_id' => ['required', 'integer', Rule::exists('supplier_invoices', 'id')->where('supplier_id', $this->supplier()->id)],
            'credit_note_number' => ['required', 'string', 'max:60', Rule::unique('supplier_credit_notes')->where('supplier_id', $this->supplier()->id)],
            'reason' => ['required', 'string', 'max:255'],
            'credit_date' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'regex:/^\d{1,16}(\.\d{1,2})?$/', 'not_regex:/^0+(\.0+)?$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'supplier_invoice_id.exists' => 'Choose one of this supplier\'s invoices.',
            'credit_note_number.unique' => 'This supplier\'s credit note :input is already recorded.',
            'amount.regex' => 'Enter the amount in shillings, for example 1440000.',
            'amount.not_regex' => 'The amount must be more than zero.',
        ];
    }

    public function supplier(): Supplier
    {
        /** @var Supplier */
        return $this->route('supplier');
    }

    public function invoice(): SupplierInvoice
    {
        return SupplierInvoice::query()->whereBelongsTo($this->supplier())->findOrFail($this->integer('supplier_invoice_id'));
    }
}
