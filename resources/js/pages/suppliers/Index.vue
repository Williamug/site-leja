<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import SupplierController from '@/actions/App/Http/Controllers/Suppliers/SupplierController';
import ComingSoonButton from '@/components/ComingSoonButton.vue';
import EmptyState from '@/components/EmptyState.vue';
import FilterBar from '@/components/FilterBar.vue';
import type { LedgerColumn } from '@/components/LedgerTable.vue';
import LedgerTable from '@/components/LedgerTable.vue';
import PageContent from '@/components/PageContent.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import Panel from '@/components/Panel.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import StatementStrip from '@/components/StatementStrip.vue';
import StatusLabel from '@/components/StatusLabel.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import Money from '@/components/Money.vue';
import type { MoneyValue, Option, Paginated } from '@/types';

type SupplierRow = {
    id: number;
    reference: string;
    name: string;
    tin: string | null;
    category: string | null;
    contact_person: string | null;
    phone: string | null;
    is_active: boolean;
    projects: number;
    purchases: MoneyValue;
    paid: MoneyValue | null;
    balance: MoneyValue;
    overdue: MoneyValue;
    has_overdue: boolean;
    last_activity: string | null;
};

const props = defineProps<{
    suppliers: Paginated<SupplierRow>;
    total: { suppliers: number; balance: MoneyValue; overdue: MoneyValue };
    figures: {
        owed: MoneyValue;
        owed_suppliers: number;
        overdue: MoneyValue;
        overdue_invoices: number;
        due_soon: MoneyValue;
    };
    fiscalYear: string;
    filters: {
        search: string | null;
        category: string | null;
        project: number | null;
        balance: string | null;
        status: string;
    };
    categories: Option[];
    projects: Option[];
    can: { create: boolean };
}>();

const category = ref<string | number | null>(props.filters.category);
const status = ref<string | number | null>(props.filters.status);
const project = ref<string | number | null>(props.filters.project);
const balance = ref<string | number | null>(props.filters.balance);

const balances: Option[] = [
    { value: 'owed', label: 'With a balance owed' },
    { value: 'overdue', label: 'With something overdue' },
];
const search = ref(props.filters.search ?? '');

const statuses: Option[] = [
    { value: 'active', label: 'Active' },
    { value: 'inactive', label: 'Switched off' },
    { value: 'all', label: 'All' },
];

const hasFilters = computed(
    () =>
        !!props.filters.search ||
        !!props.filters.category ||
        !!props.filters.project ||
        !!props.filters.balance ||
        props.filters.status !== 'active',
);

function resetFilters(): void {
    category.value = null;
    project.value = null;
    balance.value = null;
    status.value = 'active';
    search.value = '';
    router.get(SupplierController.index.url(), {}, { replace: true });
}

function applyFilters(): void {
    router.get(
        SupplierController.index.url(),
        {
            category: category.value || undefined,
            project: project.value || undefined,
            balance: balance.value || undefined,
            status: status.value === 'active' ? undefined : status.value,
            search: search.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}

const plural = (count: number, word: string) =>
    `${count} ${word}${count === 1 ? '' : 's'}`;

const strip = [
    {
        label: `Owed to suppliers · ${props.figures.owed_suppliers}`,
        value: props.figures.owed,
    },
    {
        label: `Overdue · ${plural(props.figures.overdue_invoices, 'invoice')}`,
        value: props.figures.overdue,
    },
    { label: 'Due in next 14 days', value: props.figures.due_soon },
    {
        label: 'Paid this month',
        value: null,
        note: 'Available with the Payments module',
    },
];

const columns: LedgerColumn[] = [
    { key: 'name', label: 'Supplier' },
    { key: 'category', label: 'Category' },
    { key: 'contact_person', label: 'Contact' },
    { key: 'projects', label: 'Projects', numeric: true },
    {
        key: 'purchases',
        label: `Purchases ${props.fiscalYear}, net`,
        numeric: true,
    },
    { key: 'paid', label: `Paid ${props.fiscalYear}`, numeric: true },
    { key: 'balance', label: 'Balance owed', numeric: true },
    { key: 'overdue', label: 'Overdue', numeric: true },
    { key: 'last_activity', label: 'Last activity' },
];
</script>

<template>
    <Head title="Suppliers" />

    <PageHeader title="Suppliers">
        <template #actions>
            <ComingSoonButton module="Reports">Export Excel</ComingSoonButton>
            <Button v-if="can.create" as-child>
                <Link :href="SupplierController.create.url()"
                    >Add supplier</Link
                >
            </Button>
        </template>
        Balances are worked out from recorded invoices, credit notes, payments
        and adjustments. They are never typed in.
    </PageHeader>

    <FilterBar>
        <form
            class="flex flex-wrap items-center gap-3"
            @submit.prevent="applyFilters"
        >
            <label class="caption flex items-center gap-2">
                Category
                <SearchableSelect
                    v-model="category"
                    :options="categories"
                    placeholder="All categories"
                    search-placeholder="Search categories…"
                    class="w-44 font-sans tracking-normal normal-case"
                    @update:model-value="applyFilters"
                />
            </label>
            <label class="caption flex items-center gap-2">
                Project
                <SearchableSelect
                    v-model="project"
                    :options="projects"
                    placeholder="All projects"
                    search-placeholder="Search projects…"
                    class="w-48 font-sans tracking-normal normal-case"
                    @update:model-value="applyFilters"
                />
            </label>
            <label class="caption flex items-center gap-2">
                Balance
                <SearchableSelect
                    v-model="balance"
                    :options="balances"
                    placeholder="Any balance"
                    class="w-48 font-sans tracking-normal normal-case"
                    @update:model-value="applyFilters"
                />
            </label>
            <label class="caption flex items-center gap-2">
                Show
                <SearchableSelect
                    v-model="status"
                    :options="statuses"
                    class="w-36 font-sans tracking-normal normal-case"
                    @update:model-value="applyFilters"
                />
            </label>
            <Input
                v-model="search"
                type="search"
                placeholder="Search suppliers"
                aria-label="Search suppliers by name, reference, TIN or contact"
                title="Name, reference, TIN or contact. Press Enter to search."
                class="h-10 w-48"
            />
            <Button
                type="button"
                variant="ghost"
                size="sm"
                :disabled="!hasFilters"
                @click="resetFilters"
                >Reset</Button
            >
        </form>
    </FilterBar>

    <PageContent>
        <Panel statement aria-label="Supplier balances">
            <StatementStrip :figures="strip" />
        </Panel>

        <Panel aria-label="Suppliers">
            <EmptyState
                v-if="
                    suppliers.total === 0 &&
                    !filters.search &&
                    !filters.category &&
                    !filters.project &&
                    !filters.balance &&
                    filters.status === 'active'
                "
            >
                Suppliers and payees you pay from projects will appear here.
                <template v-if="can.create" #action>
                    <Button as-child>
                        <Link :href="SupplierController.create.url()"
                            >Add supplier</Link
                        >
                    </Button>
                </template>
            </EmptyState>
            <template v-else>
                <LedgerTable
                    :columns="columns"
                    :rows="suppliers.data"
                    :row-key="(row) => row.id"
                    :total="{ name: true, balance: true, overdue: true }"
                    min-width="1180px"
                    empty-text="No suppliers match these filters."
                >
                    <template #cell-name="{ row }">
                        <Link
                            :href="SupplierController.show.url(row.id)"
                            class="text-status-blue hover:text-link-hover hover:underline"
                            >{{ row.name }}</Link
                        >
                        <StatusLabel
                            v-if="!row.is_active"
                            tone="gray"
                            class="ml-1.5"
                            >Switched off</StatusLabel
                        >
                        <span class="block text-small text-ink-2"
                            >{{ row.reference
                            }}<template v-if="row.tin">
                                · TIN {{ row.tin }}</template
                            ></span
                        >
                    </template>
                    <template #cell-category="{ row }">
                        {{ row.category ?? '—' }}
                    </template>
                    <template #cell-contact_person="{ row }">
                        {{ row.contact_person ?? '—' }}
                        <span
                            v-if="row.phone"
                            class="block text-small whitespace-nowrap text-ink-2"
                            >{{ row.phone }}</span
                        >
                    </template>
                    <template #cell-projects="{ row }">
                        {{ row.projects || '—' }}
                    </template>
                    <template #cell-purchases="{ row }">
                        <Money :value="row.purchases" />
                    </template>
                    <template #cell-paid="{ row }">
                        <Money :value="row.paid" />
                    </template>
                    <template #cell-balance="{ row }">
                        <Money :value="row.balance" strong />
                    </template>
                    <template #cell-overdue="{ row }">
                        <span
                            :class="{
                                'font-semibold text-status-red':
                                    row.has_overdue,
                            }"
                            ><Money :value="row.overdue"
                        /></span>
                    </template>
                    <template #cell-last_activity="{ row }">
                        <span class="whitespace-nowrap">{{
                            row.last_activity ?? '—'
                        }}</span>
                    </template>
                    <template #total-name
                        >Total owed ·
                        {{ plural(total.suppliers, 'supplier') }}</template
                    >
                    <template #total-balance>
                        <Money :value="total.balance" strong />
                    </template>
                    <template #total-overdue>
                        <Money :value="total.overdue" strong />
                    </template>
                </LedgerTable>
                <p
                    class="border-t border-rule-2 px-4 py-2.5 text-[12.5px] text-ink-2"
                >
                    Sorted by balance owed. Paid amounts appear with the
                    Payments module. Bank and mobile money details are shown
                    only to Finance and Directors.
                </p>
                <Pagination :page="suppliers" />
            </template>
        </Panel>
    </PageContent>
</template>
