<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import ProjectController from '@/actions/App/Http/Controllers/Projects/ProjectController';
import ProjectSiteController from '@/actions/App/Http/Controllers/Projects/ProjectSiteController';
import ComingSoonButton from '@/components/ComingSoonButton.vue';
import EmptyState from '@/components/EmptyState.vue';
import type { LedgerColumn } from '@/components/LedgerTable.vue';
import LedgerTable from '@/components/LedgerTable.vue';
import PageContent from '@/components/PageContent.vue';
import Panel from '@/components/Panel.vue';
import ProjectHeader from '@/components/projects/ProjectHeader.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import StatusLabel from '@/components/StatusLabel.vue';
import { Button } from '@/components/ui/button';
import type { ProjectHeaderData, StatusValue } from '@/types';

type SiteRow = {
    id: number;
    label: string;
    site_manager: string | null;
    status: StatusValue;
};

const props = defineProps<{
    project: ProjectHeaderData;
    siteOptions: { value: number; label: string }[];
    selectedSiteId: number | null;
    sites: SiteRow[];
}>();

const site = ref<string | number | null>(props.selectedSiteId);

function switchSite(value: string | number | null): void {
    router.get(
        ProjectController.show.url(props.project.id),
        { site: value ?? undefined },
        { preserveScroll: true, replace: true },
    );
}

/** Money columns fill in when the Budgets and Advances modules exist. */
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
            <ComingSoonButton module="Budgets">Revise budget</ComingSoonButton>
            <ComingSoonButton module="Reports"
                >Cost summary PDF</ComingSoonButton
            >
            <ComingSoonButton module="Requests" variant="default"
                >New request</ComingSoonButton
            >
        </template>
    </ProjectHeader>

    <PageContent>
        <Panel statement aria-label="Budget summary">
            <EmptyState>
                No approved budget yet. The original budget, revised budget,
                actual, committed and remaining figures appear here once a
                budget is approved.
            </EmptyState>
        </Panel>

        <div class="flex flex-wrap items-start gap-6">
            <Panel
                title="Budget vs actual by category"
                class="min-w-0 flex-[999_1_640px]"
            >
                <EmptyState>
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
                    <template
                        v-for="key in [
                            'allocation',
                            'actual',
                            'open_advances',
                            'used',
                        ]"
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
                    Allocation, actual and open advances appear with the Budgets
                    and Advances modules.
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
