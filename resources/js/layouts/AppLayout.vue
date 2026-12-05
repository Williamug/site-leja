<script setup lang="ts">
import AppHeader from '@/components/AppHeader.vue';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/types';

/**
 * The signed-in shell: the ink header, then the page. Pages render their own
 * PageHeader, FilterBar and PageContent, because each owns its title and
 * actions.
 */
defineProps<{
    /** Accepted for pages that declare breadcrumbs as layout props. */
    breadcrumbs?: BreadcrumbItem[];
}>();
</script>

<template>
    <div class="flex min-h-svh flex-col bg-canvas">
        <AppHeader />
        <slot />
        <Toaster />
    </div>
</template>
