<?php

namespace App\Http\Controllers\Projects;

use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\StoreSiteRequest;
use App\Http\Requests\Projects\UpdateSiteRequest;
use App\Models\Project;
use App\Models\Site;
use App\Services\Projects\ProjectService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ProjectSiteController extends Controller
{
    public function __construct(private ProjectService $projects) {}

    public function store(StoreSiteRequest $request, Project $project): RedirectResponse
    {
        $site = $this->projects->addSite($project, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Site {$site->reference} added."]);

        return to_route('projects.show', $project);
    }

    public function update(UpdateSiteRequest $request, Project $project, Site $site): RedirectResponse
    {
        $site->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Site {$site->reference} updated."]);

        return to_route('projects.show', $project);
    }
}
