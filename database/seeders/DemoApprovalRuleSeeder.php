<?php

namespace Database\Seeders;

use App\Enums\OverdueAdvancePolicy;
use App\Models\Company;
use App\Models\Scopes\CompanyContext;
use App\Models\User;
use App\Services\Approvals\ApprovalRuleService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

/**
 * Every company starts with the D4 tiers (CompanyProvisioningService). Nile
 * Crest's Director has since tightened the budget alert to 85% and set a
 * three-day reminder, as on the design's change history.
 *
 * Runs after DemoCompanySeeder.
 */
class DemoApprovalRuleSeeder extends Seeder
{
    public function __construct(private ApprovalRuleService $rules) {}

    public function run(): void
    {
        $company = Company::query()->where('name', DemoCompanySeeder::MAIN_COMPANY)->firstOrFail();
        $director = User::query()->where('email', 'director@example.com')->firstOrFail();

        Auth::setUser($director);

        CompanyContext::runFor($company->id, function () use ($company): void {
            $this->rules->save($company, ApprovalRuleService::defaults(), [
                'budget_alert_percent' => '85',
                'accountability_days' => 7,
                'accountability_reminder_days' => 3,
                'overdue_advance_policy' => OverdueAdvancePolicy::Warn,
            ]);
        });

        Auth::forgetUser();
    }
}
