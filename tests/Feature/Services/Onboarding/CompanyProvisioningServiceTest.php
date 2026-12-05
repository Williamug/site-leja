<?php

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Services\Onboarding\CompanyProvisioningService;
use App\Support\PermissionCatalogue;

test('creates a company with its system roles', function () {
    $company = app(CompanyProvisioningService::class)->create(['name' => 'Kira Construction']);

    expect(Role::query()->acrossAllCompanies()->where('company_id', $company->id)->pluck('name')->sort()->values()->all())
        ->toEqual(collect(array_keys(PermissionCatalogue::systemRoles()))->sort()->values()->all());
});

test('files the audit entries for a provisioned company under that company', function () {
    $this->actingAs(User::factory()->platformAdmin()->create());
    $lastEntryBefore = (int) AuditLog::query()->acrossAllCompanies()->max('id');

    $company = app(CompanyProvisioningService::class)->create(['name' => 'Kira Construction']);

    $companies = AuditLog::query()->acrossAllCompanies()->where('id', '>', $lastEntryBefore)->pluck('company_id');

    expect($companies)->not->toBeEmpty()
        ->and($companies->unique()->values()->all())->toBe([$company->id]);
});
