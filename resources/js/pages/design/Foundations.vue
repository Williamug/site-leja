<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import AmountInput from '@/components/AmountInput.vue';
import EmptyState from '@/components/EmptyState.vue';
import FilterBar from '@/components/FilterBar.vue';
import type { LedgerColumn } from '@/components/LedgerTable.vue';
import LedgerTable from '@/components/LedgerTable.vue';
import Money from '@/components/Money.vue';
import PageContent from '@/components/PageContent.vue';
import PageHeader from '@/components/PageHeader.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import Panel from '@/components/Panel.vue';
import type { ReconciliationLine } from '@/components/ReconciliationList.vue';
import ReconciliationList from '@/components/ReconciliationList.vue';
import type { StatementFigure } from '@/components/StatementStrip.vue';
import StatementStrip from '@/components/StatementStrip.vue';
import StatusLabel from '@/components/StatusLabel.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import UsageBar from '@/components/UsageBar.vue';
import type { MoneyValue } from '@/types';

type CategoryRow = {
    ref: string;
    name: string;
    budget: MoneyValue;
    actual: MoneyValue;
    committed: MoneyValue;
    remaining: MoneyValue;
    health: 'within' | 'near' | 'over';
};

defineProps<{
    figures: StatementFigure[];
    categories: CategoryRow[];
    categoryTotal: Record<string, MoneyValue>;
    advance: { lines: ReconciliationLine[]; result: ReconciliationLine };
    change: string;
}>();

const columns: LedgerColumn[] = [
    { key: 'ref', label: 'Ref' },
    { key: 'name', label: 'Description' },
    { key: 'budget', label: 'Budget', numeric: true },
    { key: 'actual', label: 'Actual', numeric: true },
    { key: 'committed', label: 'Committed', numeric: true },
    { key: 'remaining', label: 'Remaining', numeric: true },
    { key: 'health', label: 'Status' },
];

const amount = ref('3450000');
const period = ref<string | number | null>('fy-2026');
</script>

<template>
    <Head title="Design system" />

    <PageHeader
        title="Foundations"
        :breadcrumbs="[{ title: 'Design system', href: '/design' }]"
        :tabs="[{ title: 'Components', href: '/design', current: true }]"
    >
        <template #status
            ><StatusLabel tone="blue">Local only</StatusLabel></template
        >
        <template #actions>
            <Button variant="outline">Export Excel</Button>
            <Button>New request</Button>
        </template>
        The software should look like a set of management accounts, not a
        marketing dashboard.
    </PageHeader>

    <FilterBar>
        <label class="caption flex items-center gap-2">
            Period
            <SearchableSelect
                v-model="period"
                :options="[
                    { value: 'fy-2026', label: 'FY 2026/27' },
                    { value: 'fy-2025', label: 'FY 2025/26' },
                ]"
                class="w-44 font-sans tracking-normal normal-case"
            />
        </label>
        <span class="text-small text-ink-2">Position as at 05 Dec 2026</span>
        <template #actions>
            <Button variant="outline" size="sm">Export</Button>
        </template>
    </FilterBar>

    <PageContent>
        <Panel statement aria-label="Budget position">
            <StatementStrip :figures="figures" />
        </Panel>

        <Panel title="Ledger table">
            <template #aside>The default way to show money</template>
            <LedgerTable
                :columns="columns"
                :rows="categories"
                :row-key="(row) => row.ref"
                :row-tone="(row) => (row.health === 'over' ? 'red' : null)"
                :total="{ name: 'Total', ...categoryTotal }"
                min-width="760px"
            >
                <template
                    v-for="key in [
                        'budget',
                        'actual',
                        'committed',
                        'remaining',
                    ]"
                    :key="key"
                    #[`cell-${key}`]="{ value }"
                >
                    <Money :value="value as MoneyValue" />
                </template>
                <template
                    v-for="key in [
                        'budget',
                        'actual',
                        'committed',
                        'remaining',
                    ]"
                    :key="`total-${key}`"
                    #[`total-${key}`]="{ value }"
                >
                    <Money :value="value as MoneyValue" />
                </template>
                <template #cell-health="{ row }">
                    <StatusLabel v-if="row.health === 'over'" tone="red"
                        >Over budget</StatusLabel
                    >
                    <StatusLabel v-else-if="row.health === 'near'" tone="amber"
                        >Above 90%</StatusLabel
                    >
                    <StatusLabel v-else tone="green">Within budget</StatusLabel>
                </template>
            </LedgerTable>
        </Panel>

        <div class="grid gap-6 lg:grid-cols-2">
            <Panel title="Status vocabulary" padded>
                <template #aside>Filled = reached, hollow = not yet</template>
                <div class="grid gap-6 sm:grid-cols-2">
                    <div class="flex flex-col gap-2">
                        <div class="caption">Request · approval</div>
                        <StatusLabel tone="gray" hollow>Draft</StatusLabel>
                        <StatusLabel tone="blue">Submitted</StatusLabel>
                        <StatusLabel tone="amber"
                            >Your approval · step 2 of 3</StatusLabel
                        >
                        <StatusLabel tone="amber"
                            >Returned for clarification</StatusLabel
                        >
                        <StatusLabel tone="green">Approved</StatusLabel>
                        <StatusLabel tone="red">Rejected</StatusLabel>
                        <StatusLabel tone="gray" struck>Cancelled</StatusLabel>
                    </div>
                    <div class="flex flex-col gap-2">
                        <div class="caption">Payment</div>
                        <StatusLabel tone="gray" hollow>Unpaid</StatusLabel>
                        <StatusLabel tone="ink"
                            >Paid · PAY-2026-1187</StatusLabel
                        >
                        <div class="caption mt-3">Advance</div>
                        <StatusLabel tone="blue">Open · due 9 Dec</StatusLabel>
                        <StatusLabel tone="red">Overdue 4 days</StatusLabel>
                        <StatusLabel tone="gray">Closed</StatusLabel>
                    </div>
                </div>
            </Panel>

            <Panel title="Money breakdown" padded>
                <template #aside>Read it like a reconciliation</template>
                <ReconciliationList
                    :lines="advance.lines"
                    :result="advance.result"
                />
            </Panel>

            <Panel title="Buttons & fields" padded>
                <template #aside>Radius 2 · height 36 / 40</template>
                <div class="flex flex-col gap-5">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <Button>Submit request</Button>
                        <Button variant="outline">Save draft</Button>
                        <Button variant="success">Approve 3,450,000</Button>
                        <Button variant="destructive">Reject</Button>
                        <Button variant="outline" size="sm">Export</Button>
                        <Button variant="link">Text link</Button>
                    </div>
                    <div class="grid gap-3.5 sm:grid-cols-2">
                        <div class="flex flex-col gap-1.5">
                            <Label for="description">Description</Label>
                            <Input
                                id="description"
                                default-value="Labour — casual workers, week 49"
                            />
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <Label for="amount">Amount</Label>
                            <AmountInput id="amount" v-model="amount" />
                        </div>
                    </div>
                </div>
            </Panel>

            <Panel title="Budget used" padded>
                <template #aside>Actual + committed against revised</template>
                <div class="flex flex-col gap-4 text-small">
                    <div>
                        Within budget · 72.8%
                        <UsageBar
                            :actual-percent="63"
                            :committed-percent="9.8"
                            :alert-percent="90"
                        />
                    </div>
                    <div>
                        Over budget · 102.2%
                        <UsageBar
                            :actual-percent="97"
                            :committed-percent="5.2"
                            :alert-percent="90"
                            over
                        />
                    </div>
                    <div>
                        Revision change:
                        <span class="tabular-nums">{{ change }}</span>
                    </div>
                </div>
            </Panel>
        </div>

        <Panel title="Empty state">
            <EmptyState>
                Requests you raise will appear here.
                <template #action><Button>New request</Button></template>
            </EmptyState>
        </Panel>
    </PageContent>
</template>
