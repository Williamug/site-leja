<?php

namespace App\Models;

use App\Models\Attributes\AuditedElsewhere;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The part of a budget revision allocated to one site (D5). Allocations are
 * optional, and what they leave unallocated stays at project level. Written
 * only by BudgetService, and only while the revision is a draft.
 *
 * Reached only through its revision, which carries the company.
 *
 * @property int $id
 * @property int $budget_revision_id
 * @property int $site_id
 * @property numeric-string $amount
 */
#[AuditedElsewhere('Part of its revision\'s snapshot: BudgetService records each change to a draft\'s allocations as one entry on the revision.')]
#[Fillable(['site_id', 'amount'])]
class BudgetRevisionSiteAllocation extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<BudgetRevision, $this>
     */
    public function revision(): BelongsTo
    {
        return $this->belongsTo(BudgetRevision::class, 'budget_revision_id');
    }

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
