<?php

namespace App\Services\Budgets;

use App\Enums\BudgetRevisionStatus;
use App\Models\BudgetRevision;
use App\Models\Project;
use App\Models\User;
use App\Support\AuditTrail;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only way a project budget changes (D5, DATABASE.md §4).
 *
 * The Project Manager opens a draft revision, which starts as a copy of the
 * budget in force, changes its lines and site allocations, and submits it
 * with a reason. Someone holding budgets.approve (by default the Director),
 * other than the proposer, approves or rejects it. Approved revisions are
 * never changed again, so the original budget, every revision and the
 * budget in force can always be read back.
 *
 * A project has at most one draft or submitted revision at a time. Each
 * workflow step locks the rows it depends on, so two people acting at once
 * cannot open two drafts or decide the same revision twice.
 */
class BudgetService
{
    /**
     * Open the next revision as a draft, copying the budget in force. The
     * first revision of a project (Rev 0) proposes its original budget.
     */
    public function openDraft(Project $project, User $proposer): BudgetRevision
    {
        return DB::transaction(function () use ($project, $proposer): BudgetRevision {
            Project::query()->whereKey($project->id)->lockForUpdate()->first();

            if ($project->budgetRevisions()->pending()->exists()) {
                throw ValidationException::withMessages([
                    'revision' => 'This project already has a budget revision in progress. Finish or decide it first.',
                ]);
            }

            $number = $project->budgetRevisions()->max('revision_number');
            $number = $number === null ? 0 : $number + 1;
            $inForce = $project->budgetInForce();

            $revision = new BudgetRevision;
            $revision->forceFill([
                'project_id' => $project->id,
                'revision_number' => $number,
                'reference' => sprintf('REV-%s-%02d', $project->referenceNumber(), $number),
                'proposed_by' => $proposer->id,
                'total_amount' => $inForce->total_amount ?? '0.00',
            ])->save();

            if ($inForce !== null) {
                $revision->lines()->createMany($inForce->lines()->get(['cost_category_id', 'amount', 'note'])->toArray());
                $revision->siteAllocations()->createMany($inForce->siteAllocations()->get(['site_id', 'amount'])->toArray());
            }

            AuditTrail::record('budgets.propose', "Opened budget revision {$revision->reference}.", $revision);

            return $revision;
        });
    }

    /**
     * Replace a draft's lines and site allocations. Amounts of zero are left
     * out: a category or site without a line has nothing budgeted.
     *
     * @param  array<int, string>  $categoryAmounts  cost_category_id => decimal amount
     * @param  array<int, string>  $siteAmounts  site_id => decimal amount
     */
    public function saveDraft(BudgetRevision $revision, array $categoryAmounts, array $siteAmounts): BudgetRevision
    {
        return DB::transaction(function () use ($revision, $categoryAmounts, $siteAmounts): BudgetRevision {
            $revision = $this->lockInStatus($revision, BudgetRevisionStatus::Draft);

            $total = Money::sum($categoryAmounts);
            $allocated = Money::sum($siteAmounts);

            if ($allocated->isGreaterThan($total)) {
                throw ValidationException::withMessages([
                    'allocations' => "Site allocations ({$allocated->format()}) cannot be more than the budget ({$total->format()}). What is not allocated stays at project level.",
                ]);
            }

            $before = ['total_amount' => $revision->total_amount];

            $revision->lines()->delete();
            $revision->siteAllocations()->delete();

            $revision->lines()->createMany($this->nonZeroRows($categoryAmounts, 'cost_category_id'));
            $revision->siteAllocations()->createMany($this->nonZeroRows($siteAmounts, 'site_id'));

            $revision->total_amount = $total->toDecimal();
            $revision->touch();

            AuditTrail::record(
                'budgets.propose',
                "Changed the lines of draft budget revision {$revision->reference}.",
                $revision,
                $before,
                ['total_amount' => $revision->total_amount],
            );

            return $revision;
        });
    }

    /**
     * Send a draft for approval. A reason is required for every revision
     * after the original budget, and the revision must budget something.
     */
    public function submit(BudgetRevision $revision, ?string $reason): BudgetRevision
    {
        return DB::transaction(function () use ($revision, $reason): BudgetRevision {
            $revision = $this->lockInStatus($revision, BudgetRevisionStatus::Draft);
            $reason = trim((string) $reason) === '' ? null : trim((string) $reason);

            if ($reason === null && $revision->project->budgetInForce() !== null) {
                throw ValidationException::withMessages([
                    'reason' => 'Say why the budget is being revised.',
                ]);
            }

            if (! Money::of($revision->total_amount)->isPositive()) {
                throw ValidationException::withMessages([
                    'revision' => 'Enter the budget for at least one cost category before submitting.',
                ]);
            }

            $revision->forceFill([
                'status' => BudgetRevisionStatus::Submitted,
                'reason' => $reason,
                'submitted_at' => now(),
            ])->save();

            AuditTrail::record('budgets.propose', "Submitted budget revision {$revision->reference} for approval.", $revision, null, [
                'total_amount' => $revision->total_amount,
                'reason' => $reason,
            ]);

            return $revision;
        });
    }

    /**
     * Approve a submitted revision. From now on it is the budget in force.
     */
    public function approve(BudgetRevision $revision, User $director, ?string $comment): BudgetRevision
    {
        return $this->decide($revision, $director, BudgetRevisionStatus::Approved, $comment);
    }

    /**
     * Reject a submitted revision. A reason is required, and it stays in the
     * revision history (HANDOFF rule 7).
     */
    public function reject(BudgetRevision $revision, User $director, string $comment): BudgetRevision
    {
        return $this->decide($revision, $director, BudgetRevisionStatus::Rejected, $comment);
    }

    private function decide(BudgetRevision $revision, User $director, BudgetRevisionStatus $decision, ?string $comment): BudgetRevision
    {
        return DB::transaction(function () use ($revision, $director, $decision, $comment): BudgetRevision {
            $revision = $this->lockInStatus($revision, BudgetRevisionStatus::Submitted);

            if ($revision->proposed_by === $director->id) {
                throw ValidationException::withMessages([
                    'decision' => 'You proposed this revision, so someone else must decide it.',
                ]);
            }

            $comment = trim((string) $comment) === '' ? null : trim((string) $comment);

            $revision->forceFill([
                'status' => $decision,
                'decided_by' => $director->id,
                'decided_at' => now(),
                'decision_comment' => $comment,
            ])->save();

            $verb = $decision === BudgetRevisionStatus::Approved ? 'Approved' : 'Rejected';

            AuditTrail::record('budgets.approve', "{$verb} budget revision {$revision->reference}.", $revision, ['status' => 'submitted'], [
                'status' => $decision->value,
                'total_amount' => $revision->total_amount,
                'comment' => $comment,
            ]);

            return $revision;
        });
    }

    /**
     * Re-read the revision under a row lock and check it is still in the
     * status the step needs: someone may have acted on it meanwhile.
     */
    private function lockInStatus(BudgetRevision $revision, BudgetRevisionStatus $expected): BudgetRevision
    {
        $locked = BudgetRevision::query()->whereKey($revision->id)->lockForUpdate()->firstOrFail();

        if ($locked->status !== $expected) {
            throw ValidationException::withMessages([
                'revision' => "{$locked->reference} is {$locked->status->label()}, so this cannot be done now.",
            ]);
        }

        return $locked;
    }

    /**
     * @param  array<int, string>  $amounts
     * @return array<int, array<string, int|string>>
     */
    private function nonZeroRows(array $amounts, string $key): array
    {
        $rows = [];

        foreach ($amounts as $id => $amount) {
            $money = Money::of($amount);

            if (! $money->isZero()) {
                $rows[] = [$key => (int) $id, 'amount' => $money->toDecimal()];
            }
        }

        return $rows;
    }
}
