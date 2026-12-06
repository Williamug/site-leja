<?php

namespace App\Rules;

use App\Support\UgandaPhone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * A Ugandan phone number in any common written form (UgandaPhone).
 */
class UgandaPhoneNumber implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || UgandaPhone::normalise($value) === null) {
            $fail('Enter a Ugandan phone number, for example 0772 418 230.');
        }
    }
}
