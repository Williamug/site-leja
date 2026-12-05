<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import EmptyState from '@/components/EmptyState.vue';
import PageContent from '@/components/PageContent.vue';
import PageHeader from '@/components/PageHeader.vue';
import Panel from '@/components/Panel.vue';
</script>

<template>
    <Head title="Company position" />

    <PageHeader title="Company position">
        All amounts in Uganda shillings (UGX)
    </PageHeader>

    <PageContent>
        <Panel title="Budget position by project" statement>
            <EmptyState>
                Each project's budget, actual and committed spend will appear
                here once projects have approved budgets.
            </EmptyState>
        </Panel>
    </PageContent>
</template>
