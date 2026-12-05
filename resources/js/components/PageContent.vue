<script setup lang="ts">
import type { PageWidth } from '@/lib/pageWidth';
import { pageWidthClass } from '@/lib/pageWidth';

const { width = 'page' } = defineProps<{ width?: PageWidth }>();
</script>

<template>
    <main
        class="mx-auto flex w-full flex-col gap-6 px-4 pt-6 pb-12 md:px-6"
        :class="pageWidthClass[width]"
    >
        <slot />
    </main>
</template>
