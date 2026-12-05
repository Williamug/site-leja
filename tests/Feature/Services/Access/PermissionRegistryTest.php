<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Access\RoleProvisioningService;
use Illuminate\Support\Facades\Gate;

test('grants the abilities held by the user\'s role', function () {
    $user = User::factory()->withAbilities(['requests.create'])->create();

    expect(Gate::forUser($user)->allows('requests.create'))->toBeTrue();
});

test('denies abilities the role does not hold', function () {
    $user = User::factory()->withAbilities(['requests.create'])->create();

    expect(Gate::forUser($user)->allows('requests.approve'))->toBeFalse();
});

test('denies everything to a user without a role', function () {
    $user = User::factory()->create();

    expect(Gate::forUser($user)->allows('dashboard.view'))->toBeFalse();
});

test('denies everything to a deactivated user', function () {
    $user = User::factory()->withAbilities(['requests.create'])->inactive()->create();

    expect(Gate::forUser($user)->allows('requests.create'))->toBeFalse();
});

test('denies everything when the role is switched off', function () {
    $user = User::factory()->withAbilities(['requests.create'])->create();
    $user->role->update(['is_active' => false]);

    expect(Gate::forUser($user)->allows('requests.create'))->toBeFalse();
});

test('grants nothing through a role belonging to another company', function () {
    $foreignRole = Role::factory()->withAbilities(['payments.record'])->create();
    $user = User::factory()->create(['role_id' => $foreignRole->id]);

    expect(Gate::forUser($user)->allows('payments.record'))->toBeFalse();
});

test('grants nothing to a platform administrator', function () {
    $admin = User::factory()->platformAdmin()->create();

    expect(Gate::forUser($admin)->allows('requests.approve-director'))->toBeFalse();
});

test('a permission removed from a role stops applying immediately', function () {
    $user = User::factory()->withAbilities(['payments.record'])->create();
    expect(Gate::forUser($user)->allows('payments.record'))->toBeTrue();

    $user->role->permissions()->detach(Permission::query()->where('name', 'payments.record')->value('id'));
    $user->role->touch();

    expect(Gate::forUser($user)->allows('payments.record'))->toBeFalse();
});

test('a change of role applies immediately', function () {
    $user = User::factory()->withAbilities(['payments.record'])->create();
    expect(Gate::forUser($user)->allows('payments.record'))->toBeTrue();

    $user->role_id = Role::factory()->for($user->company)->withAbilities(['payments.view'])->create()->id;
    $user->save();

    expect(Gate::forUser($user->fresh())->allows('payments.record'))->toBeFalse();
});

test('deactivating a user applies immediately', function () {
    $user = User::factory()->withAbilities(['payments.record'])->create();
    expect(Gate::forUser($user)->allows('payments.record'))->toBeTrue();

    $user->is_active = false;
    $user->save();

    expect(Gate::forUser($user->fresh())->allows('payments.record'))->toBeFalse();
});

test('reprovisioning system roles applies immediately', function () {
    $user = User::factory()->withSystemRole('Site Manager')->create();
    $user->role->permissions()->sync(Permission::query()->where('name', 'payments.record')->pluck('id'));

    expect(Gate::forUser($user)->allows('payments.record'))->toBeTrue();

    app(RoleProvisioningService::class)->provisionSystemRoles($user->company);

    expect(Gate::forUser($user)->allows('payments.record'))->toBeFalse();
});
