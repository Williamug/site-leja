<?php

use App\Enums\BudgetRevisionStatus;
use App\Enums\ProjectStatus;
use App\Models\ApprovalRule;
use App\Models\AuditLog;
use App\Models\BudgetRevision;
use App\Models\Company;
use App\Models\Project;
use App\Models\ProjectGuarantee;
use App\Models\Role;
use App\Models\Scopes\CompanyContext;
use App\Models\Site;
use App\Models\Supplier;
use App\Models\User;
use App\Models\UserInvitation;
use App\Services\Reporting\SupplierPosition;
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

test('the sample Kira Heights budget matches the design', function () {
    $this->seed();

    $project = Project::query()->where('name', 'like', 'Kira Heights%')->sole();

    expect($project->originalBudget()->total_amount)->toBe('4000000000.00')
        ->and($project->budgetInForce()->total_amount)->toBe('4200000000.00')
        ->and($project->budgetRevisions()->pending()->sole())
        ->reference->toBe('REV-0001-02')
        ->total_amount->toBe('4265000000.00');
});

test('the sample budgets cover approved, rejected and submitted revisions in both companies', function () {
    $this->seed();

    $project = fn (string $name) => Project::query()->acrossAllCompanies()->where('name', 'like', "{$name}%")->sole();
    $jinjaRejected = BudgetRevision::query()->acrossAllCompanies()
        ->whereBelongsTo($project('Jinja'))->where('status', BudgetRevisionStatus::Rejected)->sole();

    expect($project('Namanve')->budgetInForce())
        ->reference->toBe('REV-0004-02')
        ->total_amount->toBe('2575000000.00')
        ->and($project('Jinja')->budgetInForce()->total_amount)->toBe('560000000.00')
        ->and($jinjaRejected->decision_comment)->not->toBeNull()
        ->and($project('Ntinda')->budgetRevisions()->sole()->status)->toBe(BudgetRevisionStatus::Submitted)
        ->and($project('Gulu')->budgetInForce()->total_amount)->toBe('1310000000.00')
        ->and($project('Entebbe')->budgetRevisions()->exists())->toBeFalse()
        ->and(CompanyContext::runFor($project('Masaka')->company_id, fn () => $project('Masaka')->budgetInForce()->total_amount))
        ->toBe('1090000000.00');
});

test('the sample suppliers are numbered per company, with one switched off', function () {
    $this->seed();

    $lubega = Supplier::query()->where('name', 'Lubega Steel & Hardware Ltd')->sole();

    expect($lubega->reference)->toBe('SUP-0002')
        ->and($lubega->maskedPaymentDetails())->toBe(['Stanbic Bank · ••••4471'])
        ->and($lubega->created_at->format('M Y'))->toBe('Mar 2024')
        ->and(Supplier::query()->where('is_active', false)->count())->toBe(1)
        ->and(Supplier::query()->where('name', 'Masaka Hardware Centre')->sole()->reference)->toBe('SUP-0001');
});

test('the sample supplier invoices give the design\'s balances', function () {
    $this->seed();

    $position = app(SupplierPosition::class);
    $lubega = Supplier::query()->where('name', 'Lubega Steel & Hardware Ltd')->sole();
    $mainCompany = Company::query()->where('name', DemoCompanySeeder::MAIN_COMPANY)->sole();

    $totals = CompanyContext::runFor($mainCompany->id, fn () => $position->companyTotals());
    $lubegaFigures = CompanyContext::runFor($mainCompany->id, fn () => $position->figures($lubega, $mainCompany->fiscalYear()['start']));

    expect($totals['owed']->toDecimal())->toBe('527300000.00')
        ->and($totals['owed_suppliers'])->toBe(14)
        ->and($totals['overdue']->toDecimal())->toBe('28990000.00')
        ->and($totals['overdue_invoices'])->toBe(3)
        ->and($totals['due_soon']->toDecimal())->toBe('74450000.00')
        ->and($lubegaFigures['balance']->toDecimal())->toBe('107540000.00')
        ->and($lubegaFigures['overdue']->toDecimal())->toBe('6290000.00')
        ->and($lubegaFigures['credited']->toDecimal())->toBe('1440000.00')
        ->and($lubegaFigures['open_invoices'])->toBe(4);
});

test('each company gets the default approval tiers, and Nile Crest has a change on record', function () {
    $this->seed();

    $mainCompany = Company::query()->where('name', DemoCompanySeeder::MAIN_COMPANY)->sole();
    $secondCompany = Company::query()->where('name', DemoCompanySeeder::SECOND_COMPANY)->sole();

    expect(CompanyContext::runFor($mainCompany->id, fn () => ApprovalRule::query()->count()))->toBe(3)
        ->and(CompanyContext::runFor($secondCompany->id, fn () => ApprovalRule::query()->count()))->toBe(3)
        ->and($mainCompany->budget_alert_percent)->toBe('85.00')
        ->and(CompanyContext::runFor($mainCompany->id, fn () => AuditLog::query()->where('tags->area', 'approval-rules')->where('user_name', 'Grace Namuli')->count()))->toBe(2);
});

test('the sample data has a company-made role and an invitation waiting', function () {
    $this->seed();

    $company = Company::query()->where('name', DemoCompanySeeder::MAIN_COMPANY)->sole();
    $supervisor = Role::query()->acrossAllCompanies()->where('company_id', $company->id)->where('name', 'Site Supervisor')->sole();
    $invitation = UserInvitation::query()->acrossAllCompanies()->where('company_id', $company->id)->sole();

    expect($supervisor->is_system)->toBeFalse()
        ->and($supervisor->permissions()->pluck('name'))->toContain('requests.create')->not->toContain('requests.approve')
        ->and($invitation->isPending())->toBeTrue()
        ->and($invitation->hasExpired())->toBeFalse()
        ->and(User::query()->where('email', 'director@example.com')->value('last_active_at'))->not->toBeNull();
});
