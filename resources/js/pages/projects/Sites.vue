<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import ProjectAssignmentController from '@/actions/App/Http/Controllers/Projects/ProjectAssignmentController';
import type { LedgerColumn } from '@/components/LedgerTable.vue';
import LedgerTable from '@/components/LedgerTable.vue';
import PageContent from '@/components/PageContent.vue';
import Panel from '@/components/Panel.vue';
import AssignDialog from '@/components/projects/AssignDialog.vue';
import ProjectHeader from '@/components/projects/ProjectHeader.vue';
import type { EditableSite } from '@/components/projects/SiteDialog.vue';
import SiteDialog from '@/components/projects/SiteDialog.vue';
import StatusLabel from '@/components/StatusLabel.vue';
import { Button } from '@/components/ui/button';
import type { Option, Person, ProjectHeaderData, StatusValue } from '@/types';

type SiteRow = EditableSite & {
    site_manager: string | null;
    status: StatusValue;
    can_edit: boolean;
};

type AssignmentRow = {
    id: number;
    user: string;
    role: string | null;
    scope: string;
};

const props = defineProps<{
    project: ProjectHeaderData;
    sites: SiteRow[];
    assignments: AssignmentRow[];
    people: Person[];
    siteStatuses: Option[];
}>();

const siteDialogOpen = ref(false);
const editingSite = ref<SiteRow | null>(null);
const assignDialogOpen = ref(false);

function openSiteDialog(site: SiteRow | null): void {
    editingSite.value = site;
    siteDialogOpen.value = true;
}

function removeAssignment(assignment: AssignmentRow): void {
    router.delete(
        ProjectAssignmentController.destroy.url({
            project: props.project.id,
            assignment: assignment.id,
        }),
        { preserveScroll: true },
    );
}

const siteColumns: LedgerColumn[] = [
    { key: 'code', label: 'Code', class: 'w-20' },
    { key: 'name', label: 'Site' },
    { key: 'reference', label: 'Ref' },
    { key: 'location', label: 'Location' },
    { key: 'site_manager', label: 'Site manager' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: '', class: 'w-px' },
];

const teamColumns: LedgerColumn[] = [
    { key: 'user', label: 'Person' },
    { key: 'role', label: 'Role' },
    { key: 'scope', label: 'Access to' },
    { key: 'actions', label: '', class: 'w-px' },
];
</script>

<template>
    <Head :title="`Sites · ${project.reference}`" />

    <ProjectHeader :project="project" current="sites" />

    <PageContent>
        <Panel title="Sites">
            <template v-if="project.can.addSite" #aside>
                <Button
                    variant="outline"
                    size="sm"
                    @click="openSiteDialog(null)"
                    >Add site</Button
                >
            </template>
            <LedgerTable
                :columns="siteColumns"
                :rows="sites"
                :row-key="(row) => row.id"
                min-width="760px"
                empty-text="No sites yet. A project can have one site or several work locations."
            >
                <template #cell-code="{ row }">
                    <span class="font-narrow font-semibold">{{
                        row.code ?? '—'
                    }}</span>
                </template>
                <template #cell-location="{ row }">
                    {{ row.location ?? '—' }}
                </template>
                <template #cell-site_manager="{ row }">
                    {{ row.site_manager ?? 'Not yet assigned' }}
                </template>
                <template #cell-status="{ row }">
                    <StatusLabel :tone="row.status.tone">{{
                        row.status.label
                    }}</StatusLabel>
                </template>
                <template #cell-actions="{ row }">
                    <Button
                        v-if="row.can_edit"
                        variant="link"
                        size="sm"
                        @click="openSiteDialog(row)"
                        >Edit</Button
                    >
                </template>
            </LedgerTable>
        </Panel>

        <Panel title="Assigned people">
            <template #aside>
                <span class="flex items-center gap-3">
                    <span class="hidden sm:inline"
                        >The project manager and site managers see the project
                        without an assignment</span
                    >
                    <Button
                        v-if="project.can.assign"
                        variant="outline"
                        size="sm"
                        @click="assignDialogOpen = true"
                        >Assign a person</Button
                    >
                </span>
            </template>
            <LedgerTable
                :columns="teamColumns"
                :rows="assignments"
                :row-key="(row) => row.id"
                empty-text="Nobody else is assigned yet."
            >
                <template #cell-role="{ row }">
                    {{ row.role ?? '—' }}
                </template>
                <template #cell-actions="{ row }">
                    <Button
                        v-if="project.can.assign"
                        variant="link"
                        size="sm"
                        class="text-status-red"
                        @click="removeAssignment(row)"
                        >Remove</Button
                    >
                </template>
            </LedgerTable>
        </Panel>
    </PageContent>

    <SiteDialog
        v-model:open="siteDialogOpen"
        :project-id="project.id"
        :site="editingSite"
        :people="people"
        :statuses="siteStatuses"
    />
    <AssignDialog
        v-if="project.can.assign"
        v-model:open="assignDialogOpen"
        :project-id="project.id"
        :people="people"
        :sites="sites"
    />
</template>
