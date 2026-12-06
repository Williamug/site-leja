<?php

namespace App\Http\Requests\Access;

use App\Models\Role;
use App\Support\PermissionCatalogue;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('roles.manage');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $role = $this->route('role');

        return [
            'name' => [
                'required', 'string', 'max:60',
                Rule::unique('roles', 'name')
                    ->where('company_id', $this->user()->company_id)
                    ->ignore($role instanceof Role ? $role->id : null),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'abilities' => ['present', 'array'],
            'abilities.*' => ['string', 'distinct', Rule::in(PermissionCatalogue::names())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['name.unique' => 'The company already has a role with this name.'];
    }
}
