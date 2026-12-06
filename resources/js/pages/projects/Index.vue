<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ProjectController from '@/actions/App/Http/Controllers/Projects/ProjectController';
import EmptyState from '@/components/EmptyState.vue';
import FilterBar from '@/components/FilterBar.vue';
import type { LedgerColumn } from '@/components/LedgerTable.vue';
import LedgerTable from '@/components/LedgerTable.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import PageContent from '@/components/PageContent.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import Panel from '@/components/Panel.vue';
import StatusLabel from '@/components/StatusLabel.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Option, Paginated, ProjectListItem } from '@/types';

const props = defineProps<{
    projects: Paginated<ProjectListItem>;
    filters: { status: string | null; search: string | null };
    statuses: Option[];
    can: { create: boolean };
}>();

const status = ref<string | number | null>(props.filters.status);
const search = ref(props.filters.search ?? '');

const hasFilters = computed(
    () => !!props.filters.status || !!props.filters.search,
);

function resetFilters(): void {
    status.value = null;
    search.value = '';
    router.get(ProjectController.index.url(), {}, { replace: true });
}

function applyFilters(): void {
    router.get(
        ProjectController.index.url(),
        {
            status: status.value || undefined,
            search: search.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}

/**
 * The design's "Budget position by project" table. Budget figures fill in
 * with the Budgets module.
 */
const budgetColumns = [
    'revised_budget',
    'actual',
    'committed',
    'remaining',
    'used',
] as const;

const columns: LedgerColumn[] = [
    { key: 'reference', label: 'Ref' },
    { key: 'name', label: 'Project' },
    { key: 'project_manager', label: 'Project manager' },
    { key: 'revised_budget', label: 'Revised budget', numeric: true },
    { key: 'actual', label: 'Actual', numeric: true },
    { key: 'committed', label: 'Committed', numeric: true },
    { key: 'remaining', label: 'Remaining', numeric: true },
    { key: 'used', label: 'Used', numeric: true },
    { key: 'status', label: 'Status' },
];
</script>

<template>
    <Head title="Projects" />

    <PageHeader title="Projects">
        <template #actions>
            <Button v-if="can.create" as-child>
                <Link :href="ProjectController.create.url()">New project</Link>
            </Button>
        </template>
        All amounts in Uganda shillings (UGX)
    </PageHeader>

    <FilterBar>
        <form
            class="flex flex-wrap items-center gap-3"
            @submit.prevent="applyFilters"
        >
            <label class="caption flex items-center gap-2">
                Status
                <SearchableSelect
                    v-model="status"
                    :options="statuses"
                    placeholder="All statuses"
                    class="w-48 font-sans tracking-normal normal-case"
                    @update:model-value="applyFilters"
                />
            </label>
            <Input
                v-model="search"
                type="search"
                placeholder="Reference, name or client"
                aria-label="Search projects"
                class="h-9 w-64"
            />
            <Button type="submit" variant="outline" size="sm">Search</Button>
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
        <Panel>
            <template #aside>
                Used = (actual + committed) ÷ revised budget
            </template>
            <EmptyState
                v-if="
                    projects.total === 0 && !filters.status && !filters.search
                "
            >
                Projects you create or are assigned to will appear here.
                <template v-if="can.create" #action>
                    <Button as-child>
                        <Link :href="ProjectController.create.url()"
                            >New project</Link
                        >
                    </Button>
                </template>
            </EmptyState>
            <template v-else>
                <LedgerTable
                    :columns="columns"
                    :rows="projects.data"
                    :row-key="(row) => row.id"
                    min-width="1000px"
                    empty-text="No projects match these filters."
                >
                    <template #cell-name="{ row }">
                        <Link
                            :href="ProjectController.show.url(row.id)"
                            class="text-status-blue hover:text-link-hover hover:underline"
                            >{{ row.name }}</Link
                        >
                        <span
                            v-if="row.client_name"
                            class="block text-small text-ink-2"
                            >{{ row.client_name }}</span
                        >
                    </template>
                    <template
                        v-for="key in budgetColumns"
                        :key="key"
                        #[`cell-${key}`]
                    >
                        <span class="text-ink-2">—</span>
                    </template>
                    <template #cell-project_manager="{ row }">
                        {{ row.project_manager ?? '—' }}
                    </template>
                    <template #cell-status="{ row }">
                        <StatusLabel
                            :tone="row.status.tone"
                            :hollow="row.status.hollow"
                            :struck="row.status.struck"
                            >{{ row.status.label }}</StatusLabel
                        >
                    </template>
                </LedgerTable>
                <p
                    class="border-t border-rule-2 px-4 py-2.5 text-[12.5px] text-ink-2"
                >
                    Budget figures appear once each project has an approved
                    budget.
                </p>
                <Pagination :page="projects" />
            </template>
        </Panel>
    </PageContent>
</template>
