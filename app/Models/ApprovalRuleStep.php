<?php

namespace App\Models;

use App\Enums\ApprovalStage;
use App\Models\Attributes\AuditedElsewhere;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $approval_rule_id
 * @property int $position
 * @property ApprovalStage $stage
 */
#[AuditedElsewhere('Part of its approval rule: ApprovalRuleService records changes to the rules as a whole.')]
#[Fillable(['position', 'stage'])]
class ApprovalRuleStep extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'stage' => ApprovalStage::class,
        ];
    }

    /**
     * @return BelongsTo<ApprovalRule, $this>
     */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(ApprovalRule::class, 'approval_rule_id');
    }
}
