<?php

namespace App\Http\Controllers\Projects;

use App\Models\Project;
use App\Models\ProjectGuarantee;
use App\Models\Site;
use App\Models\User;
use App\Support\Money;

/**
 * The project page header every project tab shares (design: ProjectDashboard):
 * reference, name, status, the context strip (client, location, contract
 * value, schedule, PM), and what the user may do.
 */
class ProjectHeader
{
    /**
     * @return array<string, mixed>
     */
    public static function for(Project $project, User $user): array
    {
        $dateFormat = $user->company->date_format;
        $project->loadMissing('projectManager:id,name');

        $start = $project->start_date?->format($dateFormat);
        $end = $project->targetCompletionDate()?->format($dateFormat);

        return [
            'id' => $project->id,
            'reference' => $project->reference,
            'name' => $project->name,
            'status' => $project->status->display(),
            'client_name' => $project->client_name,
            'location' => $project->location,
            'contract_value' => $project->contract_value === null ? null : Money::of($project->contract_value)->toDisplay(),
            'schedule' => $start === null && $end === null ? null : ($start ?? 'Not set').' – '.($end ?? 'Not set'),
            'schedule_revised' => $project->revised_completion_date !== null,
            'project_manager' => $project->projectManager?->name,
            'sites_count' => Site::query()->whereBelongsTo($project)->visibleTo($user)->count(),
            'guarantees_needing_attention' => ProjectGuarantee::query()->whereBelongsTo($project)->needingAttention()->count(),
            'can' => [
                'edit' => $user->can('update', $project),
                'assign' => $user->can('assign', $project),
                'addSite' => $user->can('addSite', $project),
                'viewBudget' => $user->can('viewBudget', $project),
                'proposeBudget' => $user->can('proposeBudget', $project),
            ],
        ];
    }
}
