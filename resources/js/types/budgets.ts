import type { MoneyValue } from './ledger';
import type { StatusValue } from './projects';

/** A budget table row from App\Http\Controllers\Budgets\BudgetController. */
export type BudgetCategoryRow = {
    id: number;
    code: string;
    name: string;
    original: MoneyValue | null;
    change: MoneyValue | null;
    budget: MoneyValue;
    actual: MoneyValue | null;
    committed: MoneyValue | null;
    remaining: MoneyValue | null;
    used: string | null;
    pending: MoneyValue | null;
};

export type BudgetHistoryRow = {
    id: number;
    reference: string;
    change: MoneyValue | null;
    total: MoneyValue;
    reason: string | null;
    proposed_by: string;
    proposed_on: string | null;
    status: StatusValue;
    decided_by: string | null;
    decided_on: string | null;
    decision_comment: string | null;
};

/** The draft or submitted revision, compared with the budget in force. */
export type PendingRevision = {
    id: number;
    reference: string;
    short_name: string;
    status: StatusValue;
    is_original: boolean;
    reason: string | null;
    proposed_by: string;
    submitted_on: string | null;
    changes: { label: string; from: MoneyValue; to: MoneyValue }[];
    allocations_changed: boolean;
    net_change: MoneyValue;
    total: MoneyValue;
    /** Who could decide it: holders of budgets.approve who can see the project, except the proposer. */
    approvers: string[];
    can: { edit: boolean; decide: boolean };
};

export type SiteAllocationRow = {
    key: string;
    label: string;
    muted: boolean;
    allocated: MoneyValue;
};
