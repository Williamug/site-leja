<?php

namespace App\Policies;

use App\Models\Site;
use App\Models\User;

class SitePolicy
{
    /**
     * A site-level assignment reaches only that site (D9).
     */
    public function update(User $user, Site $site): bool
    {
        return $user->can('sites.edit') && $site->isVisibleTo($user);
    }
}
