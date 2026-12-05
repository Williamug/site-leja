<?php

namespace App\Http\Requests\Settings;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class StoreCostCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('settings.manage');
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => Str::upper(trim($this->input('code')))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $companyId = $this->user()->company_id;

        return [
            'code' => ['required', 'string', 'regex:/^[A-Z0-9]{2,10}$/', $this->uniqueInCompany('code', $companyId)],
            'name' => ['required', 'string', 'max:100', $this->uniqueInCompany('name', $companyId)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => 'The code is 2 to 10 letters or digits, for example MAT.',
            'code.unique' => 'Another category already uses this code.',
            'name.unique' => 'Another category already has this name.',
        ];
    }

    protected function uniqueInCompany(string $column, ?int $companyId): Unique
    {
        return Rule::unique('cost_categories', $column)->where('company_id', $companyId);
    }
}
