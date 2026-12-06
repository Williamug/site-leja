<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import SupplierController from '@/actions/App/Http/Controllers/Suppliers/SupplierController';
import PageContent from '@/components/PageContent.vue';
import PageHeader from '@/components/PageHeader.vue';
import Panel from '@/components/Panel.vue';
import SupplierForm from '@/components/suppliers/SupplierForm.vue';
import type { SupplierFormValues } from '@/types';

defineProps<{
    supplier: SupplierFormValues & { id: number; reference: string };
    categories: string[];
    canEnterPaymentDetails: boolean;
}>();
</script>

<template>
    <Head :title="`Edit ${supplier.reference}`" />

    <PageHeader
        width="form"
        :title="`Edit ${supplier.name}`"
        :breadcrumbs="[
            { title: 'Suppliers', href: SupplierController.index.url() },
            {
                title: supplier.reference,
                href: SupplierController.show.url(supplier.id),
            },
            { title: 'Edit', href: SupplierController.edit.url(supplier.id) },
        ]"
    />

    <PageContent width="form">
        <Panel padded>
            <SupplierForm
                :values="supplier"
                :categories="categories"
                :can-enter-payment-details="canEnterPaymentDetails"
                :action="SupplierController.update.form(supplier.id)"
                :cancel-href="SupplierController.show.url(supplier.id)"
                submit-label="Save changes"
                editing
            />
        </Panel>
    </PageContent>
</template>
