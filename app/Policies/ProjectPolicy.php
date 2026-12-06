<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

/**
 * Every check is the ability and the project access rule together (D9):
 * holding projects.edit does not reach a project the user cannot see.
 */
class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('projects.view');
    }

    public function view(User $user, Project $project): bool
    {
        return $user->can('projects.view') && $project->isVisibleTo($user);
    }

    public function create(User $user): bool
    {
        return $user->can('projects.create');
    }

    public function update(User $user, Project $project): bool
    {
        return $user->can('projects.edit') && $project->isVisibleTo($user);
    }

    /**
     * Assign people to the project or one of its sites.
     */
    public function assign(User $user, Project $project): bool
    {
        return $user->can('projects.assign') && $project->isVisibleTo($user);
    }

    public function addSite(User $user, Project $project): bool
    {
        return $user->can('sites.create') && $project->isVisibleTo($user);
    }

    /**
     * The project's Sites tab.
     */
    public function viewSites(User $user, Project $project): bool
    {
        return $user->can('sites.view') && $project->isVisibleTo($user);
    }

    public function viewBudget(User $user, Project $project): bool
    {
        return $user->can('budgets.view') && $project->isVisibleTo($user);
    }

    /**
     * Open a new budget revision (D5: the Project Manager proposes).
     */
    public function proposeBudget(User $user, Project $project): bool
    {
        return $user->can('budgets.propose') && $project->isVisibleTo($user);
    }
}
