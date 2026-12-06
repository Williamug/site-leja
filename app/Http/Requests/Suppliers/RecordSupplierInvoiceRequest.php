<?php

namespace App\Http\Requests\Suppliers;

use App\Models\CostCategory;
use App\Models\Project;
use App\Models\Supplier;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * An invoice received from a supplier (suppliers.record-invoice). It is
 * charged to a project the recorder can see, and optionally one of that
 * project's sites. Invoice numbers are the supplier's own, unique per
 * supplier.
 */
class RecordSupplierInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('recordInvoice', $this->supplier());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'project_id' => ['required', 'integer', function (string $attribute, mixed $value, Closure $fail): void {
                $project = Project::query()->whereKey($value)->first();

                if ($project === null || ! $project->isVisibleTo($this->user())) {
                    $fail('Choose one of your projects.');
                }
            }],
            'site_id' => ['nullable', 'integer', Rule::exists('sites', 'id')->where('project_id', $this->integer('project_id'))],
            'cost_category_id' => ['required', 'integer', Rule::in(CostCategory::query()->selectable()->pluck('id')->all())],
            'invoice_number' => ['required', 'string', 'max:60', Rule::unique('supplier_invoices')->where('supplier_id', $this->supplier()->id)],
            'description' => ['required', 'string', 'max:255'],
            'invoice_date' => ['required', 'date', 'before_or_equal:today'],
            'due_date' => ['required', 'date', 'after_or_equal:invoice_date'],
            'amount' => ['required', 'regex:/^\d{1,16}(\.\d{1,2})?$/', 'not_regex:/^0+(\.0+)?$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'invoice_number.unique' => 'This supplier\'s invoice :input is already recorded.',
            'site_id.exists' => 'Choose a site of this project.',
            'amount.regex' => 'Enter the amount in shillings, for example 28800000.',
            'amount.not_regex' => 'The amount must be more than zero.',
        ];
    }

    public function supplier(): Supplier
    {
        /** @var Supplier */
        return $this->route('supplier');
    }
}
