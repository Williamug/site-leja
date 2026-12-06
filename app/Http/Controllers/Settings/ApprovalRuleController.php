<?php

namespace App\Http\Controllers\Settings;

use App\Enums\ApprovalStage;
use App\Enums\OverdueAdvancePolicy;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateApprovalRulesRequest;
use App\Models\ApprovalRule;
use App\Models\AuditLog;
use App\Services\Access\AbilityHolders;
use App\Services\Approvals\ApprovalRuleService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Settings · Approval rules & policies (design: ApprovalRules).
 */
class ApprovalRuleController extends Controller
{
    public function __construct(private ApprovalRuleService $rules, private AbilityHolders $holders) {}

    public function edit(Request $request): Response
    {
        Gate::authorize('settings.manage');

        $company = $request->user()->company;

        $history = AuditLog::query()
            ->where('tags->area', ApprovalRuleService::AUDIT_AREA)
            ->latest('id')
            ->limit(20)
            ->get();

        $latest = $history->first();

        return Inertia::render('company/ApprovalRules', [
            'tiers' => $this->rules->tiers()->map(fn (ApprovalRule $rule): array => [
                'from' => Money::of($rule->min_amount)->format(),
                'max' => $rule->max_amount === null ? null : Money::of($rule->max_amount)->toInput(),
                'stages' => array_map(fn (ApprovalStage $stage): string => $stage->value, $rule->stages()),
            ])->values(),
            'policies' => [
                'budget_alert_percent' => (string) (int) $company->budget_alert_percent,
                'accountability_days' => (string) $company->accountability_days,
                'accountability_reminder_days' => (string) $company->accountability_reminder_days,
                'overdue_advance_policy' => $company->overdue_advance_policy->value,
            ],
            'stages' => ApprovalStage::options(),
            'budgetApproverRoles' => $this->holders->roles('budgets.approve')->pluck('name')->values(),
            'overduePolicies' => array_map(fn (OverdueAdvancePolicy $policy): array => ['value' => $policy->value, 'label' => $policy->label()], OverdueAdvancePolicy::cases()),
            'lastChanged' => $latest === null ? null : [
                'on' => $company->formatDate($latest->created_at),
                'by' => $latest->user_name,
            ],
            'history' => $history->map(fn (AuditLog $entry): array => $this->historyRow($entry, $company->date_format))->values(),
        ]);
    }

    public function update(UpdateApprovalRulesRequest $request): RedirectResponse
    {
        $this->rules->save($request->user()->company, $request->tiers(), $request->policies());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Approval rules saved. They apply to requests submitted from now on.']);

        return to_route('approval-rules.edit');
    }

    /**
     * One change for the history table: what changed, from what, to what.
     * Entries are written by ApprovalRuleService as [label => value].
     *
     * @return array{id: int, on: string, by: string, label: string, from: string|null, to: string|null}
     */
    private function historyRow(AuditLog $entry, string $dateFormat): array
    {
        $before = $entry->old_values ?? [];
        $after = $entry->new_values ?? [];

        return [
            'id' => $entry->id,
            'on' => $entry->created_at->format($dateFormat),
            'by' => $entry->user_name ?? 'System',
            'label' => $after === [] ? $entry->description : (string) array_key_first($after),
            'from' => $before === [] ? null : (string) reset($before),
            'to' => $after === [] ? null : (string) reset($after),
        ];
    }
}
