<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import RoleController from '@/actions/App/Http/Controllers/Access/RoleController';
import UserController from '@/actions/App/Http/Controllers/Access/UserController';
import UserInvitationController from '@/actions/App/Http/Controllers/Access/UserInvitationController';
import type {
    AccessProject,
    Assignment,
} from '@/components/access/ProjectAccessPicker.vue';
import ProjectAccessPicker from '@/components/access/ProjectAccessPicker.vue';
import InputError from '@/components/InputError.vue';
import type { LedgerColumn } from '@/components/LedgerTable.vue';
import LedgerTable from '@/components/LedgerTable.vue';
import PageContent from '@/components/PageContent.vue';
import PageHeader from '@/components/PageHeader.vue';
import Panel from '@/components/Panel.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import StatusLabel from '@/components/StatusLabel.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { companySettingsTabs } from '@/lib/companySettings';

type RoleOption = { value: number; label: string };

type Person = {
    id: number;
    name: string;
    email: string;
    role_id: number | null;
    role: string;
    access: string;
    assignments: Assignment[];
    phone: string | null;
    job_title: string | null;
    is_active: boolean;
    last_active: string;
    is_self: boolean;
};

type Invitation = {
    id: number;
    name: string;
    email: string;
    role: string;
    access: string;
    sent_on: string;
    expired: boolean;
};

type RoleRow = {
    id: number;
    name: string;
    description: string | null;
    is_system: boolean;
    grants_everything: boolean;
    is_active: boolean;
    users: number;
    sees_all_projects: boolean;
};

const props = defineProps<{
    people: Person[];
    invitations: Invitation[];
    summary: { active: number; invited: number };
    roles: RoleRow[];
    matrix: { label: string; cells: Record<number, string> }[];
    roleOptions: RoleOption[];
    projects: AccessProject[];
    can: { invite: boolean; edit: boolean; manageRoles: boolean };
}>();

type Row =
    | ({ kind: 'person' } & Person)
    | ({ kind: 'invitation' } & Invitation);

const rows = computed<Row[]>(() => [
    ...props.people.map((person) => ({ kind: 'person' as const, ...person })),
    ...props.invitations.map((invitation) => ({
        kind: 'invitation' as const,
        ...invitation,
    })),
]);

const columns: LedgerColumn[] = [
    { key: 'name', label: 'Name' },
    { key: 'role', label: 'Role' },
    { key: 'access', label: 'Access to' },
    { key: 'phone', label: 'Phone' },
    { key: 'status', label: 'Status' },
    { key: 'last_active', label: 'Last active' },
    { key: 'actions', label: 'Actions', class: 'w-px' },
];

const subtitle = computed(() => {
    const active = `${props.summary.active} active ${props.summary.active === 1 ? 'user' : 'users'}`;
    const invited =
        props.summary.invited === 0
            ? ''
            : ` · ${props.summary.invited} ${props.summary.invited === 1 ? 'invitation' : 'invitations'} pending`;

    return `${active}${invited}.`;
});

function seesAllProjects(roleId: number | string | null): boolean {
    return props.roles.some(
        (role) => role.id === Number(roleId) && role.sees_all_projects,
    );
}

// Invite
const inviteOpen = ref(false);
const inviteRole = ref<string | number | null>(null);
const inviteAccess = ref<Assignment[]>([]);

function openInvite(): void {
    inviteRole.value = null;
    inviteAccess.value = [];
    inviteOpen.value = true;
}

// Edit
const editing = ref<Person | null>(null);
const editOpen = ref(false);
const editRole = ref<string | number | null>(null);
const editAccess = ref<Assignment[]>([]);

function edit(person: Person): void {
    editing.value = person;
    editRole.value = person.role_id;
    editAccess.value = person.assignments.map((row) => ({ ...row }));
    editOpen.value = true;
}

// The roles a person can be moved to: the ones the editor may give, plus
// the person's current role so the dropdown shows it.
const editRoleOptions = computed<RoleOption[]>(() => {
    const current = editing.value;

    if (
        current === null ||
        current.role_id === null ||
        props.roleOptions.some((option) => option.value === current.role_id)
    ) {
        return props.roleOptions;
    }

    return [
        { value: current.role_id, label: current.role },
        ...props.roleOptions,
    ];
});
</script>

<template>
    <Head title="Users & roles" />

    <PageHeader title="Company settings" :tabs="companySettingsTabs('users')">
        {{ subtitle }} People only see the projects and sites they're given.
        <template v-if="can.invite" #actions>
            <Button @click="openInvite">Invite user</Button>
        </template>
    </PageHeader>

    <PageContent>
        <Panel title="Users & roles">
            <LedgerTable
                :columns="columns"
                :rows="rows"
                :row-key="(row) => `${row.kind}-${row.id}`"
                min-width="60rem"
            >
                <template #cell-name="{ row }">
                    <div class="font-semibold">{{ row.name }}</div>
                    <div class="text-small text-ink-2">{{ row.email }}</div>
                </template>
                <template #cell-role="{ row }">
                    <span
                        v-if="row.kind === 'person' && row.role_id === null"
                        class="text-status-amber"
                        >No role · can do nothing</span
                    >
                    <template v-else>{{ row.role }}</template>
                </template>
                <template #cell-phone="{ row }">
                    {{ (row.kind === 'person' && row.phone) || '—' }}
                </template>
                <template #cell-status="{ row }">
                    <StatusLabel
                        v-if="row.kind === 'invitation'"
                        :tone="row.expired ? 'amber' : 'blue'"
                        hollow
                        >{{
                            row.expired
                                ? `Invitation expired`
                                : `Invited ${row.sent_on}`
                        }}</StatusLabel
                    >
                    <StatusLabel v-else-if="row.is_active" tone="green"
                        >Active</StatusLabel
                    >
                    <StatusLabel v-else tone="gray" hollow
                        >Switched off</StatusLabel
                    >
                </template>
                <template #cell-last_active="{ row }">
                    {{ row.kind === 'person' ? row.last_active : '—' }}
                </template>
                <template #cell-actions="{ row }">
                    <div class="flex gap-1 whitespace-nowrap">
                        <template
                            v-if="row.kind === 'invitation' && can.invite"
                        >
                            <Form
                                v-bind="
                                    UserInvitationController.resend.form(row.id)
                                "
                                v-slot="{ processing }"
                            >
                                <Button
                                    variant="link"
                                    size="sm"
                                    type="submit"
                                    :disabled="processing"
                                    >Resend</Button
                                >
                            </Form>
                            <Form
                                v-bind="
                                    UserInvitationController.destroy.form(
                                        row.id,
                                    )
                                "
                                v-slot="{ processing }"
                            >
                                <Button
                                    variant="link"
                                    size="sm"
                                    type="submit"
                                    class="text-status-red"
                                    :disabled="processing"
                                    >Cancel</Button
                                >
                            </Form>
                        </template>
                        <Button
                            v-else-if="row.kind === 'person' && can.edit"
                            variant="link"
                            size="sm"
                            @click="edit(row)"
                            >Edit</Button
                        >
                    </div>
                </template>
            </LedgerTable>
            <p class="border-t border-rule-2 px-4 py-2.5 text-small text-ink-2">
                Switched-off users can't sign in, and keep their full history.
                Invitations go by email and work once, for 7 days.
            </p>
        </Panel>

        <Panel title="What each role can do">
            <template #aside
                >Enforced on the server, not only in the interface</template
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
                                <Link
                                    v-if="can.manageRoles"
                                    :href="RoleController.edit.url(role.id)"
                                    class="hover:text-ink hover:underline"
                                    >{{ role.name }}</Link
                                >
                                <template v-else>{{ role.name }}</template>
                                <span
                                    v-if="!role.is_active"
                                    class="block font-normal normal-case"
                                    >switched off</span
                                >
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
            <div
                class="flex flex-wrap items-center justify-between gap-3 border-t border-rule-2 px-4 py-2.5 text-small text-ink-2"
            >
                <span
                    >No one can approve their own request. Procurement Officer
                    and Storekeeper roles arrive in Phase 2.</span
                >
                <Button v-if="can.manageRoles" variant="outline" as-child>
                    <Link :href="RoleController.create.url()">New role</Link>
                </Button>
            </div>
        </Panel>
    </PageContent>

    <Dialog v-model:open="inviteOpen">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Invite a user</DialogTitle>
                <DialogDescription>
                    They get an email with a link to choose a password. The link
                    works once, for 7 days.
                </DialogDescription>
            </DialogHeader>
            <Form
                v-bind="UserInvitationController.store.form()"
                class="flex flex-col gap-4"
                v-slot="{ errors, processing }"
                @success="inviteOpen = false"
            >
                <div class="grid gap-1.5">
                    <Label for="invite_name">Full name</Label>
                    <Input id="invite_name" name="name" required />
                    <InputError :message="errors.name" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="invite_email">Email</Label>
                    <Input
                        id="invite_email"
                        name="email"
                        type="email"
                        required
                    />
                    <InputError :message="errors.email" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="invite_role">Role</Label>
                    <SearchableSelect
                        id="invite_role"
                        v-model="inviteRole"
                        name="role_id"
                        :options="roleOptions"
                        placeholder="Choose a role"
                        search-placeholder="Search roles…"
                        :invalid="!!errors.role_id"
                    />
                    <InputError :message="errors.role_id" />
                </div>
                <div class="grid gap-1.5">
                    <Label>Projects & sites</Label>
                    <p
                        v-if="seesAllProjects(inviteRole)"
                        class="text-small text-ink-2"
                    >
                        This role sees all projects.
                    </p>
                    <ProjectAccessPicker
                        v-else
                        v-model="inviteAccess"
                        :projects="projects"
                    />
                    <InputError :message="errors.assignments" />
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="inviteOpen = false"
                        >Cancel</Button
                    >
                    <Button type="submit" :disabled="processing"
                        >Send invitation</Button
                    >
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>

    <Dialog v-model:open="editOpen">
        <DialogContent v-if="editing" class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ editing.name }}</DialogTitle>
                <DialogDescription>{{ editing.email }}</DialogDescription>
            </DialogHeader>
            <Form
                v-bind="UserController.update.form(editing.id)"
                class="flex flex-col gap-4"
                v-slot="{ errors, processing }"
                @success="editOpen = false"
            >
                <div class="grid gap-1.5">
                    <Label for="edit_role">Role</Label>
                    <SearchableSelect
                        id="edit_role"
                        v-model="editRole"
                        name="role_id"
                        :options="editRoleOptions"
                        search-placeholder="Search roles…"
                        :disabled="editing.is_self"
                        :invalid="!!errors.role_id"
                    />
                    <input
                        v-if="editing.is_self"
                        type="hidden"
                        name="role_id"
                        :value="editing.role_id ?? ''"
                    />
                    <p v-if="editing.is_self" class="text-small text-ink-2">
                        You can't change your own role.
                    </p>
                    <InputError :message="errors.role_id" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="edit_phone">Phone</Label>
                        <Input
                            id="edit_phone"
                            name="phone"
                            :default-value="editing.phone ?? ''"
                            placeholder="e.g. 0772 418 230"
                        />
                        <InputError :message="errors.phone" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="edit_job_title">Job title</Label>
                        <Input
                            id="edit_job_title"
                            name="job_title"
                            :default-value="editing.job_title ?? ''"
                        />
                        <InputError :message="errors.job_title" />
                    </div>
                </div>
                <div class="grid gap-1.5">
                    <Label>Projects & sites</Label>
                    <p
                        v-if="seesAllProjects(editRole)"
                        class="text-small text-ink-2"
                    >
                        This role sees all projects.
                    </p>
                    <ProjectAccessPicker
                        v-else
                        v-model="editAccess"
                        :projects="projects"
                    />
                </div>
                <InputError :message="errors.user" />
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="editOpen = false"
                        >Cancel</Button
                    >
                    <Button type="submit" :disabled="processing">Save</Button>
                </DialogFooter>
            </Form>
            <div
                v-if="!editing.is_self"
                class="flex items-center justify-between gap-3 border-t border-rule-2 pt-3 text-small text-ink-2"
            >
                <span v-if="editing.is_active"
                    >Switching someone off stops them signing in. Everything
                    they recorded stays under their name.</span
                >
                <span v-else>{{ editing.name }} can't sign in.</span>
                <Form
                    v-bind="
                        editing.is_active
                            ? UserController.deactivate.form(editing.id)
                            : UserController.reactivate.form(editing.id)
                    "
                    v-slot="{ errors, processing }"
                    @success="editOpen = false"
                >
                    <Button
                        type="submit"
                        variant="outline"
                        :class="editing.is_active ? 'text-status-red' : ''"
                        :disabled="processing"
                        >{{
                            editing.is_active ? 'Switch off' : 'Switch back on'
                        }}</Button
                    >
                    <InputError :message="errors.user ?? errors.role_id" />
                </Form>
            </div>
        </DialogContent>
    </Dialog>
</template>
