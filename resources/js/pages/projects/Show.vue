<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import ProjectAssignmentController from '@/actions/App/Http/Controllers/Projects/ProjectAssignmentController';
import ProjectController from '@/actions/App/Http/Controllers/Projects/ProjectController';
import EmptyState from '@/components/EmptyState.vue';
import type { LedgerColumn } from '@/components/LedgerTable.vue';
import LedgerTable from '@/components/LedgerTable.vue';
import Money from '@/components/Money.vue';
import PageContent from '@/components/PageContent.vue';
import PageHeader from '@/components/PageHeader.vue';
import Panel from '@/components/Panel.vue';
import AssignDialog from '@/components/projects/AssignDialog.vue';
import type { EditableSite } from '@/components/projects/SiteDialog.vue';
import SiteDialog from '@/components/projects/SiteDialog.vue';
import StatusLabel from '@/components/StatusLabel.vue';
import { Button } from '@/components/ui/button';
import type { MoneyValue, Option, Person, StatusValue } from '@/types';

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
    project: {
        id: number;
        reference: string;
        name: string;
        client_name: string | null;
        description: string | null;
        location: string | null;
        contract_value: MoneyValue | null;
        start_date: string | null;
        expected_completion_date: string | null;
        project_manager: string | null;
        created_by: string;
        created_at: string | null;
        status: StatusValue;
    };
    sites: SiteRow[];
    assignments: AssignmentRow[];
    people: Person[];
    siteStatuses: Option[];
    can: { edit: boolean; assign: boolean; addSite: boolean };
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
    { key: 'reference', label: 'Ref' },
    { key: 'name', label: 'Site' },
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
    <Head :title="`${project.reference} ${project.name}`" />

    <PageHeader
        :title="project.name"
        :breadcrumbs="[
            { title: 'Projects', href: ProjectController.index.url() },
            {
                title: project.reference,
                href: ProjectController.show.url(project.id),
            },
        ]"
        :tabs="[
            {
                title: 'Overview',
                href: ProjectController.show.url(project.id),
                current: true,
            },
        ]"
    >
        <template #status>
            <StatusLabel :tone="project.status.tone">{{
                project.status.label
            }}</StatusLabel>
        </template>
        <template #actions>
            <Button v-if="can.edit" variant="outline" as-child>
                <Link :href="ProjectController.edit.url(project.id)"
                    >Edit project</Link
                >
            </Button>
        </template>
    </PageHeader>

    <PageContent>
        <Panel padded aria-label="Project details">
            <dl class="grid gap-x-8 gap-y-4 sm:grid-cols-2 lg:grid-cols-5">
                <div>
                    <dt class="caption">Client</dt>
                    <dd class="mt-1">{{ project.client_name ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="caption">Location</dt>
                    <dd class="mt-1">{{ project.location ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="caption">Contract value</dt>
                    <dd class="mt-1">
                        <Money
                            v-if="project.contract_value"
                            :value="project.contract_value"
                        />
                        <template v-else>—</template>
                    </dd>
                </div>
                <div>
                    <dt class="caption">Schedule</dt>
                    <dd class="mt-1">
                        {{ project.start_date ?? 'Not set' }} –
                        {{ project.expected_completion_date ?? 'Not set' }}
                    </dd>
                </div>
                <div>
                    <dt class="caption">Project manager</dt>
                    <dd class="mt-1">
                        {{ project.project_manager ?? 'Not yet assigned' }}
                    </dd>
                </div>
            </dl>
            <p
                v-if="project.description"
                class="mt-4 max-w-3xl border-t border-rule-2 pt-4 text-ink-2"
            >
                {{ project.description }}
            </p>
            <p class="mt-4 text-small text-ink-2">
                Created by {{ project.created_by }} on
                {{ project.created_at }}
            </p>
        </Panel>

        <Panel title="Budget">
            <EmptyState>
                The original budget, revisions, actual and committed spend will
                appear here once a budget is approved.
            </EmptyState>
        </Panel>

        <Panel title="Sites">
            <template v-if="can.addSite" #aside>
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
                min-width="720px"
                empty-text="No sites yet. A project can have one site or several work locations."
            >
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
                        v-if="can.assign"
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
                        v-if="can.assign"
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
        v-if="can.assign"
        v-model:open="assignDialogOpen"
        :project-id="project.id"
        :people="people"
        :sites="sites"
    />
</template>
