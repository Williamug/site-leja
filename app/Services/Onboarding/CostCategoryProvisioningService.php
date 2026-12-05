<?php

namespace App\Services\Onboarding;

use App\Models\Company;
use App\Models\CostCategory;
use App\Models\Scopes\CompanyContext;

/**
 * Gives a company its starting cost categories: the PRD §5.4 list, plus the
 * system category for written-off advances (D6).
 *
 * Idempotent: categories are matched by code, and an existing one is never
 * renamed, so a company's own changes survive a re-run.
 */
class CostCategoryProvisioningService
{
    /**
     * @var array<string, string>
     */
    public const DEFAULTS = [
        'MAT' => 'Cement & construction materials',
        'STL' => 'Steel & reinforcement',
        'LAB' => 'Labour',
        'TRN' => 'Transportation',
        'EQP' => 'Equipment hire',
        'SUB' => 'Subcontractors',
        'FUL' => 'Fuel',
        'ADM' => 'Site administration',
        'PRO' => 'Professional services',
        'MSC' => 'Miscellaneous',
    ];

    public function provision(Company $company): void
    {
        CompanyContext::runFor($company->id, function (): void {
            $sortOrder = 0;

            foreach (self::DEFAULTS as $code => $name) {
                $sortOrder += 10;

                CostCategory::query()->firstOrCreate(['code' => $code], ['name' => $name, 'sort_order' => $sortOrder]);
            }

            $writtenOff = CostCategory::query()->firstOrNew(['code' => CostCategory::WRITTEN_OFF_ADVANCES]);

            if (! $writtenOff->exists) {
                $writtenOff->forceFill([
                    'name' => 'Written-off advances',
                    'is_system' => true,
                    'sort_order' => 1000,
                ])->save();
            }
        });
    }
}
