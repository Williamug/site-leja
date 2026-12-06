<?php

namespace App\Http\Controllers\Budgets;

use App\Enums\BudgetRevisionStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Projects\ProjectHeader;
use App\Models\BudgetRevision;
use App\Models\CostCategory;
use App\Models\Project;
use App\Models\Site;
use App\Models\User;
use App\Services\Access\AbilityHolders;
use App\Services\Reporting\ProjectPosition;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The project's Budget tab (design: Budget): original → revised → actual →
 * committed → remaining, the budget by cost category, the revision history,
 * the revision in progress, and the allocation to sites.
 *
 * "Showing" picks the revision whose amounts fill the budget column; by
 * default the one in force. The revision in progress is always compared
 * with the budget in force, because that is what approving it would change.
 */
class BudgetController extends Controller
{
    public function __construct(private ProjectPosition $position, private AbilityHolders $holders) {}

    public function show(Request $request, Project $project): Response
    {
        Gate::authorize('viewBudget', $project);

        $user = $request->user();
        $dateFormat = $user->company->date_format;

        $revisions = $project->budgetRevisions()
            ->with(['proposer:id,name', 'decider:id,name'])
            ->orderBy('revision_number')
            ->get();

        $summary = $this->position->summary($project);
        $original = $summary['original_revision'];
        $inForce = $summary['revised_revision'];
        $pending = $revisions->first(fn (BudgetRevision $revision) => $revision->status->isPending());
        $selected = $revisions->firstWhere('id', $request->integer('revision')) ?? $inForce ?? $pending;

        return Inertia::render('budgets/Show', [
            'project' => ProjectHeader::for($project, $user),
            'summary' => [
                'original' => $summary['original']?->toDisplay(),
                'original_note' => $original?->decided_at === null ? null : 'Approved '.$original->decided_at->format($dateFormat),
                'revised' => $summary['revised']?->toDisplay(),
                'revised_label' => $inForce === null ? 'Approved revised' : "Approved revised ({$inForce->shortName()})",
                'actual' => $summary['actual']?->toDisplay(),
                'committed' => $summary['committed']?->toDisplay(),
                'remaining' => $summary['remaining']?->toDisplay(),
            ],
            'revisionOptions' => $revisions->reverse()->values()->map(fn (BudgetRevision $revision): array => [
                'value' => $revision->id,
                'label' => $this->optionLabel($revision, $original, $inForce),
            ]),
            'selected' => $selected === null ? null : [
                'id' => $selected->id,
                'short_name' => $selected->shortName(),
                'is_in_force' => $selected->is($inForce),
                'is_original' => $selected->is($original),
            ],
            'categories' => $this->categoryTable($original, $selected, $inForce, $pending),
            'history' => $this->history($revisions, $dateFormat),
            'pending' => $pending === null ? null : $this->pendingPanel($pending, $inForce, $user, $dateFormat),
            'sites' => $this->siteTable($project, $selected, $user),
            'can' => [
                'propose' => $pending === null && $user->can('proposeBudget', $project),
            ],
        ]);
    }

    /**
     * "Rev 1 — approved, in force", "Rev 0 — original", "Rev 2 — draft".
     */
    private function optionLabel(BudgetRevision $revision, ?BudgetRevision $original, ?BudgetRevision $inForce): string
    {
        $state = match (true) {
            $revision->is($inForce) && $revision->is($original) => 'original, in force',
            $revision->is($inForce) => 'approved, in force',
            $revision->is($original) => 'original',
            default => strtolower($revision->status->name),
        };

        return "{$revision->shortName()} — {$state}";
    }

    /**
     * One row per cost category any of the revisions shown budgets for.
     *
     * @return array{rows: array<int, array<string, mixed>>, total: array<string, mixed>|null, pending_label: string|null}
     */
    private function categoryTable(?BudgetRevision $original, ?BudgetRevision $selected, ?BudgetRevision $inForce, ?BudgetRevision $pending): array
    {
        if ($selected === null) {
            return ['rows' => [], 'total' => null, 'pending_label' => null];
        }

        $originalAmounts = $this->position->categoryAmounts($original);
        $selectedAmounts = $this->position->categoryAmounts($selected);
        $inForceAmounts = $this->position->categoryAmounts($inForce);
        $pendingAmounts = $this->position->categoryAmounts($pending);
        $showsPending = $pending !== null && ! $pending->is($selected);

        $categoryIds = array_unique([
            ...array_keys($originalAmounts),
            ...array_keys($selectedAmounts),
            ...($showsPending ? array_keys($pendingAmounts) : []),
        ]);

        $categories = CostCategory::query()->whereKey($categoryIds)->ordered()->get();
        $amount = fn (array $amounts, int $id): Money => $amounts[$id] ?? Money::zero();

        $rows = $categories->map(fn (CostCategory $category): array => [
            'id' => $category->id,
            'code' => $category->code,
            'name' => $category->name,
            'original' => $original === null ? null : $amount($originalAmounts, $category->id)->toDisplay(),
            'change' => $original === null ? null : $amount($selectedAmounts, $category->id)->minus($amount($originalAmounts, $category->id))->toChangeDisplay(),
            'budget' => $amount($selectedAmounts, $category->id)->toDisplay(),
            'actual' => null,
            'committed' => null,
            'remaining' => null,
            'used' => null,
            'pending' => $showsPending ? $this->changeOrNull($amount($pendingAmounts, $category->id)->minus($amount($inForceAmounts, $category->id))) : null,
        ])->all();

        $selectedTotal = Money::of($selected->total_amount);
        $originalTotal = $original === null ? null : Money::of($original->total_amount);
        $inForceTotal = $inForce === null ? Money::zero() : Money::of($inForce->total_amount);

        return [
            'rows' => $rows,
            'total' => [
                'original' => $originalTotal?->toDisplay(),
                'change' => $originalTotal === null ? null : $selectedTotal->minus($originalTotal)->toChangeDisplay(),
                'budget' => $selectedTotal->toDisplay(),
                'actual' => null,
                'committed' => null,
                'remaining' => null,
                'used' => null,
                'pending' => $showsPending ? $this->changeOrNull(Money::of($pending->total_amount)->minus($inForceTotal)) : null,
            ],
            'pending_label' => $showsPending ? "{$pending->shortName()} {$pending->status->value}" : null,
        ];
    }

    /**
     * Every revision, newest first, with the change it makes to the budget
     * that was in force when it was proposed.
     *
     * @param  Collection<int, BudgetRevision>  $revisions
     * @return array<int, array<string, mixed>>
     */
    private function history(Collection $revisions, string $dateFormat): array
    {
        $rows = [];
        $inForceTotal = null;

        foreach ($revisions as $revision) {
            $total = Money::of($revision->total_amount);
            $proposedOn = $revision->submitted_at ?? $revision->created_at;

            $rows[] = [
                'id' => $revision->id,
                'reference' => $revision->reference,
                'change' => $inForceTotal === null ? null : $total->minus($inForceTotal)->toChangeDisplay(),
                'total' => $total->toDisplay(),
                'reason' => $revision->reason,
                'proposed_by' => $revision->proposer->name,
                'proposed_on' => $proposedOn?->format($dateFormat),
                'status' => $revision->status->display(),
                'decided_by' => $revision->decider?->name,
                'decided_on' => $revision->decided_at?->format($dateFormat),
                'decision_comment' => $revision->decision_comment,
            ];

            if ($revision->status === BudgetRevisionStatus::Approved) {
                $inForceTotal = $total;
            }
        }

        return array_reverse($rows);
    }

    /**
     * The revision in progress: what it changes against the budget in force,
     * why, and who may act on it next.
     *
     * @return array<string, mixed>
     */
    private function pendingPanel(BudgetRevision $pending, ?BudgetRevision $inForce, User $user, string $dateFormat): array
    {
        $pendingAmounts = $this->position->categoryAmounts($pending);
        $inForceAmounts = $this->position->categoryAmounts($inForce);
        $changedIds = collect(array_unique([...array_keys($pendingAmounts), ...array_keys($inForceAmounts)]))
            ->reject(fn (int $id) => ($pendingAmounts[$id] ?? Money::zero())->equals($inForceAmounts[$id] ?? Money::zero()));

        $changes = CostCategory::query()->whereKey($changedIds->all())->ordered()->get()
            ->map(fn (CostCategory $category): array => [
                'label' => $category->name,
                'from' => ($inForceAmounts[$category->id] ?? Money::zero())->toDisplay(),
                'to' => ($pendingAmounts[$category->id] ?? Money::zero())->toDisplay(),
            ]);

        $decimals = fn (array $amounts): array => array_map(fn (Money $amount): string => $amount->toDecimal(), $amounts);
        $allocationsChanged = $decimals($this->position->siteAllocations($pending)) != $decimals($this->position->siteAllocations($inForce));
        $inForceTotal = $inForce === null ? Money::zero() : Money::of($inForce->total_amount);

        return [
            'id' => $pending->id,
            'reference' => $pending->reference,
            'short_name' => $pending->shortName(),
            'status' => $pending->status->display(),
            'is_original' => $inForce === null,
            'reason' => $pending->reason,
            'proposed_by' => $pending->proposer->name,
            'submitted_on' => $pending->submitted_at?->format($dateFormat),
            'changes' => $changes,
            'allocations_changed' => $allocationsChanged,
            'net_change' => Money::of($pending->total_amount)->minus($inForceTotal)->toChangeDisplay(),
            'total' => Money::of($pending->total_amount)->toDisplay(),
            'approvers' => $this->approvers($pending),
            'can' => [
                'edit' => $user->can('update', $pending),
                'decide' => $user->can('decide', $pending),
            ],
        ];
    }

    /**
     * Who could decide the revision: anyone holding budgets.approve who can
     * see the project, except the person who proposed it (BudgetRevisionPolicy).
     *
     * @return array<int, string>
     */
    private function approvers(BudgetRevision $pending): array
    {
        return $this->holders->users('budgets.approve')
            ->reject(fn (User $approver) => $approver->id === $pending->proposed_by)
            ->filter(fn (User $approver) => $pending->project->isVisibleTo($approver))
            ->pluck('name')
            ->values()
            ->all();
    }

    /**
     * The selected revision's allocation to sites. Sites the user cannot see
     * are summed into one row, so the total still agrees with the budget.
     *
     * @return array{rows: array<int, array<string, mixed>>, total: array<string, mixed>|null}
     */
    private function siteTable(Project $project, ?BudgetRevision $selected, User $user): array
    {
        if ($selected === null) {
            return ['rows' => [], 'total' => null];
        }

        $allocations = $this->position->siteAllocations($selected);
        $visibleSites = Site::query()->whereBelongsTo($project)->visibleTo($user)->orderBy('reference')->get();

        $rows = $visibleSites->map(fn (Site $site): array => [
            'key' => "site-{$site->id}",
            'label' => $site->label(),
            'muted' => false,
            'allocated' => ($allocations[$site->id] ?? Money::zero())->toDisplay(),
        ])->all();

        $hidden = Money::sum(array_diff_key($allocations, $visibleSites->keyBy('id')->all()));

        if (! $hidden->isZero()) {
            $rows[] = ['key' => 'other', 'label' => 'Other sites', 'muted' => true, 'allocated' => $hidden->toDisplay()];
        }

        $total = Money::of($selected->total_amount);

        $rows[] = [
            'key' => 'unallocated',
            'label' => 'Not allocated',
            'muted' => true,
            'allocated' => $total->minus(Money::sum($allocations))->toDisplay(),
        ];

        return ['rows' => $rows, 'total' => ['allocated' => $total->toDisplay()]];
    }

    /**
     * A change for the in-progress column: blank where nothing changes, as
     * the design shows it.
     *
     * @return array{amount: string, formatted: string, negative: bool}|null
     */
    private function changeOrNull(Money $change): ?array
    {
        return $change->isZero() ? null : $change->toChangeDisplay();
    }
}
