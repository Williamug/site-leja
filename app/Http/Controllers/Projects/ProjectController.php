<?php

namespace App\Http\Controllers\Projects;

use App\Enums\ContractType;
use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\StoreProjectRequest;
use App\Http\Requests\Projects\UpdateProjectRequest;
use App\Models\BudgetRevision;
use App\Models\CostCategory;
use App\Models\Project;
use App\Models\Site;
use App\Services\Projects\ProjectService;
use App\Services\Reporting\ProjectPosition;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function __construct(private ProjectService $projects) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Project::class);

        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(ProjectStatus::class)],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $user = $request->user();

        $projects = Project::query()
            ->visibleTo($user)
            ->with('projectManager:id,name')
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(
                fn (Builder $query) => $query
                    ->where('reference', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('client_name', 'like', "%{$search}%")
            ))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Project $project): array => [
                'id' => $project->id,
                'reference' => $project->reference,
                'name' => $project->name,
                'client_name' => $project->client_name,
                'project_manager' => $project->projectManager?->name,
                'contract_value' => $project->contract_value === null ? null : Money::of($project->contract_value)->toDisplay(),
                'status' => $project->status->display(),
            ]);

        return Inertia::render('projects/Index', [
            'projects' => $projects,
            'filters' => ['status' => $filters['status'] ?? null, 'search' => $filters['search'] ?? null],
            'statuses' => ProjectStatus::options(),
            'can' => ['create' => $user->can('create', Project::class)],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Project::class);

        return Inertia::render('projects/Create', [
            'people' => PeopleOptions::all(),
            'statuses' => ProjectStatus::options(),
            'contractTypes' => ContractType::options(),
        ]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $project = $this->projects->create($request->validated(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$project->reference} created."]);

        return to_route('projects.show', $project);
    }

    /**
     * The project Overview (design: ProjectDashboard). Budget, cost, request,
     * advance and stock figures fill in as their modules are built; the site
     * switcher narrows the page to one site.
     */
    public function show(Request $request, Project $project, ProjectPosition $position): Response
    {
        Gate::authorize('view', $project);

        $user = $request->user();
        $canViewBudget = $user->can('viewBudget', $project);
        $summary = $canViewBudget ? $position->summary($project) : null;
        $inForce = $summary['revised_revision'] ?? null;
        $allocations = $position->siteAllocations($inForce);

        $sites = Site::query()
            ->whereBelongsTo($project)
            ->visibleTo($user)
            ->with('siteManager:id,name')
            ->orderBy('reference')
            ->get();

        $selectedSite = $sites->firstWhere('id', $request->integer('site'));

        return Inertia::render('projects/Show', [
            'project' => ProjectHeader::for($project, $user),
            'siteOptions' => $sites->map(fn (Site $site): array => ['value' => $site->id, 'label' => $site->label()]),
            'selectedSiteId' => $selectedSite?->id,
            'budget' => $summary === null ? null : $this->budgetOverview($summary, $position, $user->company->date_format),
            'sites' => $sites
                ->when($selectedSite, fn ($all) => $all->where('id', $selectedSite->id))
                ->values()
                ->map(fn (Site $site): array => [
                    'id' => $site->id,
                    'label' => $site->label(),
                    'site_manager' => $site->siteManager?->name,
                    'status' => $site->status->display(),
                    'allocation' => $inForce === null ? null : ($allocations[$site->id] ?? Money::zero())->toDisplay(),
                ]),
        ]);
    }

    /**
     * The Overview's budget strip and category table (design:
     * ProjectDashboard), from ProjectPosition like the Budget tab.
     *
     * @param  array<string, mixed>  $summary  ProjectPosition::summary()
     * @return array<string, mixed>
     */
    private function budgetOverview(array $summary, ProjectPosition $position, string $dateFormat): array
    {
        /** @var BudgetRevision|null $original */
        $original = $summary['original_revision'];
        /** @var BudgetRevision|null $revised */
        $revised = $summary['revised_revision'];

        if ($revised === null) {
            return ['approved' => false];
        }

        $amounts = $position->categoryAmounts($revised);
        $change = Money::of($revised->total_amount)->minus($original->total_amount);

        return [
            'approved' => true,
            'original' => $summary['original']->toDisplay(),
            'original_note' => 'Approved '.$original->decided_at?->format($dateFormat),
            'revised' => $summary['revised']->toDisplay(),
            'revised_label' => $revised->is($original) ? 'Revised budget' : "Revised budget · {$revised->shortName()}",
            'revised_note' => $revised->is($original) ? 'No revisions yet' : $change->formatChange().' · '.$revised->decided_at?->format($dateFormat),
            'actual' => $summary['actual']?->toDisplay(),
            'committed' => $summary['committed']?->toDisplay(),
            'remaining' => $summary['remaining']?->toDisplay(),
            'categories' => CostCategory::query()->whereKey(array_keys($amounts))->ordered()->get()
                ->map(fn (CostCategory $category): array => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'budget' => $amounts[$category->id]->toDisplay(),
                ]),
            'total' => Money::of($revised->total_amount)->toDisplay(),
        ];
    }

    public function edit(Request $request, Project $project): Response
    {
        Gate::authorize('update', $project);

        return Inertia::render('projects/Edit', [
            'project' => [
                'id' => $project->id,
                'reference' => $project->reference,
                'name' => $project->name,
                'client_name' => $project->client_name,
                'description' => $project->description,
                'location' => $project->location,
                'contract_value' => $project->contract_value === null ? '' : Money::of($project->contract_value)->toDecimal(0),
                'start_date' => $project->start_date?->toDateString(),
                'expected_completion_date' => $project->expected_completion_date?->toDateString(),
                'project_manager_id' => $project->project_manager_id,
                'status' => $project->status->value,
                'contract_number' => $project->contract_number,
                'consultant_name' => $project->consultant_name,
                'contract_type' => $project->contract_type?->value,
                'contract_value_includes_vat' => $project->contract_value_includes_vat,
                'retention_percent' => $project->retention_percent,
                'defects_liability_months' => $project->defects_liability_months,
                'advance_payment_amount' => $project->advance_payment_amount === null ? '' : Money::of($project->advance_payment_amount)->toDecimal(0),
                'advance_recovery_percent' => $project->advance_recovery_percent,
                'revised_completion_date' => $project->revised_completion_date?->toDateString(),
                'actual_completion_date' => $project->actual_completion_date?->toDateString(),
            ],
            'people' => PeopleOptions::all(),
            'statuses' => ProjectStatus::options(),
            'contractTypes' => ContractType::options(),
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $project->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$project->reference} updated."]);

        return to_route('projects.contract', $project);
    }
}
