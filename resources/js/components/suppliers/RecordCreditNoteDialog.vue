<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import SupplierInvoiceController from '@/actions/App/Http/Controllers/Suppliers/SupplierInvoiceController';
import AmountInput from '@/components/AmountInput.vue';
import InputError from '@/components/InputError.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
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
import { useInvoiceFormOptions } from '@/composables/useInvoiceFormOptions';

/**
 * Records a credit from the supplier against one of its open invoices,
 * never more than is still owed on it (checked again on the server).
 */
const { supplier } = defineProps<{
    supplier: { id: number; name: string };
}>();

const open = defineModel<boolean>('open', { default: false });
const { options, loading, load } = useInvoiceFormOptions();

const invoice = ref<string | number | null>(null);
const amount = ref('');

watch(open, (isOpen) => {
    if (isOpen) {
        invoice.value = null;
        amount.value = '';
        load();
    }
});

const owed = computed(
    () =>
        options.value?.openInvoices.find(
            (option) => option.value === invoice.value,
        )?.owed,
);
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Record credit note</DialogTitle>
                <DialogDescription>
                    A credit from {{ supplier.name }} against one of its open
                    invoices: damaged goods, a price correction, or an invoice
                    recorded in error.
                </DialogDescription>
            </DialogHeader>
            <p v-if="!options" class="py-6 text-center text-ink-2">
                {{ loading ? 'Loading…' : 'Could not load the form.' }}
            </p>
            <Form
                v-else
                v-bind="
                    SupplierInvoiceController.storeCreditNote.form(supplier.id)
                "
                class="flex flex-col gap-4"
                v-slot="{ errors, processing }"
                @success="open = false"
            >
                <div class="grid gap-1.5">
                    <Label for="supplier_invoice_id">Against invoice</Label>
                    <SearchableSelect
                        id="supplier_invoice_id"
                        v-model="invoice"
                        name="supplier_invoice_id"
                        :options="options.openInvoices"
                        placeholder="Choose an open invoice"
                        search-placeholder="Search invoices…"
                        :invalid="!!errors.supplier_invoice_id"
                    />
                    <InputError :message="errors.supplier_invoice_id" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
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
                        <Label for="credit_amount">Amount</Label>
                        <AmountInput
                            id="credit_amount"
                            v-model="amount"
                            name="amount"
                            :invalid="!!errors.amount"
                        />
                        <button
                            v-if="owed"
                            type="button"
                            class="justify-self-start text-small text-status-blue hover:underline"
                            @click="amount = owed"
                        >
                            Credit what is still owed
                        </button>
                        <InputError :message="errors.amount" />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-[1fr_11rem]">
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
                        <Label for="credit_date">Date</Label>
                        <Input
                            id="credit_date"
                            name="credit_date"
                            type="date"
                            :max="options.today"
                            :default-value="options.today"
                            required
                        />
                        <InputError :message="errors.credit_date" />
                    </div>
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                        >Cancel</Button
                    >
                    <Button type="submit" :disabled="processing"
                        >Record credit note</Button
                    >
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
