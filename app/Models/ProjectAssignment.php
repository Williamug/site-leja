<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Database\Factories\ProjectAssignmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Williamug\Audited\Traits\Auditable;

/**
 * Gives a person access to a project, or to one site of it (D9).
 *
 * Not mass assignable: only ProjectAssignmentController creates these, and it
 * sets every column itself.
 *
 * @property int $id
 * @property int $company_id
 * @property int $project_id
 * @property int|null $site_id
 * @property int $user_id
 * @property int $assigned_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ProjectAssignment extends Model
{
    /** @use HasFactory<ProjectAssignmentFactory> */
    use Auditable, BelongsToCompany, HasFactory;

    protected string $auditModule = 'Projects';

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function auditLabel(): string
    {
        return "Assignment of user {$this->user_id} to project {$this->project_id}";
    }
}
