<?php

namespace App\Http\Controllers\Budgets;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Projects\ProjectHeader;
use App\Http\Requests\Budgets\UpdateBudgetRevisionRequest;
use App\Models\BudgetRevision;
use App\Models\CostCategory;
use App\Models\Project;
use App\Models\Site;
use App\Services\Budgets\BudgetService;
use App\Services\Reporting\ProjectPosition;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A budget revision's workflow: open a draft, change its lines and site
 * allocations, submit it, and approve or reject it (D5). The rules live in
 * BudgetService; this controller authorizes and routes.
 */
class BudgetRevisionController extends Controller
{
    public function __construct(private BudgetService $budgets, private ProjectPosition $position) {}

    public function store(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('proposeBudget', $project);

        $revision = $this->budgets->openDraft($project, $request->user());

        return to_route('projects.budget.revisions.edit', [$project, $revision]);
    }

    /**
     * The draft's amounts, one row per cost category and per site, beside
     * the budget in force they started from.
     */
    public function edit(Request $request, Project $project, BudgetRevision $budgetRevision): Response
    {
        Gate::authorize('update', $budgetRevision);

        $inForce = $project->budgetInForce();
        $draftAmounts = $this->position->categoryAmounts($budgetRevision);
        $inForceAmounts = $this->position->categoryAmounts($inForce);
        $draftAllocations = $this->position->siteAllocations($budgetRevision);
        $inForceAllocations = $this->position->siteAllocations($inForce);

        $categories = CostCategory::query()
            ->where(fn ($query) => $query->selectable()->orWhereIn('id', array_keys($draftAmounts)))
            ->ordered()
            ->get();

        $sites = Site::query()->whereBelongsTo($project)->orderBy('reference')->get();

        return Inertia::render('budgets/EditRevision', [
            'project' => ProjectHeader::for($project, $request->user()),
            'revision' => [
                'id' => $budgetRevision->id,
                'reference' => $budgetRevision->reference,
                'short_name' => $budgetRevision->shortName(),
                'is_original' => $inForce === null,
                'in_force_name' => $inForce?->shortName(),
                'total' => Money::of($budgetRevision->total_amount)->toDisplay(),
                'allocated' => Money::sum($draftAllocations)->toDisplay(),
                'in_force_total' => $inForce === null ? null : Money::of($inForce->total_amount)->toDisplay(),
            ],
            'categories' => $categories->map(fn (CostCategory $category): array => [
                'id' => $category->id,
                'code' => $category->code,
                'name' => $category->name,
                'in_force' => isset($inForceAmounts[$category->id]) ? $inForceAmounts[$category->id]->toDisplay() : null,
                'amount' => isset($draftAmounts[$category->id]) ? $draftAmounts[$category->id]->toInput() : '',
            ]),
            'sites' => $sites->map(fn (Site $site): array => [
                'id' => $site->id,
                'label' => $site->label(),
                'in_force' => isset($inForceAllocations[$site->id]) ? $inForceAllocations[$site->id]->toDisplay() : null,
                'amount' => isset($draftAllocations[$site->id]) ? $draftAllocations[$site->id]->toInput() : '',
            ]),
        ]);
    }

    public function update(UpdateBudgetRevisionRequest $request, Project $project, BudgetRevision $budgetRevision): RedirectResponse
    {
        $this->budgets->saveDraft($budgetRevision, $request->categoryAmounts(), $request->siteAmounts());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$budgetRevision->reference} saved."]);

        return to_route('projects.budget', $project);
    }

    public function submit(Request $request, Project $project, BudgetRevision $budgetRevision): RedirectResponse
    {
        Gate::authorize('update', $budgetRevision);

        $validated = $request->validate(['reason' => ['nullable', 'string', 'max:2000']]);

        $this->budgets->submit($budgetRevision, $validated['reason'] ?? null);

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$budgetRevision->reference} submitted for approval."]);

        return to_route('projects.budget', $project);
    }

    public function approve(Request $request, Project $project, BudgetRevision $budgetRevision): RedirectResponse
    {
        Gate::authorize('decide', $budgetRevision);

        $validated = $request->validate(['comment' => ['nullable', 'string', 'max:2000']]);

        $this->budgets->approve($budgetRevision, $request->user(), $validated['comment'] ?? null);

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$budgetRevision->reference} approved. It is now the budget in force."]);

        return to_route('projects.budget', $project);
    }

    public function reject(Request $request, Project $project, BudgetRevision $budgetRevision): RedirectResponse
    {
        Gate::authorize('decide', $budgetRevision);

        $validated = $request->validate(
            ['comment' => ['required', 'string', 'max:2000']],
            ['comment.required' => 'Give the reason for rejecting this revision.'],
        );

        $this->budgets->reject($budgetRevision, $request->user(), $validated['comment']);

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$budgetRevision->reference} rejected."]);

        return to_route('projects.budget', $project);
    }
}
