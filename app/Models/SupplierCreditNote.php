<?php

namespace App\Models;

use App\Models\Attributes\AuditedElsewhere;
use App\Models\Concerns\BelongsToCompany;
use Database\Factories\SupplierCreditNoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * A credit note from a supplier against one of its invoices: damaged goods,
 * a price correction, or reversing an invoice recorded in error (D17).
 * Append-only, and never more than is still owed on the invoice.
 *
 * @property int $id
 * @property int $company_id
 * @property int $supplier_id
 * @property int $supplier_invoice_id
 * @property string $credit_note_number
 * @property string $reason
 * @property Carbon $credit_date
 * @property numeric-string $amount
 * @property int $recorded_by
 * @property Carbon|null $created_at
 */
#[AuditedElsewhere('Append-only: SupplierInvoiceService records each credit note when it is written, and it never changes.')]
#[Fillable(['supplier_invoice_id', 'credit_note_number', 'reason', 'credit_date', 'amount'])]
class SupplierCreditNote extends Model
{
    /** @use HasFactory<SupplierCreditNoteFactory> */
    use BelongsToCompany, HasFactory;

    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Credit notes are never edited.');
        });

        static::deleting(function (): void {
            throw new LogicException('Credit notes are never deleted.');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'credit_date' => 'date',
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
     * @return BelongsTo<SupplierInvoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SupplierInvoice::class, 'supplier_invoice_id');
    }
}
