<?php

use App\Models\Role;
use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->company = companyWithRoles();
    $this->director = memberOf($this->company, 'Director');
});

test('a company can make its own role from abilities', function () {
    $this->actingAs($this->director)
        ->post(route('roles.store'), [
            'name' => 'Site Supervisor',
            'description' => 'Checks site stores',
            'abilities' => ['dashboard.view', 'projects.view', 'sites.view'],
        ])
        ->assertRedirect(route('users.index'));

    $role = Role::query()->acrossAllCompanies()->where('name', 'Site Supervisor')->sole();

    expect($role)
        ->company_id->toBe($this->company->id)
        ->is_system->toBeFalse()
        ->and($role->permissions()->pluck('name')->sort()->values()->all())->toBe(['dashboard.view', 'projects.view', 'sites.view']);
});

test('editing a role\'s abilities applies from the next request', function () {
    $siteManager = roleNamed($this->company, 'Site Manager');
    $person = memberOf($this->company, 'Site Manager');
    expect(Gate::forUser($person)->allows('budgets.propose'))->toBeFalse();

    $this->actingAs($this->director)
        ->put(route('roles.update', $siteManager), [
            'name' => 'Site Manager',
            'abilities' => [...$siteManager->permissions()->pluck('name')->all(), 'budgets.propose'],
        ])
        ->assertSessionHasNoErrors();

    expect(Gate::forUser($person->refresh())->allows('budgets.propose'))->toBeTrue();
});

test('nobody gives an ability they don\'t hold', function () {
    $admin = memberOf($this->company, 'Administrator');

    $this->actingAs($admin)
        ->post(route('roles.store'), ['name' => 'Payer', 'abilities' => ['payments.record']])
        ->assertSessionHasErrors('abilities');

    expect(Role::query()->acrossAllCompanies()->where('name', 'Payer')->exists())->toBeFalse();
});

test('abilities a role already has may stay when someone without them edits it', function () {
    $admin = memberOf($this->company, 'Administrator');
    $role = Role::factory()->withAbilities(['payments.record', 'users.view'])->create(['company_id' => $this->company->id, 'name' => 'Cashier']);

    $this->actingAs($admin)
        ->put(route('roles.update', $role), ['name' => 'Site Cashier', 'abilities' => ['payments.record']])
        ->assertSessionHasNoErrors();

    expect($role->refresh()->name)->toBe('Site Cashier');
});

test('the Director role can\'t be edited down, and a system role keeps its name', function () {
    $director = roleNamed($this->company, 'Director');
    $finance = roleNamed($this->company, 'Finance Manager');

    $this->actingAs($this->director)
        ->put(route('roles.update', $director), ['name' => 'Director', 'abilities' => ['dashboard.view']])
        ->assertSessionHasErrors('abilities');

    $this->actingAs($this->director)
        ->put(route('roles.update', $finance), ['name' => 'Money', 'abilities' => []])
        ->assertSessionHasErrors('name');
});

test('a role can be deleted only when it is the company\'s own and nobody holds or is invited into it', function () {
    $custom = Role::factory()->create(['company_id' => $this->company->id, 'name' => 'Storeman']);
    $held = Role::factory()->create(['company_id' => $this->company->id, 'name' => 'Clerk']);
    User::factory()->create(['company_id' => $this->company->id, 'role_id' => $held->id]);
    $invited = Role::factory()->create(['company_id' => $this->company->id, 'name' => 'Driver']);
    UserInvitation::factory()->create(['company_id' => $this->company->id, 'role_id' => $invited->id, 'invited_by' => $this->director->id]);

    $this->actingAs($this->director)->delete(route('roles.destroy', roleNamed($this->company, 'Auditor')))->assertSessionHasErrors('role');
    $this->actingAs($this->director)->delete(route('roles.destroy', $held))->assertSessionHasErrors('role');
    $this->actingAs($this->director)->delete(route('roles.destroy', $invited))->assertSessionHasErrors('role');
    $this->actingAs($this->director)->delete(route('roles.destroy', $custom))->assertRedirect(route('users.index'));

    expect(Role::query()->acrossAllCompanies()->whereKey($custom->id)->exists())->toBeFalse()
        ->and(Role::query()->acrossAllCompanies()->whereKey($held->id)->exists())->toBeTrue();
});

test('the editor shows which abilities the editor may give', function () {
    $admin = memberOf($this->company, 'Administrator');

    $this->actingAs($admin)
        ->get(route('roles.edit', roleNamed($this->company, 'Site Manager')))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('company/RoleForm')
            ->where('modules.0.abilities.0.name', 'dashboard.view')
            ->where('modules.0.abilities.0.held', true)
            ->where('modules.1.abilities.0.name', 'projects.view')
            ->where('modules.1.abilities.0.held', false)
            ->where('modules.4.pending', 'Financial requests'));
});

test('roles need roles.manage, and another company\'s roles are not found', function () {
    $this->actingAs(memberOf($this->company, 'Finance Manager'))->get(route('roles.create'))->assertForbidden();
    $this->actingAs($this->director)->get(route('roles.edit', roleNamed(companyWithRoles(), 'Site Manager')))->assertNotFound();
});
