<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The value is the id of an active user in the given company. A person from
 * another company, or one who has been switched off, cannot be given a role
 * on a project.
 */
class ActiveCompanyUser implements ValidationRule
{
    public function __construct(private ?int $companyId) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $exists = $this->companyId !== null
            && filter_var($value, FILTER_VALIDATE_INT) !== false
            && User::query()->inCompany($this->companyId)->where('is_active', true)->whereKey($value)->exists();

        if (! $exists) {
            $fail('Choose an active person in your company.');
        }
    }
}
