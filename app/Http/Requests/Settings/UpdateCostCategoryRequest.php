<?php

namespace App\Http\Requests\Settings;

use App\Models\CostCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rules\Unique;

class UpdateCostCategoryRequest extends StoreCostCategoryRequest
{
    /**
     * System categories cannot be changed by anyone (D6).
     */
    public function authorize(): bool
    {
        $category = $this->route('costCategory');

        return parent::authorize() && $category instanceof CostCategory && ! $category->is_system;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'is_active' => ['required', 'boolean'],
        ];
    }

    protected function uniqueInCompany(string $column, ?int $companyId): Unique
    {
        /** @var CostCategory $category */
        $category = $this->route('costCategory');

        return parent::uniqueInCompany($column, $companyId)->ignore($category->id);
    }
}
