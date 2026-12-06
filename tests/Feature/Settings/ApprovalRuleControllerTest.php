<?php

use App\Enums\ApprovalStage;
use App\Enums\OverdueAdvancePolicy;
use App\Models\ApprovalRule;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Scopes\CompanyContext;
use App\Models\User;
use App\Services\Approvals\ApprovalRuleService;
use App\Services\Onboarding\CompanyProvisioningService;
use App\Support\Money;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array<string, mixed>
 */
function approvalRulesForm(array $overrides = []): array
{
    return [
        'tiers' => [
            ['max' => '500000', 'stages' => ['project_manager']],
            ['max' => '5000000', 'stages' => ['project_manager', 'finance_manager']],
            ['max' => null, 'stages' => ['project_manager', 'finance_manager', 'director']],
        ],
        'budget_alert_percent' => '90',
        'accountability_days' => '7',
        'accountability_reminder_days' => '2',
        'overdue_advance_policy' => 'warn',
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->director = User::factory()->withAbilities(['settings.manage'])->create();
    CompanyContext::runFor($this->director->company_id, fn () => app(ApprovalRuleService::class)->provisionDefaults($this->director->company));
});

test('a new company starts with the D4 tiers', function () {
    $company = app(CompanyProvisioningService::class)->create(['name' => 'Kampala Builders']);

    $chains = CompanyContext::runFor($company->id, fn () => ApprovalRule::query()->with('steps')->orderBy('min_amount')->get()
        ->map(fn (ApprovalRule $rule) => [$rule->min_amount, $rule->max_amount, array_map(fn (ApprovalStage $stage) => $stage->value, $rule->stages())])
        ->all());

    expect($chains)->toBe([
        ['0.00', '500000.00', ['project_manager']],
        ['500001.00', '5000000.00', ['project_manager', 'finance_manager']],
        ['5000001.00', null, ['project_manager', 'finance_manager', 'director']],
    ]);
});

test('a request\'s chain comes from the tier its amount falls in', function (string $amount, array $expected) {
    $chain = CompanyContext::runFor($this->director->company_id, fn () => app(ApprovalRuleService::class)->chainFor(Money::of($amount)));

    expect(array_map(fn (ApprovalStage $stage) => $stage->value, $chain))->toBe($expected);
})->with([
    'just under the first limit' => ['499999', ['project_manager']],
    'exactly the first limit' => ['500000', ['project_manager']],
    'just over it' => ['500000.50', ['project_manager', 'finance_manager']],
    'exactly the second limit' => ['5000000', ['project_manager', 'finance_manager']],
    'above every limit' => ['80000000', ['project_manager', 'finance_manager', 'director']],
]);

test('the page shows the tiers and policies', function () {
    User::factory()->withSystemRole('Director')->create(['company_id' => $this->director->company_id]);

    $this->actingAs($this->director)
        ->get(route('approval-rules.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('company/ApprovalRules')
            ->has('tiers', 3)
            ->where('tiers.1.from', '500,001')
            ->where('tiers.1.max', '5000000')
            ->where('tiers.2.max', null)
            ->where('tiers.2.stages', ['project_manager', 'finance_manager', 'director'])
            ->where('policies.accountability_days', '7')
            ->where('budgetApproverRoles', ['Director'])
            ->has('history', 1));
});

test('approval rules need settings.manage', function () {
    $manager = User::factory()->withAbilities(['requests.approve'])->create(['company_id' => $this->director->company_id]);

    $this->actingAs($manager)->get(route('approval-rules.edit'))->assertForbidden();
    $this->actingAs($manager)->put(route('approval-rules.update'), approvalRulesForm())->assertForbidden();
});

test('saving replaces the tiers and policies and records each change', function () {
    $this->actingAs($this->director)
        ->put(route('approval-rules.update'), approvalRulesForm([
            'tiers' => [
                ['max' => '1000000', 'stages' => ['project_manager']],
                ['max' => null, 'stages' => ['director', 'project_manager']],
            ],
            'budget_alert_percent' => '85',
            'overdue_advance_policy' => 'block',
        ]))
        ->assertRedirect(route('approval-rules.edit'));

    $company = Company::query()->findOrFail($this->director->company_id);
    $chain = CompanyContext::runFor($company->id, fn () => app(ApprovalRuleService::class)->chainFor(Money::of('2000000')));
    $changes = CompanyContext::runFor($company->id, fn () => AuditLog::query()->where('tags->area', 'approval-rules')->orderBy('id')->pluck('description')->all());

    expect($chain)->toBe([ApprovalStage::ProjectManager, ApprovalStage::Director])
        ->and($company->budget_alert_percent)->toBe('85.00')
        ->and($company->overdue_advance_policy)->toBe(OverdueAdvancePolicy::Block)
        ->and($changes)->toBe([
            'Company set up with the default approval rules.',
            'Tier 1 limit changed from 500,000 to 1,000,000.',
            'Tier 2 limit changed from 5,000,000 to no limit.',
            'Tier 2 steps changed from Project Manager → Finance Manager to Project Manager → Director.',
            'Removed tier 3: up to no limit, Project Manager → Finance Manager → Director.',
            'Budget alert changed from 90% to 85%.',
            'Overdue advance and a new request changed from Warn the approver to Block the request.',
        ]);

    $this->actingAs($this->director)
        ->get(route('approval-rules.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('history.0.label', 'Overdue advance and a new request')
            ->where('history.0.from', 'Warn the approver')
            ->where('history.0.to', 'Block the request')
            ->where('lastChanged.by', $this->director->name));
});

test('saving without changes records nothing', function () {
    $this->actingAs($this->director)->put(route('approval-rules.update'), approvalRulesForm())->assertSessionHasNoErrors();

    expect(CompanyContext::runFor($this->director->company_id, fn () => AuditLog::query()->where('tags->area', 'approval-rules')->count()))->toBe(1);
});

test('tiers must rise with no gaps, end open-ended, and each have steps', function (array $overrides, string $field) {
    $this->actingAs($this->director)
        ->put(route('approval-rules.update'), approvalRulesForm($overrides))
        ->assertSessionHasErrors($field);

    expect(CompanyContext::runFor($this->director->company_id, fn () => ApprovalRule::query()->count()))->toBe(3);
})->with([
    'a limit not above the one before' => [['tiers' => [['max' => '500000', 'stages' => ['project_manager']], ['max' => '500000', 'stages' => ['director']], ['max' => null, 'stages' => ['director']]]], 'tiers.1.max'],
    'a middle tier with no limit' => [['tiers' => [['max' => null, 'stages' => ['project_manager']], ['max' => null, 'stages' => ['director']]]], 'tiers.0.max'],
    'a limit on the last tier' => [['tiers' => [['max' => '500000', 'stages' => ['project_manager']], ['max' => '900000', 'stages' => ['director']]]], 'tiers.1.max'],
    'a tier with no steps' => [['tiers' => [['max' => '500000', 'stages' => []], ['max' => null, 'stages' => ['director']]]], 'tiers.0.stages'],
    'a step that does not exist' => [['tiers' => [['max' => null, 'stages' => ['site_manager']]]], 'tiers.0.stages.0'],
    'the same step twice' => [['tiers' => [['max' => null, 'stages' => ['director', 'director']]]], 'tiers.0.stages.0'],
    'reminder not before the due date' => [['accountability_days' => '3', 'accountability_reminder_days' => '3'], 'accountability_reminder_days'],
    'budget alert above 100%' => [['budget_alert_percent' => '120'], 'budget_alert_percent'],
]);

test('one company\'s rules never affect another\'s', function () {
    $other = User::factory()->withAbilities(['settings.manage'])->create();
    CompanyContext::runFor($other->company_id, fn () => app(ApprovalRuleService::class)->provisionDefaults($other->company));

    $this->actingAs($this->director)
        ->put(route('approval-rules.update'), approvalRulesForm(['tiers' => [['max' => null, 'stages' => ['director']]]]))
        ->assertSessionHasNoErrors();

    expect(CompanyContext::runFor($other->company_id, fn () => ApprovalRule::query()->count()))->toBe(3);
});
