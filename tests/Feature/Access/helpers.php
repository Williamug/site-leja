<?php

use App\Models\Company;
use App\Models\Role;
use App\Models\Scopes\CompanyContext;
use App\Models\User;
use App\Services\Access\RoleProvisioningService;

/**
 * A company with the catalogue's system roles, as onboarding leaves it.
 */
function companyWithRoles(): Company
{
    $company = Company::factory()->create();
    CompanyContext::runFor($company->id, fn () => app(RoleProvisioningService::class)->provisionSystemRoles($company));

    return $company;
}

function roleNamed(Company $company, string $name): Role
{
    return Role::query()->acrossAllCompanies()->where('company_id', $company->id)->where('name', $name)->sole();
}

/**
 * A user of the company holding one of its roles.
 *
 * @param  array<string, mixed>  $attributes
 */
function memberOf(Company $company, string $role, array $attributes = []): User
{
    return User::factory()->create([
        'company_id' => $company->id,
        'role_id' => roleNamed($company, $role)->id,
        ...$attributes,
    ]);
}
