<?php

namespace App\Services\Onboarding;

use App\Models\Company;
use App\Models\Scopes\CompanyContext;
use App\Services\Access\RoleProvisioningService;
use App\Services\Approvals\ApprovalRuleService;
use Illuminate\Support\Facades\DB;

/**
 * Creates a customer company with everything it needs to start working.
 *
 * Companies are created by a platform administrator; there is no self-service
 * signup (D7). Later modules add their own defaults here.
 */
class CompanyProvisioningService
{
    public function __construct(
        private RoleProvisioningService $roles,
        private CostCategoryProvisioningService $costCategories,
        private ApprovalRuleService $approvalRules,
        private PaymentMethodProvisioningService $paymentMethods,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Company
    {
        return DB::transaction(function () use ($attributes): Company {
            $company = Company::query()->create($attributes);

            // A platform administrator has no company of their own, so the new
            // company is put in scope explicitly for everything provisioned
            // into it, including the audit entries those writes produce.
            CompanyContext::runFor($company->id, fn () => $this->roles->provisionSystemRoles($company));
            $this->costCategories->provision($company);
            CompanyContext::runFor($company->id, fn () => $this->approvalRules->provisionDefaults($company));
            $this->paymentMethods->provision($company);

            return $company;
        });
    }
}
