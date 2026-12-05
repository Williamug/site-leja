<?php

use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\Site;
use App\Models\User;

/**
 * The project access rule (D9): view-all sees every project; everyone else
 * sees what they manage or are assigned to, and a site assignment reaches
 * only that site.
 */
test('projects.view-all sees every project in the company', function () {
    $director = User::factory()->withAbilities(['projects.view', 'projects.view-all'])->create();
    Project::factory()->count(2)->forCompanyOf($director)->create();

    expect(Project::query()->visibleTo($director)->count())->toBe(2);
});

test('without view-all a user sees projects they manage, are assigned to, or manage a site on', function () {
    $user = User::factory()->withAbilities(['projects.view'])->create();
    $managed = Project::factory()->managedBy($user)->create();
    $assigned = Project::factory()->forCompanyOf($user)->create();
    ProjectAssignment::factory()->create(['project_id' => $assigned->id, 'user_id' => $user->id]);
    $siteManaged = Project::factory()->forCompanyOf($user)->create();
    Site::factory()->create(['project_id' => $siteManaged->id, 'site_manager_id' => $user->id]);
    Project::factory()->forCompanyOf($user)->create();

    expect(Project::query()->visibleTo($user)->pluck('id')->sort()->values()->all())
        ->toBe(collect([$managed->id, $assigned->id, $siteManaged->id])->sort()->values()->all());
});

test('a site assignment reaches only that site', function () {
    $user = User::factory()->withAbilities(['projects.view'])->create();
    $project = Project::factory()->forCompanyOf($user)->create();
    $mySite = Site::factory()->create(['project_id' => $project->id]);
    Site::factory()->create(['project_id' => $project->id]);
    ProjectAssignment::factory()->create(['project_id' => $project->id, 'site_id' => $mySite->id, 'user_id' => $user->id]);

    expect(Site::query()->visibleTo($user)->pluck('id')->all())->toBe([$mySite->id])
        ->and($project->isVisibleTo($user))->toBeTrue();
});

test('a whole-project assignment and the project manager reach every site', function () {
    $assignee = User::factory()->withAbilities(['projects.view'])->create();
    $manager = User::factory()->withAbilities(['projects.view'])->create(['company_id' => $assignee->company_id]);
    $project = Project::factory()->managedBy($manager)->create();
    Site::factory()->count(2)->create(['project_id' => $project->id]);
    ProjectAssignment::factory()->create(['project_id' => $project->id, 'user_id' => $assignee->id]);

    expect(Site::query()->visibleTo($assignee)->count())->toBe(2)
        ->and(Site::query()->visibleTo($manager)->count())->toBe(2);
});

test('the project page lists only the sites the user may see', function () {
    $user = User::factory()->withAbilities(['projects.view'])->create();
    $project = Project::factory()->forCompanyOf($user)->create();
    $mySite = Site::factory()->create(['project_id' => $project->id]);
    Site::factory()->create(['project_id' => $project->id]);
    ProjectAssignment::factory()->create(['project_id' => $project->id, 'site_id' => $mySite->id, 'user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('projects.show', $project))
        ->assertInertia(fn ($page) => $page->has('sites', 1)->where('sites.0.id', $mySite->id));
});
