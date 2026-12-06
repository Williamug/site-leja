<?php

namespace App\Services\Onboarding;

use App\Models\Company;
use App\Models\PaymentMethod;
use App\Models\Scopes\CompanyContext;

/**
 * Gives a company the payment methods in the design (CompanySettings), each
 * with the reference it asks for.
 *
 * Idempotent: methods are matched by name, and an existing one is never
 * changed, so a company's own edits survive a re-run.
 */
class PaymentMethodProvisioningService
{
    /**
     * Name, and the reference a payment by it asks for.
     *
     * @var array<int, array{0: string, 1: string}>
     */
    public const DEFAULTS = [
        ['MTN Mobile Money', 'Transaction ID'],
        ['Airtel Money', 'Transaction ID'],
        ['Bank transfer (EFT / RTGS)', 'Bank reference'],
        ['Cheque', 'Cheque number'],
        ['Cash', 'Voucher number'],
    ];

    public function provision(Company $company): void
    {
        CompanyContext::runFor($company->id, function (): void {
            foreach (self::DEFAULTS as $index => [$name, $referenceLabel]) {
                PaymentMethod::query()->firstOrCreate(
                    ['name' => $name],
                    ['reference_label' => $referenceLabel, 'sort_order' => $index + 1],
                );
            }
        });
    }
}
