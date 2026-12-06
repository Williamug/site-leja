<?php

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\Scopes\CompanyContext;
use App\Models\User;
use App\Support\PermissionCatalogue;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->company = companyWithRoles();
    $this->director = memberOf($this->company, 'Director', ['name' => 'Grace Namuli']);
});

test('the Users page lists people, their role, access and status', function () {
    $project = Project::factory()->create(['company_id' => $this->company->id, 'name' => 'Kira Heights', 'created_by' => $this->director->id]);
    $site = memberOf($this->company, 'Site Manager', ['name' => 'Joseph Okello']);
    ProjectAssignment::factory()->create(['project_id' => $project->id, 'user_id' => $site->id, 'assigned_by' => $this->director->id]);
    memberOf($this->company, 'Finance Manager', ['is_active' => false]);
    memberOf(companyWithRoles(), 'Director', ['name' => 'Someone Else']);

    $this->actingAs($this->director)
        ->get(route('users.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('access/Users')
            ->has('people', 3)
            ->where('summary.active', 2)
            ->where('people.0.name', 'Grace Namuli')
            ->where('people.0.access', 'All projects')
            ->where('people.0.is_self', true)
            ->where('people.1.name', 'Joseph Okello')
            ->where('people.1.access', 'Kira Heights')
            ->where('people.2.is_active', false)
            ->missing('matrix'));
});

test('a role and projects can be changed, and assignments follow exactly', function () {
    [$first, $second] = Project::factory()->count(2)->create(['company_id' => $this->company->id]);
    $person = memberOf($this->company, 'Site Manager');
    ProjectAssignment::factory()->create(['project_id' => $first->id, 'user_id' => $person->id, 'assigned_by' => $this->director->id]);

    $this->actingAs($this->director)
        ->put(route('users.update', $person), [
            'role_id' => roleNamed($this->company, 'Project Manager')->id,
            'phone' => '0772 418 230',
            'job_title' => 'Project Manager',
            'assignments' => [['project_id' => $second->id, 'site_id' => null]],
        ])
        ->assertSessionHasNoErrors();

    expect($person->refresh())
        ->role_id->toBe(roleNamed($this->company, 'Project Manager')->id)
        ->phone->toBe('+256772418230')
        ->and(ProjectAssignment::query()->acrossAllCompanies()->where('user_id', $person->id)->pluck('project_id')->all())->toBe([$second->id]);
});

test('nobody changes their own role or switches themselves off', function () {
    $this->actingAs($this->director)
        ->put(route('users.update', $this->director), ['role_id' => roleNamed($this->company, 'Site Manager')->id])
        ->assertSessionHasErrors('role_id');

    $this->actingAs($this->director)
        ->post(route('users.deactivate', $this->director))
        ->assertSessionHasErrors('user');

    expect($this->director->refresh())->is_active->toBeTrue();
});

test('one Director may move or switch off another, leaving at least one', function () {
    $other = memberOf($this->company, 'Director');

    $this->actingAs($other)
        ->put(route('users.update', $this->director), ['role_id' => roleNamed($this->company, 'Auditor')->id])
        ->assertSessionHasNoErrors();

    // The one left can't remove themselves, so the company keeps a Director.
    $this->actingAs($other)->post(route('users.deactivate', $other))->assertSessionHasErrors('user');
    $this->actingAs($other)
        ->put(route('users.update', $other), ['role_id' => roleNamed($this->company, 'Auditor')->id])
        ->assertSessionHasErrors('role_id');

    expect($other->refresh())->is_active->toBeTrue()
        ->role_id->toBe(roleNamed($this->company, 'Director')->id);
});

test('holding every ability is not enough to manage a Director', function () {
    $manager = User::factory()->withAbilities(PermissionCatalogue::names())->create(['company_id' => $this->company->id]);

    $this->actingAs($manager)->post(route('users.deactivate', $this->director))->assertSessionHasErrors('role_id');
    $this->actingAs($manager)
        ->put(route('users.update', $this->director), ['role_id' => roleNamed($this->company, 'Auditor')->id])
        ->assertSessionHasErrors('role_id');

    expect($this->director->refresh())->is_active->toBeTrue()
        ->role_id->toBe(roleNamed($this->company, 'Director')->id);
});

test('an Administrator gives and manages business roles, but not the Director role', function () {
    $admin = memberOf($this->company, 'Administrator');
    $finance = memberOf($this->company, 'Finance Manager');
    $site = memberOf($this->company, 'Site Manager');

    $this->actingAs($admin)->post(route('users.deactivate', $finance))->assertSessionHasNoErrors();
    $this->actingAs($admin)
        ->put(route('users.update', $site), ['role_id' => roleNamed($this->company, 'Finance Manager')->id])
        ->assertSessionHasNoErrors();

    $this->actingAs($admin)->post(route('users.deactivate', $this->director))->assertSessionHasErrors('role_id');
    $this->actingAs($admin)
        ->put(route('users.update', $site), ['role_id' => roleNamed($this->company, 'Director')->id])
        ->assertSessionHasErrors('role_id');

    expect($finance->refresh()->is_active)->toBeFalse()
        ->and($site->refresh()->role_id)->toBe(roleNamed($this->company, 'Finance Manager')->id)
        ->and($this->director->refresh()->is_active)->toBeTrue();
});

test('the invite and edit dialogs offer the Director role only to a Director', function () {
    $this->actingAs(memberOf($this->company, 'Administrator'))
        ->get(route('users.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('roleOptions', fn ($options) => collect($options)->pluck('label')->contains('Finance Manager')
                && ! collect($options)->pluck('label')->contains('Director')));

    $this->actingAs($this->director)
        ->get(route('users.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('roleOptions', fn ($options) => collect($options)->pluck('label')->contains('Director')));
});

test('another company\'s people are not found', function () {
    $stranger = memberOf(companyWithRoles(), 'Site Manager');

    $this->actingAs($this->director)->put(route('users.update', $stranger), ['role_id' => roleNamed($this->company, 'Site Manager')->id])->assertNotFound();
    $this->actingAs($this->director)->post(route('users.deactivate', $stranger))->assertNotFound();
});

test('the page and its actions need their abilities', function () {
    $site = memberOf($this->company, 'Site Manager');
    $person = memberOf($this->company, 'Site Manager');

    $this->actingAs($site)->get(route('users.index'))->assertForbidden();
    $this->actingAs($site)->put(route('users.update', $person), ['role_id' => $person->role_id])->assertForbidden();
    $this->actingAs($site)->post(route('users.deactivate', $person))->assertForbidden();
});

test('a switched-off user is refused at sign-in and signed out mid-session', function () {
    $person = memberOf($this->company, 'Site Manager', ['email' => 'joseph@example.com']);

    $this->actingAs($person)->get(route('dashboard'))->assertOk();
    $this->actingAs($this->director)->post(route('users.deactivate', $person));

    $this->actingAs($person->refresh())->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();

    $this->post(route('login.store'), ['email' => 'joseph@example.com', 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('role changes and switching off are written to the audit trail by name', function () {
    $person = memberOf($this->company, 'Site Manager', ['name' => 'Joseph Okello']);

    $this->actingAs($this->director)->put(route('users.update', $person), ['role_id' => roleNamed($this->company, 'Project Manager')->id]);
    $this->actingAs($this->director)->post(route('users.deactivate', $person));
    $this->actingAs($this->director)->post(route('users.reactivate', $person));

    $entries = CompanyContext::runFor($this->company->id, fn () => AuditLog::query()->where('module', 'Users')->where('action', 'edit')->orderBy('id')->pluck('description')->all());

    expect($entries)->toBe([
        'Moved Joseph Okello from Site Manager to Project Manager.',
        'Switched off Joseph Okello.',
        'Switched Joseph Okello back on.',
    ]);
});
