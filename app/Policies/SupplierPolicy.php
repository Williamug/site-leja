<?php

namespace App\Policies;

use App\Models\Supplier;
use App\Models\User;

/**
 * Suppliers are company-wide, not per project: anyone holding the ability
 * reaches every supplier of their company (the tenant scope keeps other
 * companies' suppliers out).
 */
class SupplierPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('suppliers.view');
    }

    public function view(User $user, Supplier $supplier): bool
    {
        return $user->can('suppliers.view');
    }

    public function create(User $user): bool
    {
        return $user->can('suppliers.create');
    }

    public function update(User $user, Supplier $supplier): bool
    {
        return $user->can('suppliers.edit');
    }

    /**
     * See, enter or change bank and mobile money details.
     */
    public function viewBankDetails(User $user): bool
    {
        return $user->can('suppliers.view-bank-details');
    }

    /**
     * Record an invoice received from the supplier. A switched-off supplier
     * takes no new invoices.
     */
    public function recordInvoice(User $user, Supplier $supplier): bool
    {
        return $supplier->is_active && $user->can('suppliers.record-invoice');
    }

    /**
     * Record a credit note against one of the supplier's invoices. Allowed
     * for switched-off suppliers too: old invoices may still be corrected.
     */
    public function recordCredit(User $user, Supplier $supplier): bool
    {
        return $user->can('suppliers.record-credit');
    }
}
