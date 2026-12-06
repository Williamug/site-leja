import type { MoneyValue, StatusTone } from './ledger';

export type Option = { value: string; label: string };

export type StatusValue = {
    value: string;
    label: string;
    tone: StatusTone;
    hollow?: boolean;
    struck?: boolean;
};

/** The header every project tab shares (App\Http\Controllers\Projects\ProjectHeader). */
export type ProjectHeaderData = {
    id: number;
    reference: string;
    name: string;
    status: StatusValue;
    client_name: string | null;
    location: string | null;
    contract_value: MoneyValue | null;
    schedule: string | null;
    schedule_revised: boolean;
    project_manager: string | null;
    sites_count: number;
    guarantees_needing_attention: number;
    can: {
        edit: boolean;
        assign: boolean;
        addSite: boolean;
        viewBudget: boolean;
        proposeBudget: boolean;
    };
};

/** An active person in the company, for manager and assignment pickers. */
export type Person = { id: number; name: string; role: string | null };

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type ProjectListItem = {
    id: number;
    reference: string;
    name: string;
    client_name: string | null;
    project_manager: string | null;
    contract_value: MoneyValue | null;
    status: StatusValue;
};

export type ProjectFormValues = {
    name: string;
    client_name: string | null;
    description: string | null;
    location: string | null;
    contract_value: string;
    start_date: string | null;
    expected_completion_date: string | null;
    project_manager_id: number | null;
    status: string;
    contract_number: string | null;
    consultant_name: string | null;
    contract_type: string | null;
    contract_value_includes_vat: boolean;
    retention_percent: string | null;
    defects_liability_months: number | null;
    advance_payment_amount: string;
    advance_recovery_percent: string | null;
    revised_completion_date: string | null;
    actual_completion_date: string | null;
};
