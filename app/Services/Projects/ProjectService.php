<?php

namespace App\Services\Projects;

use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\Site;
use App\Models\User;
use App\Services\References\ReferenceGenerator;
use Illuminate\Support\Facades\DB;

/**
 * Creates projects and sites with their references, and manages who is
 * assigned to them. References are allocated in the same transaction as the
 * record, so a failed save never skips a number.
 */
class ProjectService
{
    public function __construct(private ReferenceGenerator $references) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, User $creator): Project
    {
        return DB::transaction(function () use ($attributes, $creator): Project {
            $project = new Project($attributes);
            $project->reference = $this->references->next('PRJ');
            $project->created_by = $creator->id;
            $project->save();

            return $project;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function addSite(Project $project, array $attributes): Site
    {
        return DB::transaction(function () use ($project, $attributes): Site {
            $site = new Site($attributes);
            $site->project_id = $project->id;
            $site->reference = $this->references->next("{$project->reference}-S", 2, separator: '');
            $site->save();

            return $site;
        });
    }

    /**
     * Give a person access to the whole project, or to one of its sites.
     * Assigning the same person to the same scope twice changes nothing.
     */
    public function assign(Project $project, User $user, ?Site $site, User $assignedBy): ProjectAssignment
    {
        $existing = ProjectAssignment::query()
            ->where('project_id', $project->id)
            ->where('site_id', $site?->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $assignment = new ProjectAssignment;
        $assignment->forceFill([
            'project_id' => $project->id,
            'site_id' => $site?->id,
            'user_id' => $user->id,
            'assigned_by' => $assignedBy->id,
        ])->save();

        return $assignment;
    }
}
