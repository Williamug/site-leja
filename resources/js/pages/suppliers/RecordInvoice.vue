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
    supplier: {
        id: number;
        reference: string;
        name: string;
        payment_terms: string | null;
    };
    projects: Option[];
    sites: (Option & { project_id: number })[];
    categories: Option[];
    today: string;
}>();

const project = ref<string | number | null>(null);
const site = ref<string | number | null>(null);
const category = ref<string | number | null>(null);
const amount = ref('');

const projectSites = computed(() =>
    props.sites.filter((option) => option.project_id === project.value),
);

function onProjectChange(): void {
    site.value = null;
}
</script>

<template>
    <Head :title="`Record invoice · ${supplier.name}`" />

    <PageHeader
        width="form"
        title="Record invoice"
        :breadcrumbs="[
            { title: 'Suppliers', href: SupplierController.index.url() },
            {
                title: supplier.reference,
                href: SupplierController.show.url(supplier.id),
            },
            {
                title: 'Record invoice',
                href: SupplierInvoiceController.create.url(supplier.id),
            },
        ]"
    >
        An invoice received from {{ supplier.name }}. Once recorded it can't be
        edited: correct a mistake with a credit note.
    </PageHeader>

    <PageContent width="form">
        <Panel padded>
            <Form
                v-bind="SupplierInvoiceController.store.form(supplier.id)"
                class="flex flex-col gap-5"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-5 sm:grid-cols-2">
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

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="project_id">Project</Label>
                        <SearchableSelect
                            id="project_id"
                            v-model="project"
                            name="project_id"
                            :options="projects"
                            placeholder="Choose a project"
                            search-placeholder="Search projects…"
                            :invalid="!!errors.project_id"
                            @update:model-value="onProjectChange"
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

                <div class="grid gap-1.5">
                    <Label for="cost_category_id">Cost category</Label>
                    <SearchableSelect
                        id="cost_category_id"
                        v-model="category"
                        name="cost_category_id"
                        :options="categories"
                        placeholder="Choose a category"
                        search-placeholder="Search categories…"
                        :invalid="!!errors.cost_category_id"
                    />
                    <InputError :message="errors.cost_category_id" />
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="invoice_date">Invoice date</Label>
                        <Input
                            id="invoice_date"
                            name="invoice_date"
                            type="date"
                            :max="today"
                            :default-value="today"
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
                        <p
                            v-if="supplier.payment_terms"
                            class="text-small text-ink-2"
                        >
                            Terms: {{ supplier.payment_terms }}
                        </p>
                        <InputError :message="errors.due_date" />
                    </div>
                </div>

                <div
                    class="flex items-center gap-3 border-t border-rule-2 pt-5"
                >
                    <Button type="submit" :disabled="processing"
                        >Record invoice</Button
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
