<?php

use App\Enums\SiteStatus;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\Site;
use App\Models\User;

test('sites are numbered within their project', function () {
    $manager = User::factory()->withAbilities(['projects.view', 'sites.create'])->create();
    $project = Project::factory()->managedBy($manager)->create(['reference' => 'PRJ-0012']);
    $siteManager = User::factory()->create(['company_id' => $manager->company_id]);

    $this->actingAs($manager)
        ->post(route('projects.sites.store', $project), ['name' => 'Main block', 'site_manager_id' => $siteManager->id])
        ->assertRedirect(route('projects.show', $project));
    $this->actingAs($manager)
        ->post(route('projects.sites.store', $project), ['name' => 'External works']);

    $sites = Site::query()->orderBy('id')->get();

    expect($sites->pluck('reference')->all())->toBe(['PRJ-0012-S01', 'PRJ-0012-S02'])
        ->and($sites[0]->site_manager_id)->toBe($siteManager->id)
        ->and($sites[0]->status)->toBe(SiteStatus::Active)
        ->and($sites[0]->company_id)->toBe($manager->company_id);
});

test('adding a site requires sites.create on a project the user can see', function () {
    $withoutAbility = User::factory()->withAbilities(['projects.view'])->create();
    $notVisible = User::factory()->withAbilities(['projects.view', 'sites.create'])->create();

    $this->actingAs($withoutAbility)
        ->post(route('projects.sites.store', Project::factory()->managedBy($withoutAbility)->create()), ['name' => 'Main block'])
        ->assertForbidden();
    $this->actingAs($notVisible)
        ->post(route('projects.sites.store', Project::factory()->forCompanyOf($notVisible)->create()), ['name' => 'Main block'])
        ->assertForbidden();

    expect(Site::query()->count())->toBe(0);
});

test('a site manager from another company is refused', function () {
    $manager = User::factory()->withAbilities(['projects.view', 'sites.create'])->create();
    $project = Project::factory()->managedBy($manager)->create();

    $this->actingAs($manager)
        ->post(route('projects.sites.store', $project), ['name' => 'Main block', 'site_manager_id' => User::factory()->create()->id])
        ->assertSessionHasErrors('site_manager_id');
});

test('a site is updated, including its status', function () {
    $manager = User::factory()->withAbilities(['projects.view', 'sites.edit'])->create();
    $project = Project::factory()->managedBy($manager)->create();
    $site = Site::factory()->create(['project_id' => $project->id]);

    $this->actingAs($manager)
        ->put(route('projects.sites.update', [$project, $site]), ['name' => 'Renamed', 'status' => 'closed'])
        ->assertSessionHasNoErrors();

    expect($site->refresh())->name->toBe('Renamed')->status->toBe(SiteStatus::Closed);
});

test('a site-level assignee can edit only their own site', function () {
    $user = User::factory()->withAbilities(['projects.view', 'sites.edit'])->create();
    $project = Project::factory()->forCompanyOf($user)->create();
    $mySite = Site::factory()->create(['project_id' => $project->id]);
    $otherSite = Site::factory()->create(['project_id' => $project->id]);
    ProjectAssignment::factory()->create(['project_id' => $project->id, 'site_id' => $mySite->id, 'user_id' => $user->id]);

    $this->actingAs($user)
        ->put(route('projects.sites.update', [$project, $mySite]), ['name' => 'Mine', 'status' => 'active'])
        ->assertSessionHasNoErrors();
    $this->actingAs($user)
        ->put(route('projects.sites.update', [$project, $otherSite]), ['name' => 'Theirs', 'status' => 'active'])
        ->assertForbidden();
});

test('a site cannot be reached through another project', function () {
    $director = User::factory()->withAbilities(['projects.view', 'projects.view-all', 'sites.edit'])->create();
    $project = Project::factory()->forCompanyOf($director)->create();
    $siteOfAnotherProject = Site::factory()->create(['project_id' => Project::factory()->forCompanyOf($director)->create()->id]);

    $this->actingAs($director)
        ->put(route('projects.sites.update', [$project, $siteOfAnotherProject]), ['name' => 'X', 'status' => 'active'])
        ->assertNotFound();
});
