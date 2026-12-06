<?php

namespace App\Http\Controllers\Projects;

use App\Enums\SiteStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\StoreSiteRequest;
use App\Http\Requests\Projects\UpdateSiteRequest;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\Site;
use App\Services\Projects\ProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProjectSiteController extends Controller
{
    public function __construct(private ProjectService $projects) {}

    /**
     * The project's Sites tab: its sites and the people assigned to it.
     */
    public function index(Request $request, Project $project): Response
    {
        Gate::authorize('viewSites', $project);

        $user = $request->user();

        $sites = Site::query()
            ->whereBelongsTo($project)
            ->visibleTo($user)
            ->with('siteManager:id,name')
            ->orderBy('reference')
            ->get();

        $assignments = $project->assignments()
            ->with(['user:id,name,role_id', 'user.role:id,name', 'site:id,code,name'])
            ->get()
            ->sortBy(fn (ProjectAssignment $assignment) => $assignment->user->name)
            ->values();

        $canEditAnySite = $sites->contains(fn (Site $site) => $user->can('update', $site));
        $header = ProjectHeader::for($project, $user);

        return Inertia::render('projects/Sites', [
            'project' => $header,
            'sites' => $sites->map(fn (Site $site): array => [
                'id' => $site->id,
                'reference' => $site->reference,
                'code' => $site->code,
                'name' => $site->name,
                'location' => $site->location,
                'site_manager_id' => $site->site_manager_id,
                'site_manager' => $site->siteManager?->name,
                'status' => $site->status->display(),
                'can_edit' => $user->can('update', $site),
            ]),
            'assignments' => $assignments->map(fn (ProjectAssignment $assignment): array => [
                'id' => $assignment->id,
                'user' => $assignment->user->name,
                'role' => $assignment->user->role?->name,
                'scope' => $assignment->site?->label() ?? 'Whole project',
            ]),
            'people' => $header['can']['assign'] || $header['can']['addSite'] || $canEditAnySite ? PeopleOptions::all() : [],
            'siteStatuses' => SiteStatus::options(),
        ]);
    }

    public function store(StoreSiteRequest $request, Project $project): RedirectResponse
    {
        $site = $this->projects->addSite($project, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Site {$site->label()} added."]);

        return to_route('projects.sites.index', $project);
    }

    public function update(UpdateSiteRequest $request, Project $project, Site $site): RedirectResponse
    {
        $site->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Site {$site->label()} updated."]);

        return to_route('projects.sites.index', $project);
    }
}
