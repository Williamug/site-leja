<?php

namespace App\Models;

use App\Enums\SiteStatus;
use App\Models\Concerns\BelongsToCompany;
use Database\Factories\SiteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Williamug\Audited\Traits\Auditable;

/**
 * A construction site or work location within a project (PRD §5.3).
 *
 * @property int $id
 * @property int $company_id
 * @property int $project_id
 * @property string $reference
 * @property string|null $code
 * @property string $name
 * @property string|null $location
 * @property int|null $site_manager_id
 * @property SiteStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['code', 'name', 'location', 'site_manager_id', 'status'])]
class Site extends Model
{
    /** @use HasFactory<SiteFactory> */
    use Auditable, BelongsToCompany, HasFactory;

    protected string $auditModule = 'Sites';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SiteStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function siteManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'site_manager_id');
    }

    /**
     * Sites the user may see (D9): every site with projects.view-all;
     * otherwise sites they manage, sites of projects they manage, and sites
     * covered by an assignment (to the whole project, or to that site).
     *
     * @param  Builder<Site>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if ($user->can('projects.view-all')) {
            return;
        }

        $query->where(function (Builder $query) use ($user): void {
            $query->where('site_manager_id', $user->id)
                ->orWhereHas('project', fn (Builder $project) => $project->where('project_manager_id', $user->id))
                ->orWhereExists(fn (QueryBuilder $assignment) => $assignment
                    ->from('project_assignments')
                    ->whereColumn('project_assignments.project_id', 'sites.project_id')
                    ->where('project_assignments.user_id', $user->id)
                    ->where(fn (QueryBuilder $scope) => $scope
                        ->whereNull('project_assignments.site_id')
                        ->orWhereColumn('project_assignments.site_id', 'sites.id')));
        });
    }

    public function isVisibleTo(User $user): bool
    {
        return static::query()->visibleTo($user)->whereKey($this->getKey())->exists();
    }

    /**
     * How the site is named everywhere: "B1 · Main block".
     */
    public function label(): string
    {
        return $this->code === null ? $this->name : "{$this->code} · {$this->name}";
    }

    public function acceptsSpending(): bool
    {
        return $this->status === SiteStatus::Active;
    }

    public function auditLabel(): string
    {
        return "Site {$this->reference} {$this->name}";
    }
}
