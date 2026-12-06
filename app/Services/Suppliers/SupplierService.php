<?php

namespace App\Services\Suppliers;

use App\Models\Supplier;
use App\Models\User;
use App\Services\References\ReferenceGenerator;
use App\Support\AuditTrail;
use Illuminate\Support\Facades\DB;

/**
 * Adds and changes suppliers. The reference (SUP-0021) is allocated in the
 * same transaction as the record, so a failed save never skips a number.
 *
 * Field changes are audited by the Auditable trait, except payment details,
 * which are recorded here by name only (never their values).
 */
class SupplierService
{
    public function __construct(private ReferenceGenerator $references) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, User $creator): Supplier
    {
        return DB::transaction(function () use ($attributes, $creator): Supplier {
            $supplier = new Supplier($attributes);
            $supplier->reference = $this->references->next('SUP');
            $supplier->created_by = $creator->id;
            $supplier->save();

            if ($supplier->payment_details !== null) {
                AuditTrail::record('suppliers.create', "Entered payment details for {$supplier->reference} {$supplier->name}.", $supplier);
            }

            return $supplier;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Supplier $supplier, array $attributes): Supplier
    {
        return DB::transaction(function () use ($supplier, $attributes): Supplier {
            $before = $supplier->payment_details;

            $supplier->update($attributes);

            if (array_key_exists('payment_details', $attributes) && $attributes['payment_details'] != $before) {
                AuditTrail::record('suppliers.edit', "Changed payment details for {$supplier->reference} {$supplier->name}.", $supplier);
            }

            return $supplier;
        });
    }
}
