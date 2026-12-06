<?php

namespace App\Models;

use App\Enums\ContractType;
use App\Enums\ProjectStatus;
use App\Models\Concerns\BelongsToCompany;
use Carbon\CarbonInterface;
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
 * @property string|null $contract_number
 * @property string|null $consultant_name
 * @property ContractType|null $contract_type
 * @property string|null $description
 * @property string|null $location
 * @property numeric-string|null $contract_value
 * @property bool $contract_value_includes_vat
 * @property numeric-string|null $retention_percent
 * @property int|null $defects_liability_months
 * @property numeric-string|null $advance_payment_amount
 * @property numeric-string|null $advance_recovery_percent
 * @property Carbon|null $start_date
 * @property Carbon|null $expected_completion_date
 * @property Carbon|null $revised_completion_date
 * @property Carbon|null $actual_completion_date
 * @property int|null $project_manager_id
 * @property ProjectStatus $status
 * @property int $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'name', 'client_name', 'description', 'location', 'contract_value',
    'start_date', 'expected_completion_date', 'project_manager_id', 'status',
    'contract_number', 'consultant_name', 'contract_type', 'contract_value_includes_vat',
    'retention_percent', 'defects_liability_months', 'advance_payment_amount',
    'advance_recovery_percent', 'revised_completion_date', 'actual_completion_date',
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
        'contract_value_includes_vat' => true,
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
            'contract_type' => ContractType::class,
            'contract_value_includes_vat' => 'boolean',
            'retention_percent' => 'decimal:2',
            'defects_liability_months' => 'integer',
            'advance_payment_amount' => 'decimal:2',
            'advance_recovery_percent' => 'decimal:2',
            'revised_completion_date' => 'date',
            'actual_completion_date' => 'date',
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
     * @return HasMany<ProjectGuarantee, $this>
     */
    public function guarantees(): HasMany
    {
        return $this->hasMany(ProjectGuarantee::class);
    }

    /**
     * @return HasMany<BudgetRevision, $this>
     */
    public function budgetRevisions(): HasMany
    {
        return $this->hasMany(BudgetRevision::class);
    }

    /**
     * The original budget: the first approved revision (normally Rev 0).
     */
    public function originalBudget(): ?BudgetRevision
    {
        return $this->budgetRevisions()->approved()->orderBy('revision_number')->first();
    }

    /**
     * The budget in force: the latest approved revision. Null until the
     * original budget is approved.
     */
    public function budgetInForce(): ?BudgetRevision
    {
        return $this->budgetRevisions()->approved()->orderByDesc('revision_number')->first();
    }

    /**
     * The number in the project's reference: "0012" for PRJ-0012. Budget
     * revisions are numbered from it (REV-0012-01).
     */
    public function referenceNumber(): string
    {
        return str($this->reference)->afterLast('-')->toString();
    }

    /**
     * The completion date the project is now working to: the revised date
     * once an extension of time is granted, otherwise the contract date.
     */
    public function targetCompletionDate(): ?CarbonInterface
    {
        return $this->revised_completion_date ?? $this->expected_completion_date;
    }

    /**
     * When the defects liability period ends: the stated number of months
     * after practical completion. Unknown until the project is complete.
     */
    public function defectsLiabilityEndsOn(): ?CarbonInterface
    {
        if ($this->actual_completion_date === null || $this->defects_liability_months === null) {
            return null;
        }

        return $this->actual_completion_date->addMonthsNoOverflow($this->defects_liability_months);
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
