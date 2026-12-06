<?php

namespace App\Models;

use App\Enums\ApprovalStage;
use App\Models\Attributes\AuditedElsewhere;
use App\Models\Concerns\BelongsToCompany;
use Database\Factories\ApprovalRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One amount tier of the company's approval rules (D4): requests from
 * `min_amount` up to `max_amount` (inclusive; null for no limit) need the
 * tier's steps, in order. Tiers run on from each other with no gaps or
 * overlaps; ApprovalRuleService keeps them that way.
 *
 * @property int $id
 * @property int $company_id
 * @property numeric-string $min_amount
 * @property numeric-string|null $max_amount
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[AuditedElsewhere('ApprovalRuleService records each change to the bands and steps as one entry, with before and after values.')]
#[Fillable(['min_amount', 'max_amount'])]
class ApprovalRule extends Model
{
    /** @use HasFactory<ApprovalRuleFactory> */
    use BelongsToCompany, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_amount' => 'decimal:2',
            'max_amount' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<ApprovalRuleStep, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(ApprovalRuleStep::class)->orderBy('position');
    }

    /**
     * @return array<int, ApprovalStage>
     */
    public function stages(): array
    {
        return $this->steps->map(fn (ApprovalRuleStep $step): ApprovalStage => $step->stage)->values()->all();
    }
}
