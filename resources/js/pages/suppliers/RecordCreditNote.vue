<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import SupplierController from '@/actions/App/Http/Controllers/Suppliers/SupplierController';
import SupplierInvoiceController from '@/actions/App/Http/Controllers/Suppliers/SupplierInvoiceController';
import AmountInput from '@/components/AmountInput.vue';
import InputError from '@/components/InputError.vue';
import PageContent from '@/components/PageContent.vue';
import PageHeader from '@/components/PageHeader.vue';
import Panel from '@/components/Panel.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Option } from '@/types';

const props = defineProps<{
    supplier: { id: number; reference: string; name: string };
    invoices: (Option & { owed: string })[];
    selected: number | null;
    today: string;
}>();

const invoice = ref<string | number | null>(props.selected);
const amount = ref('');

const owed = computed(
    () => props.invoices.find((option) => option.value === invoice.value)?.owed,
);
</script>

<template>
    <Head :title="`Record credit note · ${supplier.name}`" />

    <PageHeader
        width="form"
        title="Record credit note"
        :breadcrumbs="[
            { title: 'Suppliers', href: SupplierController.index.url() },
            {
                title: supplier.reference,
                href: SupplierController.show.url(supplier.id),
            },
            {
                title: 'Record credit note',
                href: SupplierInvoiceController.createCreditNote.url(
                    supplier.id,
                ),
            },
        ]"
    >
        A credit from {{ supplier.name }} against one of its open invoices:
        damaged goods, a price correction, or an invoice recorded in error.
    </PageHeader>

    <PageContent width="form">
        <Panel padded>
            <Form
                v-bind="
                    SupplierInvoiceController.storeCreditNote.form(supplier.id)
                "
                class="flex flex-col gap-5"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-1.5">
                    <Label for="supplier_invoice_id">Against invoice</Label>
                    <SearchableSelect
                        id="supplier_invoice_id"
                        v-model="invoice"
                        name="supplier_invoice_id"
                        :options="invoices"
                        placeholder="Choose an open invoice"
                        search-placeholder="Search invoices…"
                        :invalid="!!errors.supplier_invoice_id"
                    />
                    <InputError :message="errors.supplier_invoice_id" />
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="credit_note_number"
                            >Supplier's credit note number</Label
                        >
                        <Input
                            id="credit_note_number"
                            name="credit_note_number"
                            placeholder="e.g. CN-LS-118"
                            required
                            :aria-invalid="
                                !!errors.credit_note_number || undefined
                            "
                        />
                        <InputError :message="errors.credit_note_number" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="amount">Amount</Label>
                        <AmountInput
                            id="amount"
                            v-model="amount"
                            name="amount"
                            :invalid="!!errors.amount"
                        />
                        <p v-if="owed" class="text-small text-ink-2">
                            At most what is still owed on the invoice.
                            <button
                                type="button"
                                class="text-status-blue hover:underline"
                                @click="amount = owed"
                            >
                                Credit it in full
                            </button>
                        </p>
                        <InputError :message="errors.amount" />
                    </div>
                </div>

                <div class="grid gap-5 sm:grid-cols-[1fr_12rem]">
                    <div class="grid gap-1.5">
                        <Label for="reason">Reason</Label>
                        <Input
                            id="reason"
                            name="reason"
                            placeholder="e.g. 12 damaged lengths"
                            required
                            :aria-invalid="!!errors.reason || undefined"
                        />
                        <InputError :message="errors.reason" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="credit_date">Credit note date</Label>
                        <Input
                            id="credit_date"
                            name="credit_date"
                            type="date"
                            :max="today"
                            :default-value="today"
                            required
                        />
                        <InputError :message="errors.credit_date" />
                    </div>
                </div>

                <div
                    class="flex items-center gap-3 border-t border-rule-2 pt-5"
                >
                    <Button type="submit" :disabled="processing"
                        >Record credit note</Button
                    >
                    <Button variant="ghost" as-child>
                        <Link :href="SupplierController.show.url(supplier.id)"
                            >Cancel</Link
                        >
                    </Button>
                </div>
            </Form>
        </Panel>
    </PageContent>
</template>
