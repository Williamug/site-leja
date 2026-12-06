<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import CompanySettingsController from '@/actions/App/Http/Controllers/Settings/CompanySettingsController';
import PaymentMethodController from '@/actions/App/Http/Controllers/Settings/PaymentMethodController';
import InputError from '@/components/InputError.vue';
import type { LedgerColumn } from '@/components/LedgerTable.vue';
import LedgerTable from '@/components/LedgerTable.vue';
import ModuleShell from '@/components/ModuleShell.vue';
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
import { companySettingsSections } from '@/lib/companySettings';

type Option<T> = { value: T; label: string };

type PaymentMethod = {
    id: number;
    name: string;
    reference_label: string;
    is_active: boolean;
};

type ReferenceRow = {
    record: string;
    format: string;
    next: string;
    module: string | null;
};

const props = defineProps<{
    company: {
        name: string;
        legal_name: string | null;
        tin: string | null;
        phone: string | null;
        email: string | null;
        address: string | null;
        has_logo: boolean;
        logo_url: string | null;
        currency: string;
        show_decimals: boolean;
        negative_in_brackets: boolean;
        fiscal_year_start_month: number;
        date_format: string;
        timezone: string;
    };
    fiscalYear: string;
    options: {
        dateFormats: Option<string>[];
        fiscalYearStarts: Option<number>[];
        timezones: Option<string>[];
    };
    examples: {
        whole: { without: string; with: string };
        negative: { brackets: string; minus: string };
    };
    paymentMethods: PaymentMethod[];
    references: ReferenceRow[];
}>();

const timezone = ref<string | number | null>(props.company.timezone);
const showDecimals = ref(props.company.show_decimals);
const negativeInBrackets = ref(props.company.negative_in_brackets);

function discard(): void {
    timezone.value = props.company.timezone;
    showDecimals.value = props.company.show_decimals;
    negativeInBrackets.value = props.company.negative_in_brackets;
}

// Payment method dialog: add, or change one.
const methodOpen = ref(false);
const editingMethod = ref<PaymentMethod | null>(null);

function addMethod(): void {
    editingMethod.value = null;
    methodOpen.value = true;
}

function editMethod(method: PaymentMethod): void {
    editingMethod.value = method;
    methodOpen.value = true;
}

const methodColumns: LedgerColumn[] = [
    { key: 'name', label: 'Method' },
    { key: 'reference_label', label: 'Reference asked for' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Actions', class: 'w-px' },
];

const referenceColumns: LedgerColumn[] = [
    { key: 'record', label: 'Record' },
    { key: 'format', label: 'Format' },
    { key: 'next', label: 'Next number' },
];
</script>

<template>
    <Head title="Company & financial set-up" />

    <ModuleShell
        label="Company settings"
        title="Company settings"
        :sections="companySettingsSections('company')"
    >
        <template #intro>
            These settings apply to this company only. No other company on
            SiteLedger can see its data.
        </template>
        <template #actions>
            <Button
                type="reset"
                form="company-settings"
                variant="outline"
                @click="discard"
                >Discard</Button
            >
            <Button type="submit" form="company-settings">Save changes</Button>
        </template>

        <Form
            id="company-settings"
            v-bind="CompanySettingsController.update.form()"
            :options="{ preserveScroll: true }"
            class="flex flex-col gap-6"
            v-slot="{ errors }"
        >
            <Panel title="Company profile" padded>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="name">Trading name</Label>
                        <Input
                            id="name"
                            name="name"
                            :default-value="company.name"
                            required
                        />
                        <p class="text-small text-ink-2">
                            Shown in the header and on every page.
                        </p>
                        <InputError :message="errors.name" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="legal_name">Registered name</Label>
                        <Input
                            id="legal_name"
                            name="legal_name"
                            :default-value="company.legal_name ?? ''"
                            placeholder="e.g. Nile Crest Builders Limited"
                        />
                        <InputError :message="errors.legal_name" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="tin">TIN</Label>
                        <Input
                            id="tin"
                            name="tin"
                            inputmode="numeric"
                            :default-value="company.tin ?? ''"
                            placeholder="10 digits"
                        />
                        <InputError :message="errors.tin" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="phone">Phone</Label>
                        <Input
                            id="phone"
                            name="phone"
                            :default-value="company.phone ?? ''"
                            placeholder="e.g. 0414 000 000"
                        />
                        <InputError :message="errors.phone" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="email">Email</Label>
                        <Input
                            id="email"
                            name="email"
                            type="email"
                            :default-value="company.email ?? ''"
                        />
                        <InputError :message="errors.email" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="address">Physical address</Label>
                        <Input
                            id="address"
                            name="address"
                            :default-value="company.address ?? ''"
                            placeholder="e.g. Plot 12, Kira Road, Kampala"
                        />
                        <InputError :message="errors.address" />
                    </div>
                </div>
            </Panel>

            <Panel title="Money, dates & fiscal year" padded>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="currency">Currency</Label>
                        <Input
                            id="currency"
                            :model-value="`${company.currency} · Uganda shilling`"
                            readonly
                        />
                        <p class="text-small text-ink-2">
                            SiteLedger keeps its books in Uganda shillings.
                        </p>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="timezone">Time zone</Label>
                        <SearchableSelect
                            id="timezone"
                            v-model="timezone"
                            name="timezone"
                            :options="options.timezones"
                            search-placeholder="Search time zones…"
                            :invalid="!!errors.timezone"
                        />
                        <p class="text-small text-ink-2">
                            Reminders follow it once the Notifications module
                            arrives.
                        </p>
                        <InputError :message="errors.timezone" />
                    </div>

                    <fieldset class="grid gap-2">
                        <legend class="mb-1 text-sm font-medium">
                            Show amounts
                        </legend>
                        <input
                            type="hidden"
                            name="show_decimals"
                            :value="showDecimals ? '1' : '0'"
                        />
                        <label class="flex items-start gap-2">
                            <input
                                v-model="showDecimals"
                                type="checkbox"
                                class="mt-0.5 size-4 accent-ink"
                            />
                            <span>
                                With two decimal places:
                                <span class="font-mono">{{
                                    examples.whole.with
                                }}</span>
                                rather than
                                <span class="font-mono">{{
                                    examples.whole.without
                                }}</span>
                                <span class="block text-small text-ink-2"
                                    >Amounts are always stored to two places,
                                    and cents always show when there are
                                    any.</span
                                >
                            </span>
                        </label>
                        <input
                            type="hidden"
                            name="negative_in_brackets"
                            :value="negativeInBrackets ? '1' : '0'"
                        />
                        <label class="flex items-start gap-2">
                            <input
                                v-model="negativeInBrackets"
                                type="checkbox"
                                class="mt-0.5 size-4 accent-ink"
                            />
                            <span>
                                Negative amounts in brackets:
                                <span class="font-mono">{{
                                    examples.negative.brackets
                                }}</span>
                                rather than
                                <span class="font-mono">{{
                                    examples.negative.minus
                                }}</span>
                            </span>
                        </label>
                    </fieldset>

                    <div class="grid content-start gap-4">
                        <fieldset class="grid gap-1.5">
                            <legend class="mb-1 text-sm font-medium">
                                Fiscal year starts
                            </legend>
                            <div class="flex flex-wrap gap-4">
                                <label
                                    v-for="start in options.fiscalYearStarts"
                                    :key="start.value"
                                    class="flex items-center gap-2"
                                >
                                    <input
                                        type="radio"
                                        name="fiscal_year_start_month"
                                        class="size-4 accent-ink"
                                        :value="start.value"
                                        :checked="
                                            company.fiscal_year_start_month ===
                                            start.value
                                        "
                                    />
                                    {{ start.label }}
                                </label>
                            </div>
                            <InputError
                                :message="errors.fiscal_year_start_month"
                            />
                        </fieldset>
                        <fieldset class="grid gap-1.5">
                            <legend class="mb-1 text-sm font-medium">
                                Date format
                            </legend>
                            <div class="flex flex-wrap gap-4">
                                <label
                                    v-for="format in options.dateFormats"
                                    :key="format.value"
                                    class="flex items-center gap-2"
                                >
                                    <input
                                        type="radio"
                                        name="date_format"
                                        class="size-4 accent-ink"
                                        :value="format.value"
                                        :checked="
                                            company.date_format === format.value
                                        "
                                    />
                                    <span class="font-mono">{{
                                        format.label
                                    }}</span>
                                </label>
                            </div>
                            <InputError :message="errors.date_format" />
                        </fieldset>
                    </div>
                </div>
                <p
                    class="mt-5 border-t border-rule-2 pt-3 text-small text-ink-2"
                >
                    Current fiscal year:
                    <span class="font-semibold text-ink">{{ fiscalYear }}</span
                    >. Changing the start month changes how the supplier pages
                    and reports count the year.
                </p>
            </Panel>
        </Form>

        <Panel title="Logo" padded>
            <div class="flex flex-wrap items-center gap-4">
                <div
                    class="flex h-16 w-40 items-center justify-center border border-rule bg-surface"
                >
                    <img
                        v-if="company.logo_url"
                        :src="company.logo_url"
                        alt="Company logo"
                        class="max-h-14 max-w-36 object-contain"
                    />
                    <span v-else class="text-small text-ink-2">No logo</span>
                </div>
                <Form
                    v-bind="CompanySettingsController.storeLogo.form()"
                    :options="{ preserveScroll: true }"
                    class="flex flex-col gap-1"
                    v-slot="{ errors, processing }"
                >
                    <label
                        class="inline-flex w-fit cursor-pointer items-center border border-rule bg-surface px-3 py-1.5 font-semibold hover:bg-surface-hover"
                        :class="{
                            'pointer-events-none opacity-60': processing,
                        }"
                    >
                        {{ company.has_logo ? 'Replace logo' : 'Upload logo' }}
                        <input
                            type="file"
                            name="logo"
                            accept="image/png,image/jpeg"
                            class="sr-only"
                            @change="
                                (
                                    $event.target as HTMLInputElement
                                ).form?.requestSubmit()
                            "
                        />
                    </label>
                    <span class="text-small text-ink-2"
                        >Used on PDF reports and statements. PNG or JPEG, up to
                        1 MB.</span
                    >
                    <InputError :message="errors.logo" />
                </Form>
                <Form
                    v-if="company.has_logo"
                    v-bind="CompanySettingsController.destroyLogo.form()"
                    :options="{ preserveScroll: true }"
                    v-slot="{ processing }"
                >
                    <Button
                        type="submit"
                        variant="link"
                        size="sm"
                        class="text-status-red"
                        :disabled="processing"
                        >Remove</Button
                    >
                </Form>
            </div>
        </Panel>

        <Panel title="Payment methods">
            <template #aside>
                <Button variant="outline" size="sm" @click="addMethod"
                    >Add method</Button
                >
            </template>
            <LedgerTable
                :columns="methodColumns"
                :rows="paymentMethods"
                :row-key="(row) => row.id"
                min-width="36rem"
            >
                <template #cell-name="{ row }">
                    <span class="font-semibold">{{ row.name }}</span>
                </template>
                <template #cell-status="{ row }">
                    <StatusLabel v-if="row.is_active" tone="green"
                        >In use</StatusLabel
                    >
                    <StatusLabel v-else tone="gray" hollow
                        >Switched off</StatusLabel
                    >
                </template>
                <template #cell-actions="{ row }">
                    <div class="flex gap-1 whitespace-nowrap">
                        <Button
                            variant="link"
                            size="sm"
                            @click="editMethod(row)"
                            >Edit</Button
                        >
                        <Form
                            v-bind="PaymentMethodController.update.form(row.id)"
                            :options="{ preserveScroll: true }"
                            v-slot="{ processing }"
                        >
                            <input
                                type="hidden"
                                name="name"
                                :value="row.name"
                            />
                            <input
                                type="hidden"
                                name="reference_label"
                                :value="row.reference_label"
                            />
                            <input
                                type="hidden"
                                name="is_active"
                                :value="row.is_active ? '0' : '1'"
                            />
                            <Button
                                type="submit"
                                variant="link"
                                size="sm"
                                :class="row.is_active ? 'text-status-red' : ''"
                                :disabled="processing"
                                >{{
                                    row.is_active
                                        ? 'Switch off'
                                        : 'Switch back on'
                                }}</Button
                            >
                        </Form>
                    </div>
                </template>
            </LedgerTable>
            <p class="border-t border-rule-2 px-4 py-2.5 text-small text-ink-2">
                Recording a payment asks for the method's reference, so every
                payment can be traced. Payments arrive with the Payments module.
            </p>
        </Panel>

        <Panel title="Reference numbers">
            <template #aside>Made by the system, never re-used</template>
            <LedgerTable
                :columns="referenceColumns"
                :rows="references"
                :row-key="(row) => row.record"
                min-width="36rem"
            >
                <template #cell-record="{ row }">
                    {{ row.record }}
                    <span v-if="row.module" class="block text-small text-ink-2"
                        >Starts with the {{ row.module }} module</span
                    >
                </template>
                <template #cell-format="{ row }">
                    <span class="font-mono">{{ row.format }}</span>
                </template>
                <template #cell-next="{ row }">
                    <span
                        :class="
                            row.next.includes('-') ? 'font-mono' : 'text-ink-2'
                        "
                        >{{ row.next }}</span
                    >
                </template>
            </LedgerTable>
        </Panel>
    </ModuleShell>

    <Dialog v-model:open="methodOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{
                    editingMethod ? editingMethod.name : 'Add a payment method'
                }}</DialogTitle>
                <DialogDescription>
                    A payment by this method asks for its reference, such as a
                    transaction ID or cheque number.
                </DialogDescription>
            </DialogHeader>
            <Form
                v-bind="
                    editingMethod
                        ? PaymentMethodController.update.form(editingMethod.id)
                        : PaymentMethodController.store.form()
                "
                :options="{ preserveScroll: true }"
                class="flex flex-col gap-4"
                v-slot="{ errors, processing }"
                @success="methodOpen = false"
            >
                <div class="grid gap-1.5">
                    <Label for="method_name">Method</Label>
                    <Input
                        id="method_name"
                        name="name"
                        :default-value="editingMethod?.name ?? ''"
                        placeholder="e.g. Stanbic cheque"
                        required
                    />
                    <InputError :message="errors.name" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="method_reference">Reference asked for</Label>
                    <Input
                        id="method_reference"
                        name="reference_label"
                        :default-value="editingMethod?.reference_label ?? ''"
                        placeholder="e.g. Cheque number"
                        required
                    />
                    <InputError :message="errors.reference_label" />
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="methodOpen = false"
                        >Cancel</Button
                    >
                    <Button type="submit" :disabled="processing">{{
                        editingMethod ? 'Save' : 'Add method'
                    }}</Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
