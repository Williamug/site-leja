<?php

namespace App\Services\Suppliers;

use App\Models\Supplier;
use App\Models\SupplierCreditNote;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Services\Reporting\SupplierPosition;
use App\Support\AuditTrail;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records what suppliers invoice and credit (D17). Neither is ever edited:
 * a wrong invoice is corrected with a credit note against it.
 */
class SupplierInvoiceService
{
    public function __construct(private SupplierPosition $position) {}

    /**
     * @param  array<string, mixed>  $attributes  project_id, site_id, cost_category_id, invoice_number, description, invoice_date, due_date, amount
     */
    public function recordInvoice(Supplier $supplier, array $attributes, User $recorder): SupplierInvoice
    {
        return DB::transaction(function () use ($supplier, $attributes, $recorder): SupplierInvoice {
            $invoice = new SupplierInvoice($attributes);
            $invoice->supplier_id = $supplier->id;
            $invoice->recorded_by = $recorder->id;
            $invoice->save();

            AuditTrail::record(
                'suppliers.record-invoice',
                "Recorded invoice {$invoice->invoice_number} from {$supplier->reference} {$supplier->name} for ".Money::of($invoice->amount)->format().'.',
                $invoice,
                after: ['invoice_number' => $invoice->invoice_number, 'amount' => $invoice->amount, 'due_date' => $invoice->due_date->toDateString()],
            );

            return $invoice;
        });
    }

    /**
     * A credit note may not exceed what is still owed on the invoice. The
     * invoice row is locked so two credit notes can't both pass the check.
     *
     * @param  array<string, mixed>  $attributes  credit_note_number, reason, credit_date, amount
     */
    public function recordCreditNote(SupplierInvoice $invoice, array $attributes, User $recorder): SupplierCreditNote
    {
        return DB::transaction(function () use ($invoice, $attributes, $recorder): SupplierCreditNote {
            $invoice = SupplierInvoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $owed = $this->position->owedOn($invoice);
            $credit = new SupplierCreditNote([...$attributes, 'supplier_invoice_id' => $invoice->id]);

            if (Money::of($credit->amount)->isGreaterThan($owed)) {
                throw ValidationException::withMessages([
                    'amount' => "The credit can't be more than the {$owed->format()} still owed on {$invoice->invoice_number}.",
                ]);
            }

            $credit->supplier_id = $invoice->supplier_id;
            $credit->recorded_by = $recorder->id;
            $credit->save();

            AuditTrail::record(
                'suppliers.record-credit',
                "Recorded credit note {$credit->credit_note_number} for ".Money::of($credit->amount)->format()." against {$invoice->invoice_number}.",
                $credit,
                after: ['credit_note_number' => $credit->credit_note_number, 'amount' => $credit->amount, 'reason' => $credit->reason],
            );

            return $credit;
        });
    }
}
