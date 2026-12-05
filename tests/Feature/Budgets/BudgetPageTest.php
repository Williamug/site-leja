<?php

use App\Models\BudgetRevision;
use App\Models\CostCategory;
use App\Models\Project;
use App\Models\Site;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * The design's Kira Heights history in two categories: Rev 0 approved,
 * Rev 1 approved (+200,000,000 on materials), Rev 2 draft (+65,000,000 on
 * equipment), with one site allocated.
 *
 * @return array{0: User, 1: Project, 2: BudgetRevision}
 */
function kiraBudget(): array
{
    $manager = User::factory()->withAbilities(['projects.view', 'budgets.view', 'budgets.propose'])->create();
    $project = Project::factory()->managedBy($manager)->create();
    $site = Site::factory()->create(['project_id' => $project->id, 'code' => 'B1', 'name' => 'Main block']);
    $materials = CostCategory::factory()->create(['company_id' => $manager->company_id, 'code' => 'MAT', 'name' => 'Materials', 'sort_order' => 1]);
    $equipment = CostCategory::factory()->create(['company_id' => $manager->company_id, 'code' => 'EQP', 'name' => 'Equipment hire', 'sort_order' => 2]);

    $rev0 = BudgetRevision::factory()->forProject($project, 0)->approved()
        ->lines([$materials->id => '3710000000', $equipment->id => '290000000'])->create();
    $rev0->siteAllocations()->create(['site_id' => $site->id, 'amount' => '3480000000']);

    $rev1 = BudgetRevision::factory()->forProject($project, 1)->approved()
        ->lines([$materials->id => '3910000000', $equipment->id => '290000000'])->create();
    $rev1->siteAllocations()->create(['site_id' => $site->id, 'amount' => '3480000000']);

    BudgetRevision::factory()->forProject($project, 2)
        ->lines([$materials->id => '3910000000', $equipment->id => '355000000'])
        ->create(['proposed_by' => $manager->id]);

    return [$manager, $project, $rev1];
}

test('the budget page shows original, revised, the revision in progress and the site allocation', function () {
    [$manager, $project] = kiraBudget();

    $this->actingAs($manager)
        ->get(route('projects.budget', $project))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('budgets/Show')
            ->where('summary.original.formatted', '4,000,000,000')
            ->where('summary.revised.formatted', '4,200,000,000')
            ->where('summary.revised_label', 'Approved revised (Rev 1)')
            ->where('summary.actual', null)
            ->where('selected.is_in_force', true)
            ->where('categories.rows.0.code', 'MAT')
            ->where('categories.rows.0.change.formatted', '+200,000,000')
            ->where('categories.rows.0.pending', null)
            ->where('categories.rows.1.pending.formatted', '+65,000,000')
            ->where('categories.total.budget.formatted', '4,200,000,000')
            ->where('categories.total.pending.formatted', '+65,000,000')
            ->where('history.0.change.formatted', '+65,000,000')
            ->where('history.0.total.formatted', '4,265,000,000')
            ->where('history.1.change.formatted', '+200,000,000')
            ->where('history.2.change', null)
            ->where('pending.changes.0.label', 'Equipment hire')
            ->where('pending.changes.0.to.formatted', '355,000,000')
            ->where('pending.can.edit', true)
            ->where('pending.can.decide', false)
            ->where('sites.rows.0.allocated.formatted', '3,480,000,000')
            ->where('sites.rows.1.label', 'Not allocated')
            ->where('sites.rows.1.allocated.formatted', '720,000,000')
            ->where('can.propose', false));
});

test('an earlier revision can still be shown', function () {
    [$manager, $project] = kiraBudget();
    $original = $project->originalBudget();

    $this->actingAs($manager)
        ->get(route('projects.budget', [$project, 'revision' => $original->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('selected.is_original', true)
            ->where('categories.total.budget.formatted', '4,000,000,000'));
});

test('allocations to sites the user cannot see are summed into one row', function () {
    [$manager, $project, $rev1] = kiraBudget();
    $siteManager = User::factory()->withAbilities(['projects.view', 'budgets.view'])->create(['company_id' => $manager->company_id]);
    Site::factory()->create(['project_id' => $project->id, 'site_manager_id' => $siteManager->id]);

    $this->actingAs($siteManager)
        ->get(route('projects.budget', $project))
        ->assertInertia(fn (Assert $page) => $page
            ->has('sites.rows', 3)
            ->where('sites.rows.1.label', 'Other sites')
            ->where('sites.rows.1.allocated.formatted', '3,480,000,000'));
});

test('the budget page needs budgets.view on a project the user can see', function () {
    [$manager, $project] = kiraBudget();
    $withoutAbility = User::factory()->withAbilities(['projects.view', 'projects.view-all'])->create(['company_id' => $manager->company_id]);
    $notAssigned = User::factory()->withAbilities(['projects.view', 'budgets.view'])->create(['company_id' => $manager->company_id]);

    $this->actingAs($withoutAbility)->get(route('projects.budget', $project))->assertForbidden();
    $this->actingAs($notAssigned)->get(route('projects.budget', $project))->assertForbidden();
});

test('the project overview shows the budget in force', function () {
    [$manager, $project] = kiraBudget();

    $this->actingAs($manager)
        ->get(route('projects.show', $project))
        ->assertInertia(fn (Assert $page) => $page
            ->where('budget.approved', true)
            ->where('budget.revised_label', 'Revised budget · Rev 1')
            ->where('budget.revised_note', fn (string $note) => str_starts_with($note, '+200,000,000 · '))
            ->where('budget.total.formatted', '4,200,000,000')
            ->where('sites.0.allocation.formatted', '3,480,000,000'));
});

test('the project overview leaves out the budget for roles that cannot see it', function () {
    $user = User::factory()->withAbilities(['projects.view'])->create();
    $project = Project::factory()->managedBy($user)->create();

    $this->actingAs($user)
        ->get(route('projects.show', $project))
        ->assertInertia(fn (Assert $page) => $page->where('budget', null));
});
