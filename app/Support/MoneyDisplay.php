<?php

namespace App\Support;

use App\Models\Company;

/**
 * How a company shows amounts (design: CompanySettings): whole shillings or
 * two decimal places, and negatives in brackets or with a minus sign. Amounts
 * are always stored and calculated to two places; this changes only how they
 * read.
 *
 * Bound per request by ApplyCompanyPreferences. Without a company in scope
 * (console, queue, tests of Money itself) the design's defaults apply.
 */
final readonly class MoneyDisplay
{
    public function __construct(
        public bool $decimals = false,
        public bool $brackets = true,
    ) {}

    public static function forCompany(?Company $company): self
    {
        return $company === null
            ? new self
            : new self($company->show_decimals, $company->negative_in_brackets);
    }

    public static function current(): self
    {
        return app()->bound(self::class) ? app(self::class) : new self;
    }
}
