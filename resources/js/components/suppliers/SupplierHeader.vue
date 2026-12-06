<script setup lang="ts">
import { computed, ref } from 'vue';
import SupplierController from '@/actions/App/Http/Controllers/Suppliers/SupplierController';
import SupplierInvoiceController from '@/actions/App/Http/Controllers/Suppliers/SupplierInvoiceController';
import ComingSoonButton from '@/components/ComingSoonButton.vue';
import PageHeader from '@/components/PageHeader.vue';
import StatusLabel from '@/components/StatusLabel.vue';
import RecordCreditNoteDialog from '@/components/suppliers/RecordCreditNoteDialog.vue';
import { Button } from '@/components/ui/button';
import type { TabItem } from '@/types';

/**
 * The supplier profile header shared by its tabs (design: SupplierProfile).
 */
const { supplier, current, openInvoiceCount, canRecordCredit } = defineProps<{
    supplier: {
        id: number;
        reference: string;
        name: string;
        category: string | null;
        address: string | null;
        since: string | null;
        is_active: boolean;
    };
    current: 'statement' | 'invoices';
    openInvoiceCount: number;
    canRecordCredit: boolean;
}>();

const creditOpen = ref(false);

const subtitle = computed(() =>
    [
        supplier.category,
        supplier.address,
        supplier.since ? `supplier since ${supplier.since}` : null,
    ]
        .filter(Boolean)
        .join(' · '),
);

const tabs = computed<TabItem[]>(() => [
    {
        title: 'Statement',
        href: SupplierController.show.url(supplier.id),
        current: current === 'statement',
    },
    {
        title: 'Invoices',
        href: SupplierInvoiceController.index.url(supplier.id),
        current: current === 'invoices',
        badge: openInvoiceCount > 0 ? `${openInvoiceCount} open` : undefined,
    },
    {
        title: 'Payments',
        href: '#',
        disabled: true,
        hint: 'Available with the Payments module',
    },
    {
        title: 'Documents',
        href: '#',
        disabled: true,
        hint: 'Available with the Documents module',
    },
]);
</script>

<template>
    <PageHeader
        :title="supplier.name"
        :breadcrumbs="[
            { title: 'Suppliers', href: SupplierController.index.url() },
            {
                title: supplier.reference,
                href: SupplierController.show.url(supplier.id),
            },
        ]"
        :tabs="tabs"
    >
        <template v-if="!supplier.is_active" #status>
            <StatusLabel tone="gray">Switched off</StatusLabel>
        </template>
        <template #actions>
            <Button
                v-if="canRecordCredit"
                variant="outline"
                @click="creditOpen = true"
                >Record credit note</Button
            >
            <RecordCreditNoteDialog
                v-if="canRecordCredit"
                v-model:open="creditOpen"
                :supplier="supplier"
            />
            <ComingSoonButton module="Reports"
                >Print statement</ComingSoonButton
            >
            <ComingSoonButton module="Payments" variant="default"
                >Record payment</ComingSoonButton
            >
        </template>
        <template v-if="subtitle">{{ subtitle }}</template>
    </PageHeader>
</template>
