<?php

use App\Enums\ContractType;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\ProjectGuarantee;
use App\Models\Site;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array<string, mixed>
 */
function validProject(array $overrides = []): array
{
    return [
        'name' => 'Kira Heights Apartments — Block B',
        'client_name' => 'Kira Housing Co-operative Society',
        'location' => 'Kira Municipality, Wakiso',
        'contract_value' => '5350000000',
        'start_date' => '2026-03-03',
        'expected_completion_date' => '2027-06-30',
        'status' => 'planning',
        'contract_value_includes_vat' => '1',
        ...$overrides,
    ];
}

test('the project list shows only projects the user may see', function () {
    $manager = User::factory()->withAbilities(['projects.view'])->create();
    $mine = Project::factory()->managedBy($manager)->create();
    Project::factory()->forCompanyOf($manager)->create();

    $this->actingAs($manager)
        ->get(route('projects.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/Index')
            ->has('projects.data', 1)
            ->where('projects.data.0.reference', $mine->reference)
            ->where('can.create', false));
});

test('the project list can be filtered by status and searched', function () {
    $director = User::factory()->withAbilities(['projects.view', 'projects.view-all'])->create();
    Project::factory()->forCompanyOf($director)->create(['name' => 'Ntinda Warehouse', 'status' => ProjectStatus::Active]);
    Project::factory()->forCompanyOf($director)->create(['name' => 'Ntinda School', 'status' => ProjectStatus::OnHold]);
    Project::factory()->forCompanyOf($director)->create(['name' => 'Entebbe Road', 'status' => ProjectStatus::Active]);

    $this->actingAs($director)
        ->get(route('projects.index', ['status' => 'active', 'search' => 'Ntinda']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('projects.data', 1)
            ->where('projects.data.0.name', 'Ntinda Warehouse'));
});

test('the project list is refused without projects.view', function () {
    $this->actingAs(User::factory()->withAbilities(['dashboard.view'])->create())
        ->get(route('projects.index'))
        ->assertForbidden();
});

test('a project is created with the next reference and its creator', function () {
    $director = User::factory()->withAbilities(['projects.view', 'projects.create'])->create();
    $manager = User::factory()->create(['company_id' => $director->company_id]);

    $this->actingAs($director)
        ->post(route('projects.store'), validProject(['project_manager_id' => $manager->id]))
        ->assertSessionHasNoErrors();

    $this->actingAs($director)
        ->post(route('projects.store'), validProject(['name' => 'Second project']))
        ->assertSessionHasNoErrors();

    $projects = Project::query()->orderBy('id')->get();

    expect($projects->pluck('reference')->all())->toBe(['PRJ-0001', 'PRJ-0002'])
        ->and($projects[0]->created_by)->toBe($director->id)
        ->and($projects[0]->company_id)->toBe($director->company_id)
        ->and($projects[0]->project_manager_id)->toBe($manager->id)
        ->and($projects[0]->contract_value)->toBe('5350000000.00')
        ->and($projects[0]->status)->toBe(ProjectStatus::Planning);
});

test('creating a project requires projects.create', function () {
    $this->actingAs(User::factory()->withAbilities(['projects.view'])->create())
        ->post(route('projects.store'), validProject())
        ->assertForbidden();

    expect(Project::query()->count())->toBe(0);
});

test('a project manager must be an active person in the same company', function (Closure $makeManager) {
    $director = User::factory()->withAbilities(['projects.create'])->create();

    $this->actingAs($director)
        ->post(route('projects.store'), validProject(['project_manager_id' => $makeManager($director)->id]))
        ->assertSessionHasErrors('project_manager_id');
})->with([
    'from another company' => [fn (User $director) => User::factory()->create()],
    'switched off' => [fn (User $director) => User::factory()->inactive()->create(['company_id' => $director->company_id])],
]);

test('project details are validated', function (array $overrides, string $field) {
    $this->actingAs(User::factory()->withAbilities(['projects.create'])->create())
        ->post(route('projects.store'), validProject($overrides))
        ->assertSessionHasErrors($field);
})->with([
    'missing name' => [['name' => ''], 'name'],
    'contract value with three decimals' => [['contract_value' => '100.555'], 'contract_value'],
    'contract value in exponent form' => [['contract_value' => '5e9'], 'contract_value'],
    'negative contract value' => [['contract_value' => '-1'], 'contract_value'],
    'completion before start' => [['expected_completion_date' => '2026-01-01'], 'expected_completion_date'],
    'unknown status' => [['status' => 'finished'], 'status'],
    'retention above 100%' => [['retention_percent' => '101'], 'retention_percent'],
    'unknown contract type' => [['contract_type' => 'turnkey'], 'contract_type'],
    'revised completion before start' => [['revised_completion_date' => '2026-01-01'], 'revised_completion_date'],
    'handover in the future' => [['actual_completion_date' => '2099-01-01'], 'actual_completion_date'],
    'advance payment with three decimals' => [['advance_payment_amount' => '1.555'], 'advance_payment_amount'],
]);

test('contract terms are saved and the defects liability end is worked out', function () {
    $this->travelTo('2027-08-15');
    $director = User::factory()->withAbilities(['projects.view', 'projects.view-all', 'projects.create'])->create();

    $this->actingAs($director)
        ->post(route('projects.store'), validProject([
            'contract_number' => 'KHCS/WRKS/2026/004',
            'contract_type' => 'measured',
            'contract_value_includes_vat' => '0',
            'retention_percent' => '10',
            'defects_liability_months' => '12',
            'advance_payment_amount' => '535000000',
            'advance_recovery_percent' => '20',
            'revised_completion_date' => '2027-07-31',
            'actual_completion_date' => '2027-07-31',
        ]))
        ->assertSessionHasNoErrors();

    $project = Project::query()->sole();

    expect($project)
        ->contract_type->toBe(ContractType::Measured)
        ->contract_value_includes_vat->toBeFalse()
        ->retention_percent->toBe('10.00')
        ->advance_payment_amount->toBe('535000000.00')
        ->and($project->targetCompletionDate()->toDateString())->toBe('2027-07-31')
        ->and($project->defectsLiabilityEndsOn()->toDateString())->toBe('2028-07-31');

    $this->actingAs($director)
        ->get(route('projects.contract', $project))
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/Contract')
            ->where('details.contract_type', 'Measured (bill of quantities)')
            ->where('details.advance_payment.formatted', '535,000,000')
            ->where('details.defects_liability_ends_on', '31 Jul 2028'));
});

test('the overview shows the header strip and the sites the user may see', function () {
    $manager = User::factory()->withAbilities(['projects.view'])->create();
    $project = Project::factory()->managedBy($manager)->create(['contract_value' => '5350000000', 'status' => ProjectStatus::Active]);
    Site::factory()->create(['project_id' => $project->id, 'code' => 'B1', 'name' => 'Main block']);

    $this->actingAs($manager)
        ->get(route('projects.show', $project))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/Show')
            ->where('project.reference', $project->reference)
            ->where('project.status.tone', 'green')
            ->where('project.contract_value.formatted', '5,350,000,000')
            ->where('project.project_manager', $manager->name)
            ->where('project.can.edit', false)
            ->where('sites.0.label', 'B1 · Main block'));
});

test('the site switcher narrows the overview to one site', function () {
    $director = User::factory()->withAbilities(['projects.view', 'projects.view-all'])->create();
    $project = Project::factory()->forCompanyOf($director)->create();
    $chosen = Site::factory()->create(['project_id' => $project->id]);
    Site::factory()->create(['project_id' => $project->id]);

    $this->actingAs($director)
        ->get(route('projects.show', [$project, 'site' => $chosen->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('siteOptions', 2)
            ->where('selectedSiteId', $chosen->id)
            ->has('sites', 1)
            ->where('sites.0.id', $chosen->id));
});

test('the contract tab counts guarantees needing renewal', function () {
    $director = User::factory()->withAbilities(['projects.view', 'projects.view-all'])->create();
    $project = Project::factory()->forCompanyOf($director)->create();
    ProjectGuarantee::factory()->expiringIn(10)->create(['project_id' => $project->id]);
    ProjectGuarantee::factory()->expiringIn(200)->create(['project_id' => $project->id]);

    $this->actingAs($director)
        ->get(route('projects.contract', $project))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/Contract')
            ->where('project.guarantees_needing_attention', 1)
            ->has('guarantees', 2));
});

test('a project the user may not see is refused', function () {
    $user = User::factory()->withAbilities(['projects.view', 'projects.edit'])->create();
    $project = Project::factory()->forCompanyOf($user)->create();

    $this->actingAs($user)->get(route('projects.show', $project))->assertForbidden();
    $this->actingAs($user)->get(route('projects.sites.index', $project))->assertForbidden();
    $this->actingAs($user)->get(route('projects.contract', $project))->assertForbidden();
    $this->actingAs($user)->get(route('projects.edit', $project))->assertForbidden();
    $this->actingAs($user)->put(route('projects.update', $project), validProject())->assertForbidden();
});

test('another company\'s project is not found', function () {
    $director = User::factory()->withAbilities(['projects.view', 'projects.view-all', 'projects.edit'])->create();
    $project = Project::factory()->create();

    $this->actingAs($director)->get(route('projects.show', $project))->assertNotFound();
    $this->actingAs($director)->put(route('projects.update', $project), validProject())->assertNotFound();
});

test('a project is updated by someone who may edit it', function () {
    $manager = User::factory()->withAbilities(['projects.view', 'projects.edit'])->create();
    $project = Project::factory()->managedBy($manager)->create();

    $this->actingAs($manager)
        ->put(route('projects.update', $project), validProject([
            'name' => 'Renamed',
            'status' => 'on_hold',
            'project_manager_id' => $manager->id,
        ]))
        ->assertRedirect(route('projects.contract', $project));

    expect($project->refresh())
        ->name->toBe('Renamed')
        ->status->toBe(ProjectStatus::OnHold)
        ->reference->not->toBe('');
});

test('the reference cannot be changed by an update', function () {
    $director = User::factory()->withAbilities(['projects.view', 'projects.view-all', 'projects.edit'])->create();
    $project = Project::factory()->forCompanyOf($director)->create(['reference' => 'PRJ-0007']);

    $this->actingAs($director)->put(route('projects.update', $project), validProject(['reference' => 'PRJ-9999']));

    expect($project->refresh()->reference)->toBe('PRJ-0007');
});
