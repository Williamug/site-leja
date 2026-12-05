<script setup lang="ts">
import type { PageWidth } from '@/lib/pageWidth';
import { pageWidthClass } from '@/lib/pageWidth';

const { width = 'page' } = defineProps<{ width?: PageWidth }>();

/**
 * The white bar above the content: filters on the left, page actions on the
 * right. Stacks below 768px.
 */
</script>

<template>
    <div class="border-b border-rule bg-surface px-4 py-2.5 md:px-6">
        <div
            class="mx-auto flex w-full flex-col gap-2.5 md:flex-row md:flex-wrap md:items-center"
            :class="pageWidthClass[width]"
        >
            <slot />
            <div v-if="$slots.actions" class="flex flex-wrap gap-2 md:ml-auto">
                <slot name="actions" />
            </div>
        </div>
    </div>
</template>
