<?php

namespace App\Policies;

use App\Models\BudgetRevision;
use App\Models\User;

/**
 * Proposing and deciding are separate abilities held by separate people
 * (D5): nobody decides a revision they proposed. BudgetService checks the
 * revision's status again under a lock; these checks decide what the user
 * is offered and refuse direct requests.
 */
class BudgetRevisionPolicy
{
    /**
     * Change a draft's lines, or submit it.
     */
    public function update(User $user, BudgetRevision $revision): bool
    {
        return $revision->isDraft()
            && $user->can('budgets.propose')
            && $revision->project->isVisibleTo($user);
    }

    /**
     * Approve or reject a submitted revision.
     */
    public function decide(User $user, BudgetRevision $revision): bool
    {
        return $revision->isSubmitted()
            && $revision->proposed_by !== $user->id
            && $user->can('budgets.approve')
            && $revision->project->isVisibleTo($user);
    }
}
