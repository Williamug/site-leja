<?php

namespace App\Http\Requests\Suppliers;

use App\Models\Scopes\CompanyContext;
use App\Models\Supplier;
use App\Rules\UgandaPhoneNumber;
use App\Support\UgandaPhone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Adding a supplier (suppliers.create) or changing one (suppliers.edit).
 *
 * Payment details are only read from people who may see them: for anyone
 * else they are not validated and not passed on, so an edit by them leaves
 * the stored details untouched.
 */
class SupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        $supplier = $this->route('supplier');

        return $supplier instanceof Supplier
            ? $this->user()->can('update', $supplier)
            : $this->user()->can('create', Supplier::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $supplier = $this->route('supplier');

        $rules = [
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('suppliers')
                    ->where('company_id', CompanyContext::id())
                    ->ignore($supplier instanceof Supplier ? $supplier->id : null),
            ],
            'category' => ['nullable', 'string', 'max:100'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', new UgandaPhoneNumber],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'tin' => ['nullable', 'digits:10'],
            'payment_terms' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];

        if ($this->user()->can('viewBankDetails', Supplier::class)) {
            $rules += [
                'payment_details' => ['nullable', 'array:bank_name,account_name,account_number,mobile_money_number'],
                'payment_details.bank_name' => ['nullable', 'string', 'max:100'],
                'payment_details.account_name' => ['nullable', 'string', 'max:255'],
                'payment_details.account_number' => ['nullable', 'string', 'max:40'],
                'payment_details.mobile_money_number' => ['nullable', 'string', new UgandaPhoneNumber],
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'There is already a supplier with this name.',
            'tin.digits' => 'A URA TIN has 10 digits.',
        ];
    }

    /**
     * The validated details as stored: phone numbers in E.164, and payment
     * details as one set, or null when every field is blank.
     *
     * @return array<string, mixed>
     */
    public function supplierAttributes(): array
    {
        $attributes = $this->validated();
        $attributes['phone'] = UgandaPhone::normalise($attributes['phone'] ?? null);

        if ($this->user()->can('viewBankDetails', Supplier::class)) {
            $details = array_filter((array) ($attributes['payment_details'] ?? []), fn ($value) => $value !== null && $value !== '');

            if (isset($details['mobile_money_number'])) {
                $details['mobile_money_number'] = UgandaPhone::normalise($details['mobile_money_number']);
            }

            $attributes['payment_details'] = $details === [] ? null : $details;
        }

        return $attributes;
    }
}
