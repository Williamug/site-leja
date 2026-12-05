<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import type { FormComponentProps } from '@inertiajs/core';
import { ref } from 'vue';
import AmountInput from '@/components/AmountInput.vue';
import InputError from '@/components/InputError.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Option, Person, ProjectFormValues } from '@/types';

/**
 * The project details form, shared by Create and Edit.
 */
const { values, people, statuses, action, cancelHref, submitLabel } =
    defineProps<{
        values: ProjectFormValues;
        people: Person[];
        statuses: Option[];
        action: Pick<FormComponentProps, 'action' | 'method'>;
        cancelHref: string;
        submitLabel: string;
    }>();

const contractValue = ref(values.contract_value);
const projectManagerId = ref<number | null>(values.project_manager_id);
const status = ref(values.status);

const managerOptions = people.map((person) => ({
    value: person.id,
    label: person.role ? `${person.name} · ${person.role}` : person.name,
}));
</script>

<template>
    <Form
        v-bind="action"
        class="flex flex-col gap-5"
        v-slot="{ errors, processing }"
    >
        <div class="grid gap-1.5">
            <Label for="name">Project name</Label>
            <Input
                id="name"
                name="name"
                :default-value="values.name"
                required
                :aria-invalid="!!errors.name || undefined"
            />
            <InputError :message="errors.name" />
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div class="grid gap-1.5">
                <Label for="client_name">Client or project owner</Label>
                <Input
                    id="client_name"
                    name="client_name"
                    :default-value="values.client_name ?? ''"
                />
                <InputError :message="errors.client_name" />
            </div>
            <div class="grid gap-1.5">
                <Label for="location">Location</Label>
                <Input
                    id="location"
                    name="location"
                    :default-value="values.location ?? ''"
                />
                <InputError :message="errors.location" />
            </div>
        </div>

        <div class="grid gap-1.5">
            <Label for="description">Description</Label>
            <textarea
                id="description"
                name="description"
                rows="3"
                class="w-full rounded border border-field bg-surface px-2.5 py-2 text-body text-ink outline-none"
                :value="values.description ?? ''"
            />
            <InputError :message="errors.description" />
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div class="grid gap-1.5">
                <Label for="contract_value">Contract value</Label>
                <AmountInput
                    id="contract_value"
                    name="contract_value"
                    v-model="contractValue"
                    :invalid="!!errors.contract_value"
                />
                <InputError :message="errors.contract_value" />
            </div>
            <div class="grid gap-1.5">
                <Label for="project_manager_id">Project manager</Label>
                <SearchableSelect
                    id="project_manager_id"
                    name="project_manager_id"
                    v-model="projectManagerId"
                    :options="managerOptions"
                    placeholder="Not yet assigned"
                    :invalid="!!errors.project_manager_id"
                />
                <InputError :message="errors.project_manager_id" />
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-3">
            <div class="grid gap-1.5">
                <Label for="start_date">Start date</Label>
                <Input
                    id="start_date"
                    name="start_date"
                    type="date"
                    :default-value="values.start_date ?? ''"
                />
                <InputError :message="errors.start_date" />
            </div>
            <div class="grid gap-1.5">
                <Label for="expected_completion_date"
                    >Expected completion</Label
                >
                <Input
                    id="expected_completion_date"
                    name="expected_completion_date"
                    type="date"
                    :default-value="values.expected_completion_date ?? ''"
                    :aria-invalid="
                        !!errors.expected_completion_date || undefined
                    "
                />
                <InputError :message="errors.expected_completion_date" />
            </div>
            <div class="grid gap-1.5">
                <Label for="status">Status</Label>
                <SearchableSelect
                    id="status"
                    name="status"
                    v-model="status"
                    :options="statuses"
                />
                <InputError :message="errors.status" />
            </div>
        </div>

        <div class="flex items-center gap-2.5 border-t border-rule-2 pt-5">
            <Button type="submit" :disabled="processing">{{
                submitLabel
            }}</Button>
            <Button variant="outline" as-child>
                <Link :href="cancelHref">Cancel</Link>
            </Button>
        </div>
    </Form>
</template>
