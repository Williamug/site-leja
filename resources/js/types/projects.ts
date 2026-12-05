import type { MoneyValue, StatusTone } from './ledger';

export type Option = { value: string; label: string };

export type StatusValue = { value: string; label: string; tone: StatusTone };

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
    sites_count: number;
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
};
