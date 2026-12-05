<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import Heading from '@/components/Heading.vue';
</script>

<template>
    <Head title="Appearance" />

    <div>
        <Heading
            title="Appearance"
            description="Choose how SiteLedger looks on this device. System follows your device's light or dark setting."
        />
        <AppearanceTabs />
    </div>
</template>
