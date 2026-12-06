<?php

namespace App\Http\Requests\Access;

use App\Rules\UgandaPhoneNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('users.edit');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->where('company_id', $this->user()->company_id)->where('is_active', true)],
            'phone' => ['nullable', 'string', new UgandaPhoneNumber],
            'job_title' => ['nullable', 'string', 'max:100'],
            ...AssignmentRules::rules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['role_id' => 'role'];
    }
}
