<?php

use App\Enums\BudgetRevisionStatus;
use App\Models\AuditLog;
use App\Models\BudgetRevision;
use App\Models\CostCategory;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Site;
use App\Models\User;
use App\Support\AccessCache;
use Inertia\Testing\AssertableInertia as Assert;

const PROPOSER_ABILITIES = ['projects.view', 'budgets.view', 'budgets.propose'];
const DIRECTOR_ABILITIES = ['projects.view', 'projects.view-all', 'budgets.view', 'budgets.approve'];

/**
 * A project managed by a Project Manager who may propose budgets, with two
 * cost categories.
 *
 * @return array{0: User, 1: Project, 2: CostCategory, 3: CostCategory}
 */
function budgetedProject(): array
{
    $manager = User::factory()->withAbilities(PROPOSER_ABILITIES)->create();
    $project = Project::factory()->managedBy($manager)->create(['reference' => 'PRJ-0012']);
    $materials = CostCategory::factory()->create(['company_id' => $manager->company_id, 'code' => 'MAT']);
    $labour = CostCategory::factory()->create(['company_id' => $manager->company_id, 'code' => 'LAB']);

    return [$manager, $project, $materials, $labour];
}

function directorOf(User $colleague): User
{
    return User::factory()->withAbilities(DIRECTOR_ABILITIES)->create(['company_id' => $colleague->company_id]);
}

/**
 * Open a draft, give it amounts and submit it, as the given proposer.
 *
 * @param  array<int, string>  $categories  cost_category_id => amount
 * @param  array<int, string>  $sites  site_id => amount
 */
function proposeBudget(User $proposer, Project $project, array $categories, array $sites = [], ?string $reason = null): BudgetRevision
{
    test()->actingAs($proposer)->post(route('projects.budget.revisions.store', $project));
    $revision = BudgetRevision::query()->where('project_id', $project->id)->latest('id')->firstOrFail();

    test()->actingAs($proposer)
        ->put(route('projects.budget.revisions.update', [$project, $revision]), ['categories' => $categories, 'sites' => $sites])
        ->assertSessionHasNoErrors();
    test()->actingAs($proposer)
        ->post(route('projects.budget.revisions.submit', [$project, $revision]), ['reason' => $reason])
        ->assertSessionHasNoErrors();

    return $revision->refresh();
}

test('the first revision proposes the original budget and is numbered from the project', function () {
    [$manager, $project] = budgetedProject();

    $response = $this->actingAs($manager)->post(route('projects.budget.revisions.store', $project));

    $revision = BudgetRevision::query()->sole();
    $response->assertRedirect(route('projects.budget.revisions.edit', [$project, $revision]));

    expect($revision)
        ->reference->toBe('REV-0012-00')
        ->revision_number->toBe(0)
        ->status->toBe(BudgetRevisionStatus::Draft)
        ->proposed_by->toBe($manager->id)
        ->company_id->toBe($manager->company_id)
        ->and(AuditLog::query()->where('subject_type', $revision->getMorphClass())->where('subject_id', $revision->id)->count())->toBe(1);
});

test('a draft stores its non-zero lines and works out its total', function () {
    [$manager, $project, $materials, $labour] = budgetedProject();
    $site = Site::factory()->create(['project_id' => $project->id]);
    $this->actingAs($manager)->post(route('projects.budget.revisions.store', $project));
    $revision = BudgetRevision::query()->sole();

    $this->actingAs($manager)
        ->put(route('projects.budget.revisions.update', [$project, $revision]), [
            'categories' => [$materials->id => '1070000000.50', $labour->id => ''],
            'sites' => [$site->id => '800000000'],
        ])
        ->assertRedirect(route('projects.budget', $project));

    expect($revision->refresh()->total_amount)->toBe('1070000000.50')
        ->and($revision->lines()->pluck('amount', 'cost_category_id')->all())->toBe([$materials->id => '1070000000.50'])
        ->and($revision->siteAllocations()->sole()->amount)->toBe('800000000.00');
});

test('site allocations cannot add up to more than the budget', function () {
    [$manager, $project, $materials] = budgetedProject();
    $site = Site::factory()->create(['project_id' => $project->id]);
    $this->actingAs($manager)->post(route('projects.budget.revisions.store', $project));
    $revision = BudgetRevision::query()->sole();

    $this->actingAs($manager)
        ->put(route('projects.budget.revisions.update', [$project, $revision]), [
            'categories' => [$materials->id => '500000000'],
            'sites' => [$site->id => '500000001'],
        ])
        ->assertSessionHasErrors('allocations');

    expect($revision->lines()->count())->toBe(0);
});

test('a draft only takes categories people may pick and sites of its own project', function (Closure $input, string $field) {
    [$manager, $project] = budgetedProject();
    $this->actingAs($manager)->post(route('projects.budget.revisions.store', $project));
    $revision = BudgetRevision::query()->sole();

    $this->actingAs($manager)
        ->put(route('projects.budget.revisions.update', [$project, $revision]), $input($manager))
        ->assertSessionHasErrors($field);
})->with([
    'the written-off advances category' => [fn (User $manager) => [
        'categories' => [CostCategory::factory()->system()->create(['company_id' => $manager->company_id])->id => '1000'],
        'sites' => [],
    ], 'categories'],
    'another company\'s category' => [fn (User $manager) => [
        'categories' => [CostCategory::factory()->create()->id => '1000'],
        'sites' => [],
    ], 'categories'],
    'a site of another project' => [fn (User $manager) => [
        'categories' => [],
        'sites' => [Site::factory()->create(['project_id' => Project::factory()->forCompanyOf($manager)->create()->id])->id => '1000'],
    ], 'sites'],
    'an amount that is not money' => [fn (User $manager) => [
        'categories' => [CostCategory::query()->where('code', 'MAT')->value('id') => '12,5'],
        'sites' => [],
    ], 'categories.*'],
]);

test('only one revision can be in progress at a time', function () {
    [$manager, $project] = budgetedProject();

    $this->actingAs($manager)->post(route('projects.budget.revisions.store', $project));
    $this->actingAs($manager)
        ->post(route('projects.budget.revisions.store', $project))
        ->assertSessionHasErrors('revision');

    expect(BudgetRevision::query()->count())->toBe(1);
});

test('the original budget may be submitted without a reason, but must budget something', function () {
    [$manager, $project, $materials] = budgetedProject();
    $this->actingAs($manager)->post(route('projects.budget.revisions.store', $project));
    $revision = BudgetRevision::query()->sole();

    $this->actingAs($manager)
        ->post(route('projects.budget.revisions.submit', [$project, $revision]))
        ->assertSessionHasErrors('revision');

    $this->actingAs($manager)->put(route('projects.budget.revisions.update', [$project, $revision]), [
        'categories' => [$materials->id => '4000000000'],
        'sites' => [],
    ]);
    $this->actingAs($manager)
        ->post(route('projects.budget.revisions.submit', [$project, $revision]))
        ->assertSessionHasNoErrors();

    expect($revision->refresh())
        ->status->toBe(BudgetRevisionStatus::Submitted)
        ->submitted_at->not->toBeNull();
});

test('a Director approves a submitted revision and it becomes the budget in force', function () {
    [$manager, $project, $materials] = budgetedProject();
    $revision = proposeBudget($manager, $project, [$materials->id => '4000000000']);
    $director = directorOf($manager);

    $this->actingAs($director)
        ->post(route('projects.budget.revisions.approve', [$project, $revision]))
        ->assertRedirect(route('projects.budget', $project));

    expect($revision->refresh())
        ->status->toBe(BudgetRevisionStatus::Approved)
        ->decided_by->toBe($director->id)
        ->and($project->budgetInForce()->id)->toBe($revision->id)
        ->and($project->originalBudget()->id)->toBe($revision->id);
});

test('a revision starts as a copy of the budget in force and needs a reason', function () {
    [$manager, $project, $materials, $labour] = budgetedProject();
    $site = Site::factory()->create(['project_id' => $project->id]);
    $original = proposeBudget($manager, $project, [$materials->id => '1000000000', $labour->id => '500000000'], [$site->id => '1200000000']);
    $this->actingAs(directorOf($manager))->post(route('projects.budget.revisions.approve', [$project, $original]));

    $this->actingAs($manager)->post(route('projects.budget.revisions.store', $project));
    $revision = BudgetRevision::query()->latest('id')->first();

    expect($revision)
        ->reference->toBe('REV-0012-01')
        ->total_amount->toBe('1500000000.00')
        ->and($revision->lines()->pluck('amount', 'cost_category_id')->all())->toBe($original->lines()->pluck('amount', 'cost_category_id')->all())
        ->and($revision->siteAllocations()->sole()->amount)->toBe('1200000000.00');

    $this->actingAs($manager)
        ->post(route('projects.budget.revisions.submit', [$project, $revision]), ['reason' => '  '])
        ->assertSessionHasErrors('reason');
});

test('nobody decides a revision they proposed', function () {
    $proposer = User::factory()->withAbilities([...PROPOSER_ABILITIES, ...DIRECTOR_ABILITIES])->create();
    $project = Project::factory()->managedBy($proposer)->create();
    $category = CostCategory::factory()->create(['company_id' => $proposer->company_id]);
    $revision = proposeBudget($proposer, $project, [$category->id => '1000000']);

    $this->actingAs($proposer)
        ->post(route('projects.budget.revisions.approve', [$project, $revision]))
        ->assertForbidden();

    expect($revision->refresh()->status)->toBe(BudgetRevisionStatus::Submitted);
});

test('deciding needs budgets.approve and proposing needs budgets.propose', function () {
    [$manager, $project, $materials] = budgetedProject();
    $revision = proposeBudget($manager, $project, [$materials->id => '1000000']);
    $viewer = User::factory()->withAbilities(['projects.view', 'projects.view-all', 'budgets.view'])->create(['company_id' => $manager->company_id]);

    $this->actingAs($viewer)
        ->post(route('projects.budget.revisions.approve', [$project, $revision]))
        ->assertForbidden();
    $this->actingAs($viewer)
        ->post(route('projects.budget.revisions.store', $project))
        ->assertForbidden();
});

test('a revision is rejected only with a reason, which stays on it', function () {
    [$manager, $project, $materials] = budgetedProject();
    $revision = proposeBudget($manager, $project, [$materials->id => '1000000']);
    $director = directorOf($manager);

    $this->actingAs($director)
        ->post(route('projects.budget.revisions.reject', [$project, $revision]), ['comment' => ''])
        ->assertSessionHasErrors('comment');

    $this->actingAs($director)
        ->post(route('projects.budget.revisions.reject', [$project, $revision]), ['comment' => 'Attach the BOQ first.'])
        ->assertSessionHasNoErrors();

    expect($revision->refresh())
        ->status->toBe(BudgetRevisionStatus::Rejected)
        ->decision_comment->toBe('Attach the BOQ first.')
        ->and($project->budgetInForce())->toBeNull();

    $this->actingAs($manager)
        ->post(route('projects.budget.revisions.store', $project))
        ->assertSessionHasNoErrors();

    expect(BudgetRevision::query()->latest('id')->first()->reference)->toBe('REV-0012-01');
});

test('a submitted revision can no longer be edited, and a decided one never changes', function () {
    [$manager, $project, $materials] = budgetedProject();
    $revision = proposeBudget($manager, $project, [$materials->id => '1000000']);

    $this->actingAs($manager)
        ->put(route('projects.budget.revisions.update', [$project, $revision]), ['categories' => [$materials->id => '9'], 'sites' => []])
        ->assertForbidden();

    $this->actingAs(directorOf($manager))->post(route('projects.budget.revisions.approve', [$project, $revision]));

    expect(fn () => $revision->refresh()->forceFill(['reason' => 'Changed later'])->save())->toThrow(LogicException::class)
        ->and(fn () => $revision->delete())->toThrow(LogicException::class)
        ->and($revision->refresh()->lines()->sole()->amount)->toBe('1000000.00');
});

test('budget revisions cannot be reached across projects or companies', function () {
    [$manager, $project] = budgetedProject();
    $this->actingAs($manager)->post(route('projects.budget.revisions.store', $project));
    $revision = BudgetRevision::query()->sole();

    $otherProject = Project::factory()->managedBy($manager)->create();
    $this->actingAs($manager)
        ->get(route('projects.budget.revisions.edit', [$otherProject, $revision]))
        ->assertNotFound();

    $outsider = User::factory()->withAbilities(PROPOSER_ABILITIES)->create();
    $this->actingAs($outsider)
        ->get(route('projects.budget.revisions.edit', [$project, $revision]))
        ->assertNotFound();
});

test('a project manager cannot propose a budget for a project they cannot see', function () {
    [$manager] = budgetedProject();
    $notTheirs = Project::factory()->forCompanyOf($manager)->create();

    $this->actingAs($manager)
        ->post(route('projects.budget.revisions.store', $notTheirs))
        ->assertForbidden();
});

test('anyone whose role holds budgets.approve can decide, not only a Director', function () {
    [$manager, $project, $materials] = budgetedProject();
    $revision = proposeBudget($manager, $project, [$materials->id => '4000000000']);
    $finance = User::factory()->withSystemRole('Finance Manager')->create(['company_id' => $manager->company_id]);

    $this->actingAs($finance)
        ->post(route('projects.budget.revisions.approve', [$project, $revision]))
        ->assertForbidden();

    $finance->role->permissions()->attach(Permission::query()->where('name', 'budgets.approve')->sole());
    AccessCache::bump($finance->company_id);

    $this->actingAs($finance)
        ->post(route('projects.budget.revisions.approve', [$project, $revision]))
        ->assertRedirect(route('projects.budget', $project));

    expect($revision->refresh())
        ->status->toBe(BudgetRevisionStatus::Approved)
        ->decided_by->toBe($finance->id);
});

test('the revision in progress names who can approve it', function () {
    [$manager, $project, $materials] = budgetedProject();
    $manager->role->permissions()->attach(Permission::query()->where('name', 'budgets.approve')->sole());
    AccessCache::bump($manager->company_id);
    $approver = User::factory()->withAbilities(DIRECTOR_ABILITIES)->create(['company_id' => $manager->company_id, 'name' => 'Grace Namuli']);
    User::factory()->withAbilities(DIRECTOR_ABILITIES)->create(['company_id' => $manager->company_id, 'is_active' => false]);
    User::factory()->withAbilities(['projects.view', 'budgets.view', 'budgets.approve'])->create(['company_id' => $manager->company_id]);
    User::factory()->withAbilities(DIRECTOR_ABILITIES)->create();
    proposeBudget($manager, $project, [$materials->id => '4000000000']);

    $this->actingAs($approver)
        ->get(route('projects.budget', $project))
        ->assertInertia(fn (Assert $page) => $page
            ->where('pending.approvers', ['Grace Namuli'])
            ->where('pending.can.decide', true));
});
