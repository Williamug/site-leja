<?php

use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\Site;
use App\Models\User;

test('assigning a person gives them access to the project', function () {
    $manager = User::factory()->withAbilities(['projects.view', 'projects.assign'])->create();
    $project = Project::factory()->managedBy($manager)->create();
    $person = User::factory()->withAbilities(['projects.view'])->create(['company_id' => $manager->company_id]);

    expect($project->isVisibleTo($person))->toBeFalse();

    $this->actingAs($manager)
        ->post(route('projects.assignments.store', $project), ['user_id' => $person->id])
        ->assertRedirect(route('projects.sites.index', $project));

    $assignment = ProjectAssignment::query()->sole();

    expect($project->isVisibleTo($person))->toBeTrue()
        ->and($assignment->site_id)->toBeNull()
        ->and($assignment->assigned_by)->toBe($manager->id);
});

test('assigning the same person to the same scope twice keeps one assignment', function () {
    $manager = User::factory()->withAbilities(['projects.view', 'projects.assign'])->create();
    $project = Project::factory()->managedBy($manager)->create();
    $person = User::factory()->create(['company_id' => $manager->company_id]);

    $this->actingAs($manager)->post(route('projects.assignments.store', $project), ['user_id' => $person->id]);
    $this->actingAs($manager)->post(route('projects.assignments.store', $project), ['user_id' => $person->id]);

    expect(ProjectAssignment::query()->count())->toBe(1);
});

test('a site assignment must name a site of the same project', function () {
    $manager = User::factory()->withAbilities(['projects.view', 'projects.assign'])->create();
    $project = Project::factory()->managedBy($manager)->create();
    $person = User::factory()->create(['company_id' => $manager->company_id]);
    $siteOfAnotherProject = Site::factory()->create(['project_id' => Project::factory()->forCompanyOf($manager)->create()->id]);

    $this->actingAs($manager)
        ->post(route('projects.assignments.store', $project), ['user_id' => $person->id, 'site_id' => $siteOfAnotherProject->id])
        ->assertSessionHasErrors('site_id');
});

test('a person from another company cannot be assigned', function () {
    $manager = User::factory()->withAbilities(['projects.view', 'projects.assign'])->create();
    $project = Project::factory()->managedBy($manager)->create();

    $this->actingAs($manager)
        ->post(route('projects.assignments.store', $project), ['user_id' => User::factory()->create()->id])
        ->assertSessionHasErrors('user_id');
});

test('assigning requires projects.assign', function () {
    $manager = User::factory()->withAbilities(['projects.view'])->create();
    $project = Project::factory()->managedBy($manager)->create();

    $this->actingAs($manager)
        ->post(route('projects.assignments.store', $project), ['user_id' => $manager->id])
        ->assertForbidden();
});

test('removing an assignment takes the access away', function () {
    $manager = User::factory()->withAbilities(['projects.view', 'projects.assign'])->create();
    $project = Project::factory()->managedBy($manager)->create();
    $person = User::factory()->withAbilities(['projects.view'])->create(['company_id' => $manager->company_id]);
    $assignment = ProjectAssignment::factory()->create(['project_id' => $project->id, 'user_id' => $person->id]);

    $this->actingAs($manager)
        ->delete(route('projects.assignments.destroy', [$project, $assignment]))
        ->assertRedirect(route('projects.sites.index', $project));

    expect($project->isVisibleTo($person))->toBeFalse();
});

test('an assignment cannot be removed through another project', function () {
    $manager = User::factory()->withAbilities(['projects.view', 'projects.assign'])->create();
    $project = Project::factory()->managedBy($manager)->create();
    $assignment = ProjectAssignment::factory()->create(['project_id' => Project::factory()->forCompanyOf($manager)->create()->id]);

    $this->actingAs($manager)
        ->delete(route('projects.assignments.destroy', [$project, $assignment]))
        ->assertNotFound();

    expect($assignment->fresh())->not->toBeNull();
});
