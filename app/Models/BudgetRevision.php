<?php

namespace App\Models;

use App\Enums\BudgetRevisionStatus;
use App\Models\Attributes\AuditedElsewhere;
use App\Models\Concerns\BelongsToCompany;
use Database\Factories\BudgetRevisionFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One version of a project's budget: a full snapshot of the amount for each
 * cost category and each site, never a delta (D5, DATABASE.md §4).
 *
 * Every change goes through BudgetService. A revision is never deleted, and
 * once approved or rejected it never changes again: the history of what was
 * proposed, by whom, why and who decided is the point.
 *
 * @property int $id
 * @property int $company_id
 * @property int $project_id
 * @property string $reference
 * @property int $revision_number
 * @property BudgetRevisionStatus $status
 * @property string|null $reason
 * @property numeric-string $total_amount
 * @property int $proposed_by
 * @property Carbon|null $submitted_at
 * @property int|null $decided_by
 * @property Carbon|null $decided_at
 * @property string|null $decision_comment
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[AuditedElsewhere('BudgetService records every step (opened, saved, submitted, approved, rejected) by name.')]
class BudgetRevision extends Model
{
    /** @use HasFactory<BudgetRevisionFactory> */
    use BelongsToCompany, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'total_amount' => '0.00',
    ];

    protected static function booted(): void
    {
        static::updating(function (BudgetRevision $revision): void {
            $original = BudgetRevisionStatus::from($revision->getRawOriginal('status'));

            if (! $original->isPending()) {
                throw new LogicException("{$revision->reference} has been decided and cannot be changed.");
            }
        });

        static::deleting(function (BudgetRevision $revision): void {
            throw new LogicException('Budget revisions are never deleted: they are the budget\'s history.');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BudgetRevisionStatus::class,
            'total_amount' => 'decimal:2',
            'revision_number' => 'integer',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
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
     * @return HasMany<BudgetRevisionLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(BudgetRevisionLine::class);
    }

    /**
     * @return HasMany<BudgetRevisionSiteAllocation, $this>
     */
    public function siteAllocations(): HasMany
    {
        return $this->hasMany(BudgetRevisionSiteAllocation::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * @param  Builder<BudgetRevision>  $query
     */
    #[Scope]
    protected function approved(Builder $query): void
    {
        $query->where('status', BudgetRevisionStatus::Approved);
    }

    /**
     * The draft or submitted revision, of which a project has at most one.
     *
     * @param  Builder<BudgetRevision>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->whereIn('status', [BudgetRevisionStatus::Draft, BudgetRevisionStatus::Submitted]);
    }

    public function isDraft(): bool
    {
        return $this->status === BudgetRevisionStatus::Draft;
    }

    public function isSubmitted(): bool
    {
        return $this->status === BudgetRevisionStatus::Submitted;
    }

    /**
     * "Rev 2", as the design names revisions in headings and columns.
     */
    public function shortName(): string
    {
        return "Rev {$this->revision_number}";
    }
}
