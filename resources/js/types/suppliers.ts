/** A supplier as the create and edit forms hold it. */
export type SupplierFormValues = {
    name: string;
    category: string | null;
    contact_person: string | null;
    phone: string | null;
    email: string | null;
    address: string | null;
    tin: string | null;
    payment_terms: string | null;
    is_active: boolean;
    /** Null when the user may not see payment details. */
    payment_details: {
        bank_name: string;
        account_name: string;
        account_number: string;
        mobile_money_number: string;
    } | null;
};
