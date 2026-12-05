<?php

namespace App\Http\Controllers\Projects;

use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\ProjectGuaranteeRequest;
use App\Models\Project;
use App\Models\ProjectGuarantee;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Guarantees are never deleted: an expired or returned one is marked
 * released, so the history of what was given to the client stays.
 */
class ProjectGuaranteeController extends Controller
{
    public function store(ProjectGuaranteeRequest $request, Project $project): RedirectResponse
    {
        $guarantee = new ProjectGuarantee($request->validated());
        $guarantee->project_id = $project->id;
        $guarantee->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$guarantee->type->label()} recorded."]);

        return to_route('projects.contract', $project);
    }

    public function update(ProjectGuaranteeRequest $request, Project $project, ProjectGuarantee $guarantee): RedirectResponse
    {
        $guarantee->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$guarantee->type->label()} updated."]);

        return to_route('projects.contract', $project);
    }
}
