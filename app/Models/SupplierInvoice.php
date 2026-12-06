<?php

namespace App\Models;

use App\Models\Attributes\AuditedElsewhere;
use App\Models\Concerns\BelongsToCompany;
use Database\Factories\SupplierInvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * An invoice received from a supplier, charged to a project (D17).
 *
 * Append-only: once recorded it is never edited or deleted. A wrong invoice
 * is corrected with a credit note against it. What is still owed on it is
 * derived (SupplierPosition): amount − credits − payments.
 *
 * @property int $id
 * @property int $company_id
 * @property int $supplier_id
 * @property int $project_id
 * @property int|null $site_id
 * @property int $cost_category_id
 * @property string $invoice_number
 * @property string $description
 * @property Carbon $invoice_date
 * @property Carbon $due_date
 * @property numeric-string $amount
 * @property int $recorded_by
 * @property Carbon|null $created_at
 */
#[AuditedElsewhere('Append-only: SupplierInvoiceService records each invoice when it is written, and it never changes.')]
#[Fillable(['project_id', 'site_id', 'cost_category_id', 'invoice_number', 'description', 'invoice_date', 'due_date', 'amount'])]
class SupplierInvoice extends Model
{
    /** @use HasFactory<SupplierInvoiceFactory> */
    use BelongsToCompany, HasFactory;

    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Supplier invoices are never edited: correct one with a credit note.');
        });

        static::deleting(function (): void {
            throw new LogicException('Supplier invoices are never deleted: correct one with a credit note.');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'invoice_date' => 'date',
            'due_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return BelongsTo<CostCategory, $this>
     */
    public function costCategory(): BelongsTo
    {
        return $this->belongsTo(CostCategory::class);
    }

    /**
     * @return HasMany<SupplierCreditNote, $this>
     */
    public function creditNotes(): HasMany
    {
        return $this->hasMany(SupplierCreditNote::class);
    }
}
