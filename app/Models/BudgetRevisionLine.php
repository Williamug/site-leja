<?php

namespace App\Models;

use App\Models\Attributes\AuditedElsewhere;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The amount one budget revision gives one cost category. A category with no
 * line has nothing budgeted in that revision. Written only by BudgetService,
 * and only while the revision is a draft.
 *
 * Reached only through its revision, which carries the company.
 *
 * @property int $id
 * @property int $budget_revision_id
 * @property int $cost_category_id
 * @property numeric-string $amount
 * @property string|null $note
 */
#[AuditedElsewhere('Part of its revision\'s snapshot: BudgetService records each change to a draft\'s lines as one entry on the revision, with the total before and after.')]
#[Fillable(['cost_category_id', 'amount', 'note'])]
class BudgetRevisionLine extends Model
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
     * @return BelongsTo<CostCategory, $this>
     */
    public function costCategory(): BelongsTo
    {
        return $this->belongsTo(CostCategory::class);
    }
}
