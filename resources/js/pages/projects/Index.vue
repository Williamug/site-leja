<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import ProjectController from '@/actions/App/Http/Controllers/Projects/ProjectController';
import EmptyState from '@/components/EmptyState.vue';
import FilterBar from '@/components/FilterBar.vue';
import type { LedgerColumn } from '@/components/LedgerTable.vue';
import LedgerTable from '@/components/LedgerTable.vue';
import Money from '@/components/Money.vue';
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

const columns: LedgerColumn[] = [
    { key: 'reference', label: 'Ref' },
    { key: 'name', label: 'Project' },
    { key: 'client_name', label: 'Client' },
    { key: 'project_manager', label: 'Project manager' },
    { key: 'sites_count', label: 'Sites', numeric: true },
    { key: 'contract_value', label: 'Contract value', numeric: true },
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
        </form>
    </FilterBar>

    <PageContent>
        <Panel>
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
                    min-width="880px"
                    empty-text="No projects match these filters."
                >
                    <template #cell-reference="{ row }">
                        <Link
                            :href="ProjectController.show.url(row.id)"
                            class="font-medium text-status-blue hover:underline"
                            >{{ row.reference }}</Link
                        >
                    </template>
                    <template #cell-project_manager="{ row }">
                        {{ row.project_manager ?? '—' }}
                    </template>
                    <template #cell-client_name="{ row }">
                        {{ row.client_name ?? '—' }}
                    </template>
                    <template #cell-contract_value="{ row }">
                        <Money :value="row.contract_value" />
                    </template>
                    <template #cell-status="{ row }">
                        <StatusLabel :tone="row.status.tone">{{
                            row.status.label
                        }}</StatusLabel>
                    </template>
                </LedgerTable>
                <Pagination :page="projects" />
            </template>
        </Panel>
    </PageContent>
</template>
