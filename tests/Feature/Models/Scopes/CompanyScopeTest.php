<?php

use App\Models\Company;
use App\Models\Role;
use App\Models\Scopes\CompanyContext;
use App\Models\User;

test('a user only sees records of their own company', function () {
    $user = User::factory()->create();
    $ownRole = Role::factory()->for($user->company)->create();
    Role::factory()->create();

    $this->actingAs($user);

    expect(Role::query()->pluck('id')->all())->toBe([$ownRole->id]);
});

test('a record of another company cannot be found by id', function () {
    $user = User::factory()->create();
    $otherRole = Role::factory()->create();

    $this->actingAs($user);

    expect(Role::query()->find($otherRole->id))->toBeNull();
});

test('stamps the company in scope on records created without one', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $role = Role::query()->create(['name' => 'Quantity Surveyor']);

    expect($role->company_id)->toBe($user->company_id);
});

test('a signed-in user without a company sees no tenant records', function () {
    Role::factory()->count(2)->create();

    $this->actingAs(User::factory()->platformAdmin()->create());

    expect(Role::query()->count())->toBe(0);
});

test('runFor scopes to the given company and restores the previous context', function () {
    $company = Company::factory()->create();
    $role = Role::factory()->for($company)->create();
    Role::factory()->create();

    $visible = CompanyContext::runFor($company->id, fn () => Role::query()->pluck('id')->all());

    expect($visible)->toBe([$role->id])
        ->and(CompanyContext::id())->toBeNull();
});

test('runFor restores the previous context when the callback throws', function () {
    $company = Company::factory()->create();

    try {
        CompanyContext::runFor($company->id, fn () => throw new RuntimeException('failed'));
    } catch (RuntimeException) {
    }

    expect(CompanyContext::id())->toBeNull();
});
