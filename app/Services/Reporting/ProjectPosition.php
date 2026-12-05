<?php

namespace App\Services\Reporting;

use App\Models\BudgetRevision;
use App\Models\Project;
use App\Support\Money;

/**
 * The one place a project's figures are worked out (DATABASE.md §7). The
 * project Overview, the Budget page and, later, the request budget check and
 * the reports all read from here, so two screens can never disagree.
 *
 * Budget figures come from approved revisions. Actual and committed come
 * from the expense register and the request and advance modules. Until
 * those exist they are null, meaning "not tracked yet", not zero: a page
 * shows "—" rather than claim nothing was spent. Remaining and used depend
 * on them, so they are null too.
 */
class ProjectPosition
{
    /**
     * The headline figures: original → revised → actual → committed →
     * remaining.
     *
     * @return array{
     *     original_revision: BudgetRevision|null,
     *     revised_revision: BudgetRevision|null,
     *     original: Money|null,
     *     revised: Money|null,
     *     actual: Money|null,
     *     committed: Money|null,
     *     remaining: Money|null,
     * }
     */
    public function summary(Project $project): array
    {
        $original = $project->originalBudget();
        $revised = $project->budgetInForce();

        return [
            'original_revision' => $original,
            'revised_revision' => $revised,
            'original' => $original === null ? null : Money::of($original->total_amount),
            'revised' => $revised === null ? null : Money::of($revised->total_amount),
            'actual' => $this->actual($project),
            'committed' => $this->committed($project),
            'remaining' => null,
        ];
    }

    /**
     * What a revision budgets for each cost category.
     *
     * @return array<int, Money> cost_category_id => amount
     */
    public function categoryAmounts(?BudgetRevision $revision): array
    {
        if ($revision === null) {
            return [];
        }

        return $revision->lines()
            ->pluck('amount', 'cost_category_id')
            ->map(fn (string $amount): Money => Money::of($amount))
            ->all();
    }

    /**
     * What a revision allocates to each site.
     *
     * @return array<int, Money> site_id => amount
     */
    public function siteAllocations(?BudgetRevision $revision): array
    {
        if ($revision === null) {
            return [];
        }

        return $revision->siteAllocations()
            ->pluck('amount', 'site_id')
            ->map(fn (string $amount): Money => Money::of($amount))
            ->all();
    }

    /**
     * Accepted cost: the sum of the expense register. Not tracked until the
     * expense register exists.
     */
    public function actual(Project $project): ?Money
    {
        return null;
    }

    /**
     * Approved but unpaid requests plus money still with staff (D3). Not
     * tracked until the requests and advances modules exist.
     */
    public function committed(Project $project): ?Money
    {
        return null;
    }
}
