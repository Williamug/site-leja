<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import RoleController from '@/actions/App/Http/Controllers/Access/RoleController';
import InputError from '@/components/InputError.vue';
import ModuleShell from '@/components/ModuleShell.vue';
import Panel from '@/components/Panel.vue';
import StatusLabel from '@/components/StatusLabel.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { userManagementSections } from '@/lib/userManagement';

type Ability = { name: string; description: string; held: boolean };
type Module = {
    key: string;
    label: string;
    description: string;
    pending: string | null;
    abilities: Ability[];
};

const props = defineProps<{
    role: {
        id: number;
        name: string;
        description: string | null;
        is_system: boolean;
        grants_everything: boolean;
        users: number;
    } | null;
    granted: string[];
    modules: Module[];
}>();

const selected = ref<string[]>([...props.granted]);
const locked = computed(() => props.role?.grants_everything ?? false);

/**
 * A box can be ticked only for a permission the editor holds, unless the
 * role already has it (D19: nobody gives a permission they don't hold). The
 * server checks again.
 */
function canTick(ability: Ability): boolean {
    return (
        !locked.value && (ability.held || props.granted.includes(ability.name))
    );
}

function toggleModule(module: Module, on: boolean): void {
    const tickable = module.abilities.filter(canTick).map((a) => a.name);
    const others = selected.value.filter((name) => !tickable.includes(name));
    selected.value = on ? [...others, ...tickable] : others;
}

function allTicked(module: Module): boolean {
    return module.abilities.every((a) => selected.value.includes(a.name));
}
</script>

<template>
    <Head :title="role ? role.name : 'New role'" />

    <ModuleShell
        label="User management"
        :sections="userManagementSections('roles')"
        :title="role ? role.name : 'New role'"
        :breadcrumbs="[
            { title: 'Roles & permissions', href: RoleController.index.url() },
            { title: role ? role.name : 'New role', href: '#' },
        ]"
    >
        <template #intro>
            <template v-if="role">
                {{ role.users }}
                {{ role.users === 1 ? 'person holds' : 'people hold' }}
                this role. A change applies from each person's next click.
            </template>
            <template v-else>
                Name the role and tick the permissions it gives. You can only
                give permissions you hold yourself.
            </template>
        </template>
        <template v-if="role" #status>
            <StatusLabel v-if="role.grants_everything" tone="ink"
                >Holds everything</StatusLabel
            >
            <StatusLabel v-else-if="role.is_system" tone="gray" hollow
                >System role</StatusLabel
            >
        </template>

        <Form
            v-bind="
                role
                    ? RoleController.update.form(role.id)
                    : RoleController.store.form()
            "
            class="flex flex-col gap-4"
            v-slot="{ errors, processing }"
        >
            <Panel title="Role" padded>
                <div class="grid gap-4 sm:grid-cols-[16rem_1fr]">
                    <div class="grid gap-1.5">
                        <Label for="name">Name</Label>
                        <Input
                            id="name"
                            name="name"
                            :default-value="role?.name ?? ''"
                            :readonly="role?.is_system"
                            required
                        />
                        <p v-if="role?.is_system" class="text-small text-ink-2">
                            A system role keeps its name.
                        </p>
                        <InputError :message="errors.name" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="description">What it's for</Label>
                        <Input
                            id="description"
                            name="description"
                            :default-value="role?.description ?? ''"
                            placeholder="e.g. Checks site stores and casual labour"
                        />
                        <InputError :message="errors.description" />
                    </div>
                </div>
            </Panel>

            <Panel title="Permissions">
                <template #aside>
                    <template v-if="locked"
                        >The {{ role?.name }} role holds every permission,
                        including new ones, so the company can always be
                        run.</template
                    >
                    <template v-else>Enforced on the server</template>
                </template>
                <input
                    v-if="selected.length === 0"
                    type="hidden"
                    name="abilities"
                    value=""
                />
                <input
                    v-for="name in selected"
                    :key="name"
                    type="hidden"
                    name="abilities[]"
                    :value="name"
                />
                <div
                    v-for="module in modules"
                    :key="module.key"
                    class="border-b border-rule-2 px-4 py-3 last:border-b-0"
                >
                    <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                        <label class="flex items-center gap-2 font-semibold">
                            <input
                                type="checkbox"
                                class="size-4 accent-ink"
                                :checked="allTicked(module)"
                                :disabled="locked"
                                @change="
                                    toggleModule(
                                        module,
                                        ($event.target as HTMLInputElement)
                                            .checked,
                                    )
                                "
                            />
                            {{ module.label }}
                        </label>
                        <span class="text-small text-ink-2">{{
                            module.description
                        }}</span>
                        <StatusLabel v-if="module.pending" tone="gray" hollow
                            >Pages arrive with {{ module.pending }}</StatusLabel
                        >
                    </div>
                    <div class="mt-2 grid gap-1.5 pl-6 sm:grid-cols-2">
                        <label
                            v-for="ability in module.abilities"
                            :key="ability.name"
                            class="flex items-start gap-2"
                            :class="canTick(ability) ? '' : 'text-ink-2'"
                        >
                            <input
                                v-model="selected"
                                type="checkbox"
                                class="mt-0.5 size-4 accent-ink"
                                :value="ability.name"
                                :disabled="!canTick(ability)"
                            />
                            <span>
                                {{ ability.description }}
                                <span
                                    v-if="!ability.held && !locked"
                                    class="block text-small"
                                    >You don't hold this permission, so you
                                    can't give it.</span
                                >
                            </span>
                        </label>
                    </div>
                </div>
            </Panel>
            <InputError :message="errors.abilities" />

            <div class="flex flex-wrap items-center gap-2">
                <Button v-if="!locked" type="submit" :disabled="processing">{{
                    role ? 'Save role' : 'Create role'
                }}</Button>
                <Button variant="outline" as-child>
                    <Link :href="RoleController.index.url()">{{
                        locked ? 'Back' : 'Cancel'
                    }}</Link>
                </Button>
            </div>
        </Form>

        <Form
            v-if="role && !role.is_system"
            v-bind="RoleController.destroy.form(role.id)"
            class="flex items-center justify-between gap-3 border-t border-rule pt-4 text-small text-ink-2"
            v-slot="{ errors, processing }"
        >
            <span
                >A role can be deleted once nobody holds it and no invitation
                uses it.</span
            >
            <Button
                type="submit"
                variant="outline"
                class="text-status-red"
                :disabled="processing || role.users > 0"
                >Delete role</Button
            >
            <InputError :message="errors.role" />
        </Form>
    </ModuleShell>
</template>
