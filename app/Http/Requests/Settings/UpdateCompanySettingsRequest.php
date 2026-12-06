<?php

namespace App\Http\Requests\Settings;

use App\Rules\UgandaPhoneNumber;
use App\Support\CompanyDisplayOptions;
use App\Support\UgandaPhone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompanySettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('settings.manage');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'show_decimals' => $this->boolean('show_decimals'),
            'negative_in_brackets' => $this->boolean('negative_in_brackets'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'legal_name' => ['nullable', 'string', 'max:160'],
            'tin' => ['nullable', 'digits:10'],
            'phone' => ['nullable', 'string', new UgandaPhoneNumber],
            'email' => ['nullable', 'email', 'max:160'],
            'address' => ['nullable', 'string', 'max:255'],
            'show_decimals' => ['boolean'],
            'negative_in_brackets' => ['boolean'],
            'fiscal_year_start_month' => ['required', 'integer', Rule::in(array_keys(CompanyDisplayOptions::FISCAL_YEAR_STARTS))],
            'date_format' => ['required', 'string', Rule::in(array_keys(CompanyDisplayOptions::DATE_FORMATS))],
            'timezone' => ['required', 'timezone:all'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tin.digits' => 'A URA TIN is 10 digits.',
            'name.required' => 'Enter the name people know the company by.',
        ];
    }

    /**
     * The validated settings, with the phone number stored as +256…
     *
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        $settings = $this->validated();
        $settings['phone'] = UgandaPhone::normalise($settings['phone'] ?? null);

        return $settings;
    }
}
