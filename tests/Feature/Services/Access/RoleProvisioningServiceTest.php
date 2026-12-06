<?php

use App\Models\Company;
use App\Models\Permission;
use App\Models\Role;
use App\Services\Access\RoleProvisioningService;
use App\Support\PermissionCatalogue;

test('writes one permission row per catalogue ability', function () {
    app(RoleProvisioningService::class)->syncPermissions();

    expect(Permission::query()->orderBy('id')->pluck('name')->all())->toBe(PermissionCatalogue::names());
});

test('removes permission rows that are no longer in the catalogue', function () {
    Permission::query()->create(['name' => 'retired.view', 'module' => 'retired', 'verb' => 'view']);

    app(RoleProvisioningService::class)->syncPermissions();

    expect(Permission::query()->where('name', 'retired.view')->exists())->toBeFalse();
});

test('creates each system role with exactly its catalogue abilities', function () {
    $company = Company::factory()->create();

    app(RoleProvisioningService::class)->provisionSystemRoles($company);

    $granted = Role::query()->acrossAllCompanies()
        ->where('company_id', $company->id)
        ->with('permissions')
        ->get()
        ->mapWithKeys(fn (Role $role) => [$role->name => $role->permissions->pluck('name')->sort()->values()->all()])
        ->all();

    $expected = collect(PermissionCatalogue::systemRoles())
        ->map(fn (array $definition) => collect($definition['abilities'])->sort()->values()->all())
        ->all();

    expect($granted)->toEqual($expected);
});

test('is safe to run again without duplicating roles', function () {
    $company = Company::factory()->create();
    $service = app(RoleProvisioningService::class);

    $service->provisionSystemRoles($company);
    $service->provisionSystemRoles($company);

    expect(Role::query()->acrossAllCompanies()->where('company_id', $company->id)->count())
        ->toBe(count(PermissionCatalogue::systemRoles()));
});

test('leaves roles the company created itself untouched', function () {
    $company = Company::factory()->create();
    $custom = Role::factory()->for($company)->withAbilities(['reports.view'])->create(['name' => 'Quantity Surveyor']);

    app(RoleProvisioningService::class)->provisionSystemRoles($company);

    expect($custom->permissions()->pluck('name')->all())->toBe(['reports.view']);
});

test('every system role grants only declared abilities', function () {
    $undeclared = collect(PermissionCatalogue::systemRoles())
        ->flatMap(fn (array $definition) => $definition['abilities'])
        ->reject(fn (string $ability) => PermissionCatalogue::has($ability))
        ->values()
        ->all();

    expect($undeclared)->toBe([]);
});

test('the administrator holds no approval, payment or review ability', function () {
    $abilities = PermissionCatalogue::systemRoles()['Administrator']['abilities'];

    expect($abilities)->each->not->toStartWith('requests.')
        ->and($abilities)->each->not->toStartWith('payments.')
        ->and($abilities)->each->not->toStartWith('advances.')
        ->and($abilities)->each->not->toStartWith('budgets.');
});

test('the auditor holds no ability that changes records', function () {
    $abilities = PermissionCatalogue::systemRoles()['Auditor']['abilities'];

    $changing = array_values(array_diff($abilities, ['projects.view-all', 'reports.export']));

    expect($changing)->each->toEndWith('.view');
});

test('running again leaves a system role as the company edited it', function () {
    $company = Company::factory()->create();
    $service = app(RoleProvisioningService::class);
    $service->provisionSystemRoles($company);
    $siteManager = Role::query()->acrossAllCompanies()->where('company_id', $company->id)->where('name', 'Site Manager')->sole();
    $siteManager->permissions()->sync(Permission::query()->where('name', 'dashboard.view')->pluck('id'));

    $service->provisionSystemRoles($company);

    expect($siteManager->permissions()->pluck('name')->all())->toBe(['dashboard.view']);
});

test('the Director role grants everything', function () {
    $company = Company::factory()->create();

    app(RoleProvisioningService::class)->provisionSystemRoles($company);

    expect(Role::query()->acrossAllCompanies()->where('company_id', $company->id)->where('grants_everything', true)->pluck('name')->all())
        ->toBe(['Director']);
});
