<?php

namespace App\Models;

use App\Models\Attributes\AuditedElsewhere;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * A row mirroring one PermissionCatalogue ability, so roles can hold it.
 *
 * The catalogue is the source of truth; these rows are synchronised from it.
 *
 * @property int $id
 * @property string $name
 * @property string $module
 * @property string $verb
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[AuditedElsewhere('A copy of PermissionCatalogue, kept in step by provisioning; the catalogue lives in code and its history in git.')]
#[Fillable(['name', 'module', 'verb', 'description'])]
class Permission extends Model
{
    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }
}
