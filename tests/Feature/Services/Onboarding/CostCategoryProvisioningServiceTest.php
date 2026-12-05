<?php

use App\Models\Company;
use App\Models\CostCategory;
use App\Services\Onboarding\CompanyProvisioningService;
use App\Services\Onboarding\CostCategoryProvisioningService;

test('a new company starts with the standard categories and the written-off advances category', function () {
    $company = app(CompanyProvisioningService::class)->create(['name' => 'Nile Crest Builders']);

    $categories = CostCategory::query()->acrossAllCompanies()->where('company_id', $company->id)->ordered()->get();

    expect($categories)->toHaveCount(11)
        ->and($categories->first()->name)->toBe('Cement & construction materials')
        ->and($categories->last()->code)->toBe('WOA')
        ->and($categories->last()->is_system)->toBeTrue()
        ->and($categories->where('is_system', true))->toHaveCount(1);
});

test('provisioning again keeps the company\'s own changes and adds nothing twice', function () {
    $company = Company::factory()->create();
    $service = app(CostCategoryProvisioningService::class);
    $service->provision($company);

    CostCategory::query()->acrossAllCompanies()->where('company_id', $company->id)->where('code', 'LAB')
        ->first()->update(['name' => 'Casual labour']);

    $service->provision($company);

    $categories = CostCategory::query()->acrossAllCompanies()->where('company_id', $company->id);

    expect($categories->count())->toBe(11)
        ->and($categories->where('code', 'LAB')->value('name'))->toBe('Casual labour');
});
