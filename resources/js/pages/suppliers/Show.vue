<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import SupplierController from '@/actions/App/Http/Controllers/Suppliers/SupplierController';
import EmptyState from '@/components/EmptyState.vue';
import Money from '@/components/Money.vue';
import PageContent from '@/components/PageContent.vue';
import Panel from '@/components/Panel.vue';
import StatementStrip from '@/components/StatementStrip.vue';
import RecordInvoiceDialog from '@/components/suppliers/RecordInvoiceDialog.vue';
import SupplierHeader from '@/components/suppliers/SupplierHeader.vue';
import type { MoneyValue } from '@/types';

type StatementRow = {
    date: string;
    reference: string;
    details: string;
    project: string;
    invoiced: MoneyValue | null;
    credited: MoneyValue | null;
    balance: MoneyValue;
};

const props = defineProps<{
    supplier: {
        id: number;
        reference: string;
        name: string;
        category: string | null;
        address: string | null;
        since: string | null;
        contact_person: string | null;
        phone: string | null;
        email: string | null;
        tin: string | null;
        payment_terms: string | null;
        is_active: boolean;
        /** Masked; null when the user may not see payment details. */
        payment_details: string[] | null;
        projects: string[];
    };
    fiscalYear: string;
    figures: {
        purchases: MoneyValue;
        credited: MoneyValue;
        balance: MoneyValue;
        overdue: MoneyValue;
    };
    openInvoiceCount: number;
    statement: {
        period: string;
        closingLabel: string;
        opening: MoneyValue;
        rows: StatementRow[];
        invoiced: MoneyValue;
        credited: MoneyValue;
        closing: MoneyValue;
    };
    openInvoices: {
        rows: {
            id: number;
            invoice_number: string;
            project: string | null;
            due: string;
            days_late: number | null;
            owed: MoneyValue;
        }[];
        total: MoneyValue;
    };
    can: {
        edit: boolean;
        viewBankDetails: boolean;
        recordInvoice: boolean;
        recordCredit: boolean;
    };
}>();

const strip = [
    {
        label: `Purchases · ${props.fiscalYear}`,
        value: props.figures.purchases,
    },
    { label: 'Credit notes', value: props.figures.credited },
    {
        label: 'Payments',
        value: null,
        note: 'Available with the Payments module',
    },
    { label: 'Balance owed', value: props.figures.balance },
    { label: 'Overdue', value: props.figures.overdue },
];

const invoiceOpen = ref(false);
</script>

<template>
    <Head :title="`${supplier.reference} ${supplier.name}`" />

    <SupplierHeader
        :supplier="supplier"
        current="statement"
        :open-invoice-count="openInvoiceCount"
        :can-record-credit="can.recordCredit"
    />

    <PageContent>
        <Panel statement aria-label="Supplier position">
            <StatementStrip :figures="strip" />
        </Panel>

        <div class="flex flex-wrap items-start gap-6">
            <Panel
                title="Statement of account"
                class="min-w-0 flex-[999_1_640px]"
            >
                <template #aside>
                    <span class="text-small text-ink-2"
                        >Period · {{ statement.period }}</span
                    >
                </template>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px] text-left">
                        <thead>
                            <tr class="caption border-b border-rule">
                                <th class="px-4 py-2.5 font-normal">Date</th>
                                <th class="px-4 py-2.5 font-normal">
                                    Reference
                                </th>
                                <th class="px-4 py-2.5 font-normal">Details</th>
                                <th class="px-4 py-2.5 font-normal">Project</th>
                                <th class="px-4 py-2.5 text-right font-normal">
                                    Invoiced
                                </th>
                                <th class="px-4 py-2.5 text-right font-normal">
                                    Paid / credited
                                </th>
                                <th class="px-4 py-2.5 text-right font-normal">
                                    Balance
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="border-b border-rule-2 text-ink-2">
                                <td class="px-4 py-2.5" colspan="6">
                                    Opening balance
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <Money :value="statement.opening" />
                                </td>
                            </tr>
                            <tr
                                v-for="(row, index) in statement.rows"
                                :key="index"
                                class="border-b border-rule-2"
                            >
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    {{ row.date }}
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    {{ row.reference }}
                                </td>
                                <td class="px-4 py-2.5">{{ row.details }}</td>
                                <td class="px-4 py-2.5">{{ row.project }}</td>
                                <td class="px-4 py-2.5 text-right">
                                    <Money
                                        v-if="row.invoiced"
                                        :value="row.invoiced"
                                    />
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <Money
                                        v-if="row.credited"
                                        :value="row.credited"
                                    />
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <Money :value="row.balance" />
                                </td>
                            </tr>
                            <tr v-if="statement.rows.length === 0">
                                <td
                                    colspan="7"
                                    class="px-4 py-6 text-center text-ink-2"
                                >
                                    Nothing invoiced or credited in this period.
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="border-t-2 border-ink font-semibold">
                                <td class="px-4 py-2.5" colspan="4">
                                    {{ statement.closingLabel }}
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <Money :value="statement.invoiced" />
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <Money :value="statement.credited" />
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <Money :value="statement.closing" strong />
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <p
                    class="border-t border-rule-2 px-4 py-2.5 text-[12.5px] text-ink-2"
                >
                    Opening balance + invoiced − paid / credited = closing
                    balance. Payments will be listed here once the Payments
                    module is built.
                </p>
            </Panel>

            <aside class="flex min-w-0 flex-[1_1_340px] flex-col gap-6">
                <Panel title="Open invoices">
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
                    <EmptyState v-if="openInvoices.rows.length === 0">
                        Nothing is owed to this supplier.
                    </EmptyState>
                    <table v-else class="w-full text-left">
                        <thead>
                            <tr class="caption border-b border-rule">
                                <th class="px-4 py-2.5 font-normal">Invoice</th>
                                <th class="px-4 py-2.5 font-normal">Due</th>
                                <th class="px-4 py-2.5 text-right font-normal">
                                    Balance
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="invoice in openInvoices.rows"
                                :key="invoice.id"
                                class="border-b border-rule-2"
                                :class="{
                                    'bg-status-red-bg':
                                        invoice.days_late !== null,
                                }"
                            >
                                <td class="px-4 py-2.5">
                                    {{ invoice.invoice_number }}
                                    <span
                                        v-if="invoice.project"
                                        class="block text-small text-ink-2"
                                        >{{ invoice.project }}</span
                                    >
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    {{ invoice.due }}
                                    <span
                                        v-if="invoice.days_late !== null"
                                        class="block text-small font-semibold text-status-red"
                                        >{{ invoice.days_late }}
                                        {{
                                            invoice.days_late === 1
                                                ? 'day'
                                                : 'days'
                                        }}
                                        late</span
                                    >
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <Money :value="invoice.owed" />
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="font-semibold">
                                <td class="px-4 py-2.5" colspan="2">Total</td>
                                <td class="px-4 py-2.5 text-right">
                                    <Money :value="openInvoices.total" />
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </Panel>

                <Panel title="Supplier details">
                    <template v-if="can.edit" #aside>
                        <Link
                            :href="SupplierController.edit.url(supplier.id)"
                            class="text-status-blue hover:underline"
                            >Edit</Link
                        >
                    </template>
                    <dl class="px-4 py-1.5">
                        <div
                            v-for="[label, value] in [
                                ['Reference', supplier.reference],
                                ['Contact', supplier.contact_person],
                                ['Phone', supplier.phone],
                                ['Email', supplier.email],
                                ['TIN', supplier.tin],
                                ['Payment terms', supplier.payment_terms],
                            ]"
                            :key="label as string"
                            class="flex justify-between gap-4 border-b border-rule-2 py-2"
                        >
                            <dt class="text-small text-ink-2">{{ label }}</dt>
                            <dd class="text-right break-all">
                                {{ value ?? '—' }}
                            </dd>
                        </div>
                        <div
                            class="flex justify-between gap-4 border-b border-rule-2 py-2"
                        >
                            <dt class="text-small text-ink-2">Bank</dt>
                            <dd class="text-right">
                                <template v-if="supplier.payment_details">
                                    <span
                                        v-for="line in supplier.payment_details"
                                        :key="line"
                                        class="block"
                                        >{{ line }}</span
                                    >
                                    <span
                                        v-if="
                                            supplier.payment_details.length ===
                                            0
                                        "
                                        >—</span
                                    >
                                </template>
                                <span v-else class="text-ink-2"
                                    >Restricted</span
                                >
                            </dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2">
                            <dt class="text-small text-ink-2">Projects</dt>
                            <dd class="text-right">
                                {{
                                    supplier.projects.length
                                        ? supplier.projects.join(', ')
                                        : '—'
                                }}
                            </dd>
                        </div>
                    </dl>
                    <p class="px-4 pb-3 text-[12.5px] text-ink-2">
                        Bank details are visible to Finance and Directors only.
                        Every change to them is logged in the audit trail.
                    </p>
                </Panel>
            </aside>
        </div>
    </PageContent>
</template>
