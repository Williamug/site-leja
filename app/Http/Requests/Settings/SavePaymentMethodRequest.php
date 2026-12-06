<?php

namespace App\Http\Requests\Settings;

use App\Models\PaymentMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePaymentMethodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('settings.manage');
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('is_active')) {
            $this->merge(['is_active' => $this->boolean('is_active')]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $method = $this->route('paymentMethod');

        return [
            'name' => [
                'required', 'string', 'max:60',
                Rule::unique('payment_methods', 'name')
                    ->where('company_id', $this->user()->company_id)
                    ->ignore($method instanceof PaymentMethod ? $method->id : null),
            ],
            'reference_label' => ['required', 'string', 'max:60'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * The validated method, with its types as the service expects them.
     *
     * @return array{name: string, reference_label: string, is_active?: bool}
     */
    public function paymentMethod(): array
    {
        $this->validated();

        $attributes = [
            'name' => $this->string('name')->trim()->toString(),
            'reference_label' => $this->string('reference_label')->trim()->toString(),
        ];

        if ($this->has('is_active')) {
            $attributes['is_active'] = $this->boolean('is_active');
        }

        return $attributes;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'Another payment method already has this name.',
            'reference_label.required' => 'Say what reference a payment by this method asks for, for example Transaction ID.',
        ];
    }
}
