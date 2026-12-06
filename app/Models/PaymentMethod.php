<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Database\Factories\PaymentMethodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;
use Williamug\Audited\Traits\Auditable;

/**
 * A way the company pays (design: CompanySettings): MTN Mobile Money, bank
 * transfer, cheque, cash. Each asks for its own reference when a payment is
 * recorded, so every payment can be traced to the transaction that made it.
 * Switched off, never deleted: payments will refer to them.
 *
 * @property int $id
 * @property int $company_id
 * @property string $name
 * @property string $reference_label
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'reference_label', 'is_active', 'sort_order'])]
class PaymentMethod extends Model
{
    /** @use HasFactory<PaymentMethodFactory> */
    use Auditable, BelongsToCompany, HasFactory;

    protected string $auditModule = 'Company Settings';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
        'sort_order' => 0,
    ];

    protected static function booted(): void
    {
        static::deleting(function (): void {
            throw new LogicException('Payment methods are switched off, never deleted: payments will refer to them.');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @param  Builder<PaymentMethod>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    public function auditLabel(): string
    {
        return "Payment method {$this->name}";
    }
}
