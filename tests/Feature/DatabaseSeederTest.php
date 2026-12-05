<?php

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\ProjectGuarantee;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\DemoCompanySeeder;

test('the sample data covers every project status in the main company', function () {
    $this->seed();

    $company = User::query()->where('email', 'director@example.com')->sole()->company;

    $statuses = Project::query()->acrossAllCompanies()->where('company_id', $company->id)->pluck('status');

    expect($company->name)->toBe(DemoCompanySeeder::MAIN_COMPANY)
        ->and($statuses->map->value->unique()->sort()->values()->all())
        ->toBe(collect(ProjectStatus::cases())->map->value->sort()->values()->all());
});

test('the sample data numbers projects and sites per company', function () {
    $this->seed();

    expect(Project::query()->where('name', 'like', 'Kira Heights%')->sole()->reference)->toBe('PRJ-0001')
        ->and(Project::query()->where('name', 'like', 'Masaka%')->sole()->reference)->toBe('PRJ-0001')
        ->and(Site::query()->where('reference', 'like', 'PRJ-0002-S%')->count())->toBe(3);
});

test('the sample guarantees include ones needing attention', function () {
    $this->seed();

    expect(ProjectGuarantee::query()->needingAttention()->count())->toBe(2)
        ->and(ProjectGuarantee::query()->whereNotNull('released_on')->count())->toBe(1);
});

test('the second company sees none of the main company\'s projects', function () {
    $this->seed();

    $this->actingAs(User::query()->where('email', 'director@lakeside.example.com')->sole())
        ->get(route('projects.index'))
        ->assertInertia(fn ($page) => $page
            ->has('projects.data', 1)
            ->where('projects.data.0.name', 'Masaka Central Market Stalls'));
});
