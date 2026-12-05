<?php

namespace App\Http\Controllers\Projects;

use App\Enums\ProjectStatus;
use App\Enums\SiteStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\StoreProjectRequest;
use App\Http\Requests\Projects\UpdateProjectRequest;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\Site;
use App\Models\User;
use App\Services\Projects\ProjectService;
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
            ->withCount('sites')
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
                'sites_count' => $project->sites_count,
                'contract_value' => $project->contract_value === null ? null : Money::of($project->contract_value)->toDisplay(),
                'status' => $this->status($project->status),
            ]);

        return Inertia::render('projects/Index', [
            'projects' => $projects,
            'filters' => ['status' => $filters['status'] ?? null, 'search' => $filters['search'] ?? null],
            'statuses' => ProjectStatus::options(),
            'can' => ['create' => $user->can('create', Project::class)],
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Project::class);

        return Inertia::render('projects/Create', [
            'people' => $this->people(),
            'statuses' => ProjectStatus::options(),
        ]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $project = $this->projects->create($request->validated(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$project->reference} created."]);

        return to_route('projects.show', $project);
    }

    public function show(Request $request, Project $project): Response
    {
        Gate::authorize('view', $project);

        $user = $request->user();
        $dateFormat = $user->company->date_format;
        $project->load(['projectManager:id,name', 'creator:id,name']);

        $sites = Site::query()
            ->whereBelongsTo($project)
            ->visibleTo($user)
            ->with('siteManager:id,name')
            ->orderBy('reference')
            ->get();

        $assignments = $project->assignments()
            ->with(['user:id,name,role_id', 'user.role:id,name', 'site:id,reference,name'])
            ->get()
            ->sortBy(fn (ProjectAssignment $assignment) => $assignment->user->name)
            ->values();

        $canAssign = $user->can('assign', $project);
        $canAddSite = $user->can('addSite', $project);

        return Inertia::render('projects/Show', [
            'project' => [
                'id' => $project->id,
                'reference' => $project->reference,
                'name' => $project->name,
                'client_name' => $project->client_name,
                'description' => $project->description,
                'location' => $project->location,
                'contract_value' => $project->contract_value === null ? null : Money::of($project->contract_value)->toDisplay(),
                'start_date' => $project->start_date?->format($dateFormat),
                'expected_completion_date' => $project->expected_completion_date?->format($dateFormat),
                'project_manager' => $project->projectManager?->name,
                'created_by' => $project->creator->name,
                'created_at' => $project->created_at?->format($dateFormat),
                'status' => $this->status($project->status),
            ],
            'sites' => $sites->map(fn (Site $site): array => [
                'id' => $site->id,
                'reference' => $site->reference,
                'name' => $site->name,
                'location' => $site->location,
                'site_manager_id' => $site->site_manager_id,
                'site_manager' => $site->siteManager?->name,
                'status' => ['value' => $site->status->value, 'label' => $site->status->label(), 'tone' => $site->status->tone()],
                'can_edit' => $user->can('update', $site),
            ]),
            'assignments' => $assignments->map(fn (ProjectAssignment $assignment): array => [
                'id' => $assignment->id,
                'user' => $assignment->user->name,
                'role' => $assignment->user->role?->name,
                'scope' => $assignment->site ? "{$assignment->site->reference} · {$assignment->site->name}" : 'Whole project',
            ]),
            'people' => $canAssign || $canAddSite || $sites->contains(fn (Site $site) => $user->can('update', $site)) ? $this->people() : [],
            'siteStatuses' => SiteStatus::options(),
            'can' => [
                'edit' => $user->can('update', $project),
                'assign' => $canAssign,
                'addSite' => $canAddSite,
            ],
        ]);
    }

    public function edit(Project $project): Response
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
            ],
            'people' => $this->people(),
            'statuses' => ProjectStatus::options(),
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $project->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$project->reference} updated."]);

        return to_route('projects.show', $project);
    }

    /**
     * Active people in the company, for manager and assignment pickers.
     *
     * @return array<int, array{id: int, name: string, role: string|null}>
     */
    private function people(): array
    {
        return User::query()
            ->inCompany()
            ->where('is_active', true)
            ->with('role:id,name')
            ->orderBy('name')
            ->get(['id', 'name', 'role_id'])
            ->map(fn (User $person): array => ['id' => $person->id, 'name' => $person->name, 'role' => $person->role?->name])
            ->all();
    }

    /**
     * @return array{value: string, label: string, tone: string}
     */
    private function status(ProjectStatus $status): array
    {
        return ['value' => $status->value, 'label' => $status->label(), 'tone' => $status->tone()];
    }
}
