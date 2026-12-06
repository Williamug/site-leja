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
 * Records an invoice received from the supplier (D17). Once recorded it
 * can't be edited: a mistake is corrected with a credit note.
 */
const { supplier } = defineProps<{
    supplier: { id: number; name: string };
}>();

const open = defineModel<boolean>('open', { default: false });
const { options, loading, load } = useInvoiceFormOptions();

const project = ref<string | number | null>(null);
const site = ref<string | number | null>(null);
const category = ref<string | number | null>(null);
const amount = ref('');

watch(open, (isOpen) => {
    if (isOpen) {
        project.value = null;
        site.value = null;
        category.value = null;
        amount.value = '';
        load();
    }
});

const projectSites = computed(
    () =>
        options.value?.sites.filter(
            (option) => option.project_id === project.value,
        ) ?? [],
);
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-2xl">
            <DialogHeader>
                <DialogTitle>Record invoice</DialogTitle>
                <DialogDescription>
                    An invoice received from {{ supplier.name }}. Once recorded
                    it can't be edited: correct a mistake with a credit note.
                </DialogDescription>
            </DialogHeader>
            <p v-if="!options" class="py-6 text-center text-ink-2">
                {{ loading ? 'Loading…' : 'Could not load the form.' }}
            </p>
            <Form
                v-else
                v-bind="SupplierInvoiceController.store.form(supplier.id)"
                class="flex flex-col gap-4"
                v-slot="{ errors, processing }"
                @success="open = false"
            >
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="invoice_number"
                            >Supplier's invoice number</Label
                        >
                        <Input
                            id="invoice_number"
                            name="invoice_number"
                            placeholder="e.g. INV-LS-2440"
                            required
                            :aria-invalid="!!errors.invoice_number || undefined"
                        />
                        <InputError :message="errors.invoice_number" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="amount">Amount</Label>
                        <AmountInput
                            id="amount"
                            v-model="amount"
                            name="amount"
                            :invalid="!!errors.amount"
                        />
                        <InputError :message="errors.amount" />
                    </div>
                </div>

                <div class="grid gap-1.5">
                    <Label for="description">What was supplied</Label>
                    <Input
                        id="description"
                        name="description"
                        placeholder="e.g. Y16 bars, 150 lengths"
                        required
                        :aria-invalid="!!errors.description || undefined"
                    />
                    <InputError :message="errors.description" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="project_id">Project</Label>
                        <SearchableSelect
                            id="project_id"
                            v-model="project"
                            name="project_id"
                            :options="options.projects"
                            placeholder="Choose a project"
                            search-placeholder="Search projects…"
                            :invalid="!!errors.project_id"
                            @update:model-value="site = null"
                        />
                        <InputError :message="errors.project_id" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="site_id">Site (optional)</Label>
                        <SearchableSelect
                            id="site_id"
                            v-model="site"
                            name="site_id"
                            :options="projectSites"
                            placeholder="Project level"
                            search-placeholder="Search sites…"
                            :disabled="projectSites.length === 0"
                            :invalid="!!errors.site_id"
                        />
                        <InputError :message="errors.site_id" />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="grid gap-1.5">
                        <Label for="cost_category_id">Cost category</Label>
                        <SearchableSelect
                            id="cost_category_id"
                            v-model="category"
                            name="cost_category_id"
                            :options="options.categories"
                            placeholder="Choose a category"
                            search-placeholder="Search categories…"
                            :invalid="!!errors.cost_category_id"
                        />
                        <InputError :message="errors.cost_category_id" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="invoice_date">Invoice date</Label>
                        <Input
                            id="invoice_date"
                            name="invoice_date"
                            type="date"
                            :max="options.today"
                            :default-value="options.today"
                            required
                        />
                        <InputError :message="errors.invoice_date" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="due_date">Due date</Label>
                        <Input
                            id="due_date"
                            name="due_date"
                            type="date"
                            required
                        />
                        <InputError :message="errors.due_date" />
                    </div>
                </div>
                <p v-if="options.paymentTerms" class="text-small text-ink-2">
                    Payment terms: {{ options.paymentTerms }}
                </p>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                        >Cancel</Button
                    >
                    <Button type="submit" :disabled="processing"
                        >Record invoice</Button
                    >
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
