<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use App\Models\Concerns\BelongsToCompany;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Williamug\Audited\Traits\Auditable;

/**
 * @property int $id
 * @property int $company_id
 * @property string $reference
 * @property string $name
 * @property string|null $client_name
 * @property string|null $description
 * @property string|null $location
 * @property numeric-string|null $contract_value
 * @property Carbon|null $start_date
 * @property Carbon|null $expected_completion_date
 * @property int|null $project_manager_id
 * @property ProjectStatus $status
 * @property int $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'name', 'client_name', 'description', 'location', 'contract_value',
    'start_date', 'expected_completion_date', 'project_manager_id', 'status',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use Auditable, BelongsToCompany, HasFactory;

    protected string $auditModule = 'Projects';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'contract_value' => 'decimal:2',
            'start_date' => 'date',
            'expected_completion_date' => 'date',
            'status' => ProjectStatus::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function projectManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'project_manager_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<Site, $this>
     */
    public function sites(): HasMany
    {
        return $this->hasMany(Site::class);
    }

    /**
     * @return HasMany<ProjectAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(ProjectAssignment::class);
    }

    /**
     * Projects the user may see (D9): every project with projects.view-all;
     * otherwise those they manage, are assigned to, or manage a site on.
     *
     * Not a global scope, because reports and services must ask for it
     * explicitly. Whether the user may see projects at all (projects.view) is
     * the policy's question.
     *
     * @param  Builder<Project>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if ($user->can('projects.view-all')) {
            return;
        }

        $query->where(function (Builder $query) use ($user): void {
            $query->where('project_manager_id', $user->id)
                ->orWhereHas('assignments', fn (Builder $assignments) => $assignments->where('user_id', $user->id))
                ->orWhereHas('sites', fn (Builder $sites) => $sites->where('site_manager_id', $user->id));
        });
    }

    public function isVisibleTo(User $user): bool
    {
        return static::query()->visibleTo($user)->whereKey($this->getKey())->exists();
    }

    /**
     * Money may be requested against the project only in these states.
     */
    public function acceptsSpending(): bool
    {
        return in_array($this->status, [ProjectStatus::Planning, ProjectStatus::Active], true);
    }

    public function auditLabel(): string
    {
        return "Project {$this->reference} {$this->name}";
    }
}
