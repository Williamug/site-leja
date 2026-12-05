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
const {
    values,
    people,
    statuses,
    contractTypes,
    action,
    cancelHref,
    submitLabel,
} = defineProps<{
    values: ProjectFormValues;
    people: Person[];
    statuses: Option[];
    contractTypes: Option[];
    action: Pick<FormComponentProps, 'action' | 'method'>;
    cancelHref: string;
    submitLabel: string;
}>();

const contractValue = ref(values.contract_value);
const projectManagerId = ref<number | null>(values.project_manager_id);
const status = ref<string | number | null>(values.status);
const contractType = ref<string | number | null>(values.contract_type);
const advancePayment = ref(values.advance_payment_amount);
const includesVat = ref(values.contract_value_includes_vat);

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
                    search-placeholder="Search people…"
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

        <fieldset class="flex flex-col gap-5 border-t border-rule-2 pt-5">
            <legend class="caption mb-1 bg-surface pr-2">Contract</legend>

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="grid gap-1.5">
                    <Label for="contract_number">Contract number</Label>
                    <Input
                        id="contract_number"
                        name="contract_number"
                        :default-value="values.contract_number ?? ''"
                    />
                    <InputError :message="errors.contract_number" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="contract_type">Contract type</Label>
                    <SearchableSelect
                        id="contract_type"
                        name="contract_type"
                        v-model="contractType"
                        :options="contractTypes"
                        placeholder="Not stated"
                        search-placeholder="Search contract types…"
                    />
                    <InputError :message="errors.contract_type" />
                </div>
            </div>

            <div class="grid gap-1.5">
                <Label for="consultant_name"
                    >Consultant or supervising engineer</Label
                >
                <Input
                    id="consultant_name"
                    name="consultant_name"
                    :default-value="values.consultant_name ?? ''"
                />
                <InputError :message="errors.consultant_name" />
            </div>

            <label class="flex items-center gap-2">
                <input
                    type="hidden"
                    name="contract_value_includes_vat"
                    value="0"
                />
                <input
                    v-model="includesVat"
                    type="checkbox"
                    name="contract_value_includes_vat"
                    value="1"
                    class="size-4 accent-ink"
                />
                The contract value includes VAT
            </label>

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="grid gap-1.5">
                    <Label for="retention_percent">Retention (%)</Label>
                    <Input
                        id="retention_percent"
                        name="retention_percent"
                        inputmode="decimal"
                        placeholder="e.g. 10"
                        :default-value="values.retention_percent ?? ''"
                    />
                    <InputError :message="errors.retention_percent" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="defects_liability_months"
                        >Defects liability period (months)</Label
                    >
                    <Input
                        id="defects_liability_months"
                        name="defects_liability_months"
                        inputmode="numeric"
                        placeholder="e.g. 12"
                        :default-value="values.defects_liability_months ?? ''"
                    />
                    <InputError :message="errors.defects_liability_months" />
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="grid gap-1.5">
                    <Label for="advance_payment_amount"
                        >Advance payment from the client</Label
                    >
                    <AmountInput
                        id="advance_payment_amount"
                        name="advance_payment_amount"
                        v-model="advancePayment"
                        :invalid="!!errors.advance_payment_amount"
                    />
                    <InputError :message="errors.advance_payment_amount" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="advance_recovery_percent"
                        >Advance recovered per certificate (%)</Label
                    >
                    <Input
                        id="advance_recovery_percent"
                        name="advance_recovery_percent"
                        inputmode="decimal"
                        :default-value="values.advance_recovery_percent ?? ''"
                    />
                    <InputError :message="errors.advance_recovery_percent" />
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="grid gap-1.5">
                    <Label for="revised_completion_date"
                        >Revised completion (after extensions of time)</Label
                    >
                    <Input
                        id="revised_completion_date"
                        name="revised_completion_date"
                        type="date"
                        :default-value="values.revised_completion_date ?? ''"
                    />
                    <InputError :message="errors.revised_completion_date" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="actual_completion_date"
                        >Practical completion (handover)</Label
                    >
                    <Input
                        id="actual_completion_date"
                        name="actual_completion_date"
                        type="date"
                        :default-value="values.actual_completion_date ?? ''"
                    />
                    <InputError :message="errors.actual_completion_date" />
                </div>
            </div>
        </fieldset>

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
