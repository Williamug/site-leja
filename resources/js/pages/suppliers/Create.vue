<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import SupplierController from '@/actions/App/Http/Controllers/Suppliers/SupplierController';
import PageContent from '@/components/PageContent.vue';
import PageHeader from '@/components/PageHeader.vue';
import Panel from '@/components/Panel.vue';
import SupplierForm from '@/components/suppliers/SupplierForm.vue';

defineProps<{
    categories: string[];
    canEnterPaymentDetails: boolean;
}>();
</script>

<template>
    <Head title="Add supplier" />

    <PageHeader
        width="form"
        title="Add supplier"
        :breadcrumbs="[
            { title: 'Suppliers', href: SupplierController.index.url() },
            { title: 'Add supplier', href: SupplierController.create.url() },
        ]"
    >
        The reference is given when the supplier is saved.
    </PageHeader>

    <PageContent width="form">
        <Panel padded>
            <SupplierForm
                :values="{
                    name: '',
                    category: null,
                    contact_person: null,
                    phone: null,
                    email: null,
                    address: null,
                    tin: null,
                    payment_terms: null,
                    is_active: true,
                    payment_details: canEnterPaymentDetails
                        ? {
                              bank_name: '',
                              account_name: '',
                              account_number: '',
                              mobile_money_number: '',
                          }
                        : null,
                }"
                :categories="categories"
                :can-enter-payment-details="canEnterPaymentDetails"
                :action="SupplierController.store.form()"
                :cancel-href="SupplierController.index.url()"
                submit-label="Add supplier"
            />
        </Panel>
    </PageContent>
</template>
