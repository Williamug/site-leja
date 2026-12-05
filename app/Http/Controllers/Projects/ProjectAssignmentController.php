<?php

namespace App\Http\Controllers\Projects;

use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\StoreProjectAssignmentRequest;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\Site;
use App\Models\User;
use App\Services\Projects\ProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class ProjectAssignmentController extends Controller
{
    public function __construct(private ProjectService $projects) {}

    public function store(StoreProjectAssignmentRequest $request, Project $project): RedirectResponse
    {
        $person = User::query()->inCompany()->findOrFail($request->integer('user_id'));
        $site = $request->filled('site_id') ? Site::query()->findOrFail($request->integer('site_id')) : null;

        $this->projects->assign($project, $person, $site, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$person->name} assigned."]);

        return to_route('projects.sites.index', $project);
    }

    public function destroy(Request $request, Project $project, ProjectAssignment $assignment): RedirectResponse
    {
        Gate::authorize('assign', $project);

        $assignment->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Assignment removed.']);

        return to_route('projects.sites.index', $project);
    }
}
