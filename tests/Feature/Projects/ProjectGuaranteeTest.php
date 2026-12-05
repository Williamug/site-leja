<?php

use App\Enums\GuaranteeType;
use App\Models\Project;
use App\Models\ProjectGuarantee;
use App\Models\User;

/**
 * @return array<string, string>
 */
function validGuarantee(array $overrides = []): array
{
    return [
        'type' => 'performance_bond',
        'reference' => 'BG/0412/26',
        'issuer' => 'Stanbic Bank Uganda',
        'amount' => '535000000',
        'issued_on' => '2026-03-01',
        'expires_on' => '2027-09-30',
        ...$overrides,
    ];
}

test('a guarantee is recorded against the project', function () {
    $manager = User::factory()->withAbilities(['projects.view', 'projects.edit'])->create();
    $project = Project::factory()->managedBy($manager)->create();

    $this->actingAs($manager)
        ->post(route('projects.guarantees.store', $project), validGuarantee())
        ->assertRedirect(route('projects.contract', $project));

    expect(ProjectGuarantee::query()->sole())
        ->project_id->toBe($project->id)
        ->company_id->toBe($manager->company_id)
        ->type->toBe(GuaranteeType::PerformanceBond)
        ->amount->toBe('535000000.00');
});

test('recording a guarantee requires projects.edit on a project the user can see', function () {
    $withoutAbility = User::factory()->withAbilities(['projects.view'])->create();
    $notVisible = User::factory()->withAbilities(['projects.view', 'projects.edit'])->create();

    $this->actingAs($withoutAbility)
        ->post(route('projects.guarantees.store', Project::factory()->managedBy($withoutAbility)->create()), validGuarantee())
        ->assertForbidden();
    $this->actingAs($notVisible)
        ->post(route('projects.guarantees.store', Project::factory()->forCompanyOf($notVisible)->create()), validGuarantee())
        ->assertForbidden();

    expect(ProjectGuarantee::query()->count())->toBe(0);
});

test('guarantee details are validated', function (array $overrides, string $field) {
    $manager = User::factory()->withAbilities(['projects.view', 'projects.edit'])->create();

    $this->actingAs($manager)
        ->post(route('projects.guarantees.store', Project::factory()->managedBy($manager)->create()), validGuarantee($overrides))
        ->assertSessionHasErrors($field);
})->with([
    'missing expiry' => [['expires_on' => ''], 'expires_on'],
    'expiry before issue' => [['expires_on' => '2026-01-01'], 'expires_on'],
    'missing amount' => [['amount' => ''], 'amount'],
    'unknown type' => [['type' => 'insurance'], 'type'],
]);

test('a guarantee is extended or released by editing it', function () {
    $manager = User::factory()->withAbilities(['projects.view', 'projects.edit'])->create();
    $project = Project::factory()->managedBy($manager)->create();
    $guarantee = ProjectGuarantee::factory()->create(['project_id' => $project->id]);

    $this->actingAs($manager)
        ->put(route('projects.guarantees.update', [$project, $guarantee]), validGuarantee([
            'expires_on' => '2028-03-31',
            'released_on' => today()->toDateString(),
        ]))
        ->assertSessionHasNoErrors();

    expect($guarantee->refresh())
        ->expires_on->toDateString()->toBe('2028-03-31')
        ->released_on->not->toBeNull()
        ->and($guarantee->standing()['label'])->toBe('Released');
});

test('a guarantee cannot be reached through another project', function () {
    $director = User::factory()->withAbilities(['projects.view', 'projects.view-all', 'projects.edit'])->create();
    $project = Project::factory()->forCompanyOf($director)->create();
    $guarantee = ProjectGuarantee::factory()->create(['project_id' => Project::factory()->forCompanyOf($director)->create()->id]);

    $this->actingAs($director)
        ->put(route('projects.guarantees.update', [$project, $guarantee]), validGuarantee())
        ->assertNotFound();
});

test('a guarantee says whether it is in force, expiring or expired', function (int $daysLeft, string $label, string $tone) {
    $guarantee = ProjectGuarantee::factory()->expiringIn($daysLeft)->create();

    expect($guarantee->standing())->toBe(['label' => $label, 'tone' => $tone]);
})->with([
    'in force' => [31, 'In force', 'green'],
    'expiring within 30 days' => [30, 'Expires in 30 days', 'amber'],
    'expiring tomorrow' => [1, 'Expires in 1 day', 'amber'],
    'expiring today' => [0, 'Expires today', 'red'],
    'expired' => [-4, 'Expired 4 days ago', 'red'],
]);

test('guarantees needing attention are those held and expiring within 30 days', function () {
    $project = Project::factory()->create();
    $soon = ProjectGuarantee::factory()->expiringIn(10)->create(['project_id' => $project->id]);
    $lapsed = ProjectGuarantee::factory()->expiringIn(-3)->create(['project_id' => $project->id]);
    ProjectGuarantee::factory()->expiringIn(90)->create(['project_id' => $project->id]);
    ProjectGuarantee::factory()->expiringIn(5)->create(['project_id' => $project->id, 'released_on' => today()->subDay()]);

    expect(ProjectGuarantee::query()->needingAttention()->pluck('id')->sort()->values()->all())
        ->toBe(collect([$soon->id, $lapsed->id])->sort()->values()->all());
});
