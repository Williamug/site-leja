<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import RoleController from '@/actions/App/Http/Controllers/Access/RoleController';
import type { LedgerColumn } from '@/components/LedgerTable.vue';
import LedgerTable from '@/components/LedgerTable.vue';
import ModuleShell from '@/components/ModuleShell.vue';
import Panel from '@/components/Panel.vue';
import StatusLabel from '@/components/StatusLabel.vue';
import { Button } from '@/components/ui/button';
import { userManagementSections } from '@/lib/userManagement';

type RoleRow = {
    id: number;
    name: string;
    description: string | null;
    is_system: boolean;
    grants_everything: boolean;
    is_active: boolean;
    users: number;
    permissions: number;
};

defineProps<{
    roles: RoleRow[];
    totalPermissions: number;
    matrix: { label: string; cells: Record<number, string> }[];
    can: { manage: boolean };
}>();

const columns: LedgerColumn[] = [
    { key: 'name', label: 'Role' },
    { key: 'type', label: 'Type' },
    { key: 'users', label: 'People', numeric: true },
    { key: 'permissions', label: 'Permissions' },
    { key: 'actions', label: 'Actions', class: 'w-px' },
];
</script>

<template>
    <Head title="Roles & permissions" />

    <ModuleShell
        label="User management"
        title="User management"
        :sections="userManagementSections('roles')"
    >
        <template #intro>
            Each person holds one role, and a role is a set of permissions.
            Change a role's permissions and everyone holding it gets the change
            on their next click.
        </template>
        <template v-if="can.manage" #actions>
            <Button as-child>
                <Link :href="RoleController.create.url()">New role</Link>
            </Button>
        </template>

        <Panel title="Roles">
            <template #aside>{{ roles.length }} roles</template>
            <LedgerTable
                :columns="columns"
                :rows="roles"
                :row-key="(row) => row.id"
                min-width="44rem"
            >
                <template #cell-name="{ row }">
                    <Link
                        v-if="can.manage"
                        :href="RoleController.edit.url(row.id)"
                        class="font-semibold hover:underline"
                        >{{ row.name }}</Link
                    >
                    <span v-else class="font-semibold">{{ row.name }}</span>
                    <div v-if="row.description" class="text-small text-ink-2">
                        {{ row.description }}
                    </div>
                </template>
                <template #cell-type="{ row }">
                    <div class="flex flex-wrap gap-1.5">
                        <StatusLabel v-if="row.grants_everything" tone="ink"
                            >Holds everything</StatusLabel
                        >
                        <StatusLabel
                            v-else-if="row.is_system"
                            tone="gray"
                            hollow
                            >System</StatusLabel
                        >
                        <StatusLabel v-else tone="blue" hollow
                            >Company's own</StatusLabel
                        >
                        <StatusLabel v-if="!row.is_active" tone="amber" hollow
                            >Switched off</StatusLabel
                        >
                    </div>
                </template>
                <template #cell-users="{ row }">{{ row.users }}</template>
                <template #cell-permissions="{ row }">
                    <span v-if="row.grants_everything"
                        >All, including new ones</span
                    >
                    <template v-else
                        >{{ row.permissions }} of
                        {{ totalPermissions }}</template
                    >
                </template>
                <template #cell-actions="{ row }">
                    <Button v-if="can.manage" variant="link" size="sm" as-child>
                        <Link :href="RoleController.edit.url(row.id)">{{
                            row.grants_everything
                                ? 'View permissions'
                                : 'Edit permissions'
                        }}</Link>
                    </Button>
                </template>
            </LedgerTable>
            <p class="border-t border-rule-2 px-4 py-2.5 text-small text-ink-2">
                System roles keep their names; their permissions can be changed.
                A role can be deleted once nobody holds it.
            </p>
        </Panel>

        <Panel title="What each role can do">
            <template #aside
                >Worked out from each role's permissions, and enforced on the
                server</template
            >
            <div class="overflow-x-auto">
                <table class="w-full min-w-[44rem] border-collapse">
                    <thead>
                        <tr>
                            <th
                                class="border-b border-ink bg-surface px-2.5 py-2 text-left font-narrow text-[12px] font-semibold tracking-[.05em] text-ink-2 uppercase"
                            >
                                Permission
                            </th>
                            <th
                                v-for="role in roles"
                                :key="role.id"
                                class="border-b border-ink bg-surface px-2.5 py-2 text-center font-narrow text-[12px] font-semibold tracking-[.05em] text-ink-2 uppercase"
                            >
                                {{ role.name }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="row in matrix"
                            :key="row.label"
                            class="hover:bg-surface-hover"
                        >
                            <td class="border-b border-rule-2 px-2.5 py-2">
                                {{ row.label }}
                            </td>
                            <td
                                v-for="role in roles"
                                :key="role.id"
                                class="border-b border-rule-2 px-2.5 py-2 text-center"
                                :class="
                                    row.cells[role.id] === '—'
                                        ? 'text-ink-2'
                                        : 'text-ink'
                                "
                            >
                                {{ row.cells[role.id] }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="border-t border-rule-2 px-4 py-2.5 text-small text-ink-2">
                No one can approve their own request. Procurement Officer and
                Storekeeper roles arrive in Phase 2.
            </p>
        </Panel>
    </ModuleShell>
</template>
