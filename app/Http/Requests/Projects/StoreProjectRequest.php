<?php

namespace App\Http\Requests\Projects;

use App\Enums\ContractType;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Rules\ActiveCompanyUser;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Project::class);
    }

    /**
     * Amounts arrive as digit strings from AmountInput and are stored as
     * strings, so no float touches them (D1).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'client_name' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:255'],
            'contract_value' => ['nullable', 'regex:/^\d{1,16}(\.\d{1,2})?$/'],
            'start_date' => ['nullable', 'date'],
            'expected_completion_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'project_manager_id' => ['nullable', new ActiveCompanyUser($this->user()->company_id)],
            'status' => ['required', Rule::enum(ProjectStatus::class)],
            'contract_number' => ['nullable', 'string', 'max:50'],
            'consultant_name' => ['nullable', 'string', 'max:255'],
            'contract_type' => ['nullable', Rule::enum(ContractType::class)],
            'contract_value_includes_vat' => ['required', 'boolean'],
            'retention_percent' => ['nullable', 'decimal:0,2', 'min:0', 'max:100'],
            'defects_liability_months' => ['nullable', 'integer', 'min:0', 'max:120'],
            'advance_payment_amount' => ['nullable', 'regex:/^\d{1,16}(\.\d{1,2})?$/'],
            'advance_recovery_percent' => ['nullable', 'decimal:0,2', 'min:0', 'max:100'],
            'revised_completion_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'actual_completion_date' => ['nullable', 'date', 'after_or_equal:start_date', 'before_or_equal:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'contract_value.regex' => 'Enter the contract value as an amount, for example 5350000000.',
            'advance_payment_amount.regex' => 'Enter the advance payment as an amount, for example 535000000.',
            'actual_completion_date.before_or_equal' => 'The completion date cannot be in the future.',
            'expected_completion_date.after_or_equal' => 'The expected completion date cannot be before the start date.',
        ];
    }
}
