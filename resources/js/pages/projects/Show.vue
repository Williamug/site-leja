<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import BudgetController from '@/actions/App/Http/Controllers/Budgets/BudgetController';
import ProjectController from '@/actions/App/Http/Controllers/Projects/ProjectController';
import ProjectSiteController from '@/actions/App/Http/Controllers/Projects/ProjectSiteController';
import ComingSoonButton from '@/components/ComingSoonButton.vue';
import EmptyState from '@/components/EmptyState.vue';
import type { LedgerColumn } from '@/components/LedgerTable.vue';
import LedgerTable from '@/components/LedgerTable.vue';
import Money from '@/components/Money.vue';
import PageContent from '@/components/PageContent.vue';
import Panel from '@/components/Panel.vue';
import ProjectHeader from '@/components/projects/ProjectHeader.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import type { StatementFigure } from '@/components/StatementStrip.vue';
import StatementStrip from '@/components/StatementStrip.vue';
import StatusLabel from '@/components/StatusLabel.vue';
import { Button } from '@/components/ui/button';
import type { MoneyValue, ProjectHeaderData, StatusValue } from '@/types';

type SiteRow = {
    id: number;
    label: string;
    site_manager: string | null;
    status: StatusValue;
    allocation: MoneyValue | null;
};

type BudgetOverview =
    | { approved: false }
    | {
          approved: true;
          original: MoneyValue;
          original_note: string;
          revised: MoneyValue;
          revised_label: string;
          revised_note: string;
          actual: MoneyValue | null;
          committed: MoneyValue | null;
          remaining: MoneyValue | null;
          categories: { id: number; name: string; budget: MoneyValue }[];
          total: MoneyValue;
      };

const props = defineProps<{
    project: ProjectHeaderData;
    siteOptions: { value: number; label: string }[];
    selectedSiteId: number | null;
    sites: SiteRow[];
    /** Null when the user's role cannot see budgets. */
    budget: BudgetOverview | null;
}>();

const budgetUrl = BudgetController.show.url(props.project.id);

const figures = computed<StatementFigure[]>(() => {
    const budget = props.budget;

    if (!budget?.approved) {
        return [];
    }

    return [
        {
            label: 'Original budget',
            value: budget.original,
            note: budget.original_note,
        },
        {
            label: budget.revised_label,
            value: budget.revised,
            note: budget.revised_note,
        },
        { label: 'Actual expenditure', value: budget.actual },
        { label: 'Committed', value: budget.committed },
        { label: 'Remaining', value: budget.remaining },
    ];
});

const categoryColumns: LedgerColumn[] = [
    { key: 'name', label: 'Category' },
    { key: 'budget', label: 'Budget', numeric: true },
    { key: 'actual', label: 'Actual', numeric: true },
    { key: 'committed', label: 'Committed', numeric: true },
    { key: 'remaining', label: 'Remaining', numeric: true },
    { key: 'used', label: 'Used', numeric: true },
];

const notTracked = ['actual', 'committed', 'remaining', 'used'];

const site = ref<string | number | null>(props.selectedSiteId);

function switchSite(value: string | number | null): void {
    router.get(
        ProjectController.show.url(props.project.id),
        { site: value ?? undefined },
        { preserveScroll: true, replace: true },
    );
}

/** Actual and advances fill in with the Requests and Advances modules. */
const siteColumns: LedgerColumn[] = [
    { key: 'label', label: 'Site' },
    { key: 'site_manager', label: 'Site manager' },
    { key: 'allocation', label: 'Allocation', numeric: true },
    { key: 'actual', label: 'Actual', numeric: true },
    { key: 'open_advances', label: 'Open advances', numeric: true },
    { key: 'used', label: 'Used', numeric: true },
];
</script>

<template>
    <Head :title="`${project.reference} ${project.name}`" />

    <ProjectHeader :project="project" current="overview">
        <template #actions>
            <SearchableSelect
                v-if="siteOptions.length > 1"
                v-model="site"
                :options="siteOptions"
                :placeholder="`All sites (${siteOptions.length})`"
                search-placeholder="Search sites…"
                aria-label="Site"
                class="w-56"
                @update:model-value="switchSite"
            />
            <Button v-if="project.can.proposeBudget" variant="outline" as-child>
                <Link :href="budgetUrl">Revise budget</Link>
            </Button>
            <ComingSoonButton module="Reports"
                >Cost summary PDF</ComingSoonButton
            >
            <ComingSoonButton module="Requests" variant="default"
                >New request</ComingSoonButton
            >
        </template>
    </ProjectHeader>

    <PageContent>
        <Panel v-if="budget" statement aria-label="Budget summary">
            <StatementStrip v-if="budget.approved" :figures="figures" />
            <EmptyState v-else>
                No approved budget yet. The original budget, revised budget,
                actual, committed and remaining figures appear here once a
                budget is approved.
                <template #action>
                    <Link
                        :href="budgetUrl"
                        class="text-status-blue hover:underline"
                        >Go to the budget</Link
                    >
                </template>
            </EmptyState>
        </Panel>

        <div class="flex flex-wrap items-start gap-6">
            <Panel
                v-if="budget"
                title="Budget vs actual by category"
                class="min-w-0 flex-[999_1_640px]"
            >
                <template #aside>
                    <Link
                        :href="budgetUrl"
                        class="text-status-blue hover:underline"
                        >Full budget</Link
                    >
                </template>
                <LedgerTable
                    v-if="budget.approved"
                    :columns="categoryColumns"
                    :rows="budget.categories"
                    :row-key="(row) => row.id"
                    :total="{ name: 'Total', budget: budget.total }"
                    min-width="780px"
                >
                    <template #cell-budget="{ row }">
                        <Money :value="row.budget" />
                    </template>
                    <template
                        v-for="key in notTracked"
                        :key="key"
                        #[`cell-${key}`]
                    >
                        <span class="text-ink-2">—</span>
                    </template>
                    <template #total-budget="{ value }">
                        <Money :value="value as MoneyValue" />
                    </template>
                    <template
                        v-for="key in notTracked"
                        :key="key"
                        #[`total-${key}`]
                        >—</template
                    >
                </LedgerTable>
                <EmptyState v-else>
                    Budget, actual, committed and remaining for each cost
                    category appear here once a budget is approved.
                </EmptyState>
            </Panel>
            <Panel title="Cost vs cash" class="min-w-0 flex-[1_1_340px]">
                <template #aside>Issued money is not cost</template>
                <EmptyState>
                    Actual costs, money owed to suppliers and advances not yet
                    accounted for are worked out here from payments and
                    accountabilities.
                </EmptyState>
            </Panel>
        </div>

        <div class="flex flex-wrap items-start gap-6">
            <Panel title="Sites" class="min-w-0 flex-[1_1_520px]">
                <template #aside>
                    <span class="flex items-center gap-3">
                        <Link
                            :href="ProjectSiteController.index.url(project.id)"
                            class="text-status-blue hover:underline"
                            >All sites</Link
                        >
                        <Button
                            v-if="project.can.addSite"
                            variant="outline"
                            size="sm"
                            as-child
                        >
                            <Link
                                :href="
                                    ProjectSiteController.index.url(project.id)
                                "
                                >Add site</Link
                            >
                        </Button>
                    </span>
                </template>
                <LedgerTable
                    :columns="siteColumns"
                    :rows="sites"
                    :row-key="(row) => row.id"
                    min-width="560px"
                    empty-text="No sites yet."
                >
                    <template #cell-label="{ row }">
                        {{ row.label }}
                        <StatusLabel
                            v-if="row.status.value !== 'active'"
                            :tone="row.status.tone"
                            class="ml-1.5"
                            >{{ row.status.label }}</StatusLabel
                        >
                    </template>
                    <template #cell-site_manager="{ row }">
                        {{ row.site_manager ?? '—' }}
                    </template>
                    <template #cell-allocation="{ row }">
                        <Money :value="row.allocation" />
                    </template>
                    <template
                        v-for="key in ['actual', 'open_advances', 'used']"
                        :key="key"
                        #[`cell-${key}`]
                    >
                        <span class="text-ink-2">—</span>
                    </template>
                </LedgerTable>
                <p
                    v-if="sites.length"
                    class="border-t border-rule-2 px-4 py-2.5 text-[12.5px] text-ink-2"
                >
                    Allocations come from the budget in force. Actual and open
                    advances appear with the Requests and Advances modules.
                </p>
            </Panel>
            <Panel title="Open requests" class="min-w-0 flex-[1_1_520px]">
                <EmptyState>
                    Requests raised against this project that are not yet
                    approved or paid appear here.
                </EmptyState>
            </Panel>
        </div>

        <div class="flex flex-wrap items-start gap-6">
            <Panel
                title="Advances not yet accounted for"
                class="min-w-0 flex-[999_1_680px]"
            >
                <EmptyState>
                    Money issued to staff on this project and not yet fully
                    accounted for appears here, showing issued, accepted,
                    returned and outstanding.
                </EmptyState>
            </Panel>
            <Panel title="Material stock" class="min-w-0 flex-[1_1_300px]">
                <template #aside><span class="caption">Phase 2</span></template>
                <EmptyState>
                    Stock on hand at this project's stores, from the stock
                    movement ledger.
                </EmptyState>
            </Panel>
        </div>
    </PageContent>
</template>
