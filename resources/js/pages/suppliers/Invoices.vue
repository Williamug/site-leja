<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import type { LedgerColumn } from '@/components/LedgerTable.vue';
import LedgerTable from '@/components/LedgerTable.vue';
import Money from '@/components/Money.vue';
import PageContent from '@/components/PageContent.vue';
import Panel from '@/components/Panel.vue';
import StatusLabel from '@/components/StatusLabel.vue';
import RecordInvoiceDialog from '@/components/suppliers/RecordInvoiceDialog.vue';
import SupplierHeader from '@/components/suppliers/SupplierHeader.vue';
import type { MoneyValue } from '@/types';

type InvoiceRow = {
    id: number;
    invoice_number: string;
    invoice_date: string;
    description: string;
    project: string;
    category: string;
    due: string;
    amount: MoneyValue;
    credited: MoneyValue | null;
    owed: MoneyValue;
    state: 'open' | 'overdue' | 'settled';
};

defineProps<{
    supplier: {
        id: number;
        reference: string;
        name: string;
        category: string | null;
        address: string | null;
        since: string | null;
        is_active: boolean;
    };
    openInvoiceCount: number;
    invoices: InvoiceRow[];
    can: { recordInvoice: boolean; recordCredit: boolean };
}>();

const states = {
    open: { label: 'Open', tone: 'blue' },
    overdue: { label: 'Overdue', tone: 'red' },
    settled: { label: 'Settled', tone: 'gray' },
} as const;

const columns: LedgerColumn[] = [
    { key: 'invoice_number', label: 'Invoice' },
    { key: 'project', label: 'Project' },
    { key: 'due', label: 'Due' },
    { key: 'amount', label: 'Amount', numeric: true },
    { key: 'credited', label: 'Credited', numeric: true },
    { key: 'owed', label: 'Still owed', numeric: true },
    { key: 'state', label: 'Status' },
];

const invoiceOpen = ref(false);
</script>

<template>
    <Head :title="`Invoices · ${supplier.reference} ${supplier.name}`" />

    <SupplierHeader
        :supplier="supplier"
        current="invoices"
        :open-invoice-count="openInvoiceCount"
        :can-record-credit="can.recordCredit && openInvoiceCount > 0"
    />

    <PageContent>
        <Panel title="Invoices">
            <template v-if="can.recordInvoice" #aside>
                <button
                    type="button"
                    class="text-status-blue hover:underline"
                    @click="invoiceOpen = true"
                >
                    Record invoice
                </button>
                <RecordInvoiceDialog
                    v-model:open="invoiceOpen"
                    :supplier="supplier"
                />
            </template>
            <LedgerTable
                :columns="columns"
                :rows="invoices"
                :row-key="(row) => row.id"
                :row-tone="(row) => (row.state === 'overdue' ? 'red' : null)"
                min-width="980px"
                empty-text="No invoices recorded from this supplier yet."
            >
                <template #cell-invoice_number="{ row }">
                    {{ row.invoice_number }}
                    <span class="block text-small text-ink-2"
                        >{{ row.invoice_date }} · {{ row.description }}</span
                    >
                </template>
                <template #cell-project="{ row }">
                    {{ row.project }}
                    <span class="block text-small text-ink-2">{{
                        row.category
                    }}</span>
                </template>
                <template #cell-amount="{ row }">
                    <Money :value="row.amount" />
                </template>
                <template #cell-credited="{ row }">
                    <Money v-if="row.credited" :value="row.credited" />
                </template>
                <template #cell-owed="{ row }">
                    <Money :value="row.owed" />
                </template>
                <template #cell-state="{ row }">
                    <StatusLabel :tone="states[row.state].tone">{{
                        states[row.state].label
                    }}</StatusLabel>
                </template>
            </LedgerTable>
            <p
                class="border-t border-rule-2 px-4 py-2.5 text-[12.5px] text-ink-2"
            >
                Invoices are never edited. A wrong invoice is corrected with a
                credit note against it. Payments against invoices arrive with
                the Payments module.
            </p>
        </Panel>
    </PageContent>
</template>
