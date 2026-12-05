<?php

namespace App\Models;

use App\Enums\GuaranteeType;
use App\Models\Concerns\BelongsToCompany;
use Database\Factories\ProjectGuaranteeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Williamug\Audited\Traits\Auditable;

/**
 * A bank guarantee or bond given to the client for a project (D16).
 *
 * @property int $id
 * @property int $company_id
 * @property int $project_id
 * @property GuaranteeType $type
 * @property string|null $reference
 * @property string|null $issuer
 * @property numeric-string $amount
 * @property Carbon|null $issued_on
 * @property Carbon $expires_on
 * @property Carbon|null $released_on
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['type', 'reference', 'issuer', 'amount', 'issued_on', 'expires_on', 'released_on'])]
class ProjectGuarantee extends Model
{
    /** @use HasFactory<ProjectGuaranteeFactory> */
    use Auditable, BelongsToCompany, HasFactory;

    /**
     * Guarantees expiring within this many days are flagged.
     */
    public const WARNING_DAYS = 30;

    protected string $auditModule = 'Projects';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => GuaranteeType::class,
            'amount' => 'decimal:2',
            'issued_on' => 'date',
            'expires_on' => 'date',
            'released_on' => 'date',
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
     * Guarantees still held (not released) that expire within the window,
     * including those already expired.
     *
     * @param  Builder<ProjectGuarantee>  $query
     */
    #[Scope]
    protected function needingAttention(Builder $query, int $days = self::WARNING_DAYS): void
    {
        $query->whereNull('released_on')->whereDate('expires_on', '<=', today()->addDays($days));
    }

    /**
     * Where the guarantee stands today: released, expired, expiring soon, or
     * in force. Days are whole days from today.
     *
     * @return array{label: string, tone: string}
     */
    public function standing(): array
    {
        if ($this->released_on !== null) {
            return ['label' => 'Released', 'tone' => 'gray'];
        }

        $daysLeft = (int) today()->diffInDays($this->expires_on, false);

        return match (true) {
            $daysLeft < 0 => ['label' => 'Expired '.abs($daysLeft).' '.str('day')->plural(abs($daysLeft)).' ago', 'tone' => 'red'],
            $daysLeft === 0 => ['label' => 'Expires today', 'tone' => 'red'],
            $daysLeft <= self::WARNING_DAYS => ['label' => "Expires in {$daysLeft} ".str('day')->plural($daysLeft), 'tone' => 'amber'],
            default => ['label' => 'In force', 'tone' => 'green'],
        };
    }

    public function auditLabel(): string
    {
        return "{$this->type->label()} for project {$this->project_id}";
    }
}
