<script setup lang="ts">
import Money from '@/components/Money.vue';
import type { MoneyValue } from '@/types';

export type StatementFigure = {
    label: string;
    /** Null shows "—": a figure not tracked yet. */
    value: MoneyValue | null;
    note?: string;
};

/**
 * The row of headline figures at the top of a statement panel.
 */
const { figures } = defineProps<{
    figures: StatementFigure[];
}>();
</script>

<template>
    <div class="grid grid-cols-[repeat(auto-fit,minmax(220px,1fr))]">
        <div
            v-for="figure in figures"
            :key="figure.label"
            class="border-b border-rule-2 px-4 py-3.5 sm:border-r sm:last:border-r-0"
        >
            <div class="caption">{{ figure.label }}</div>
            <div class="mt-1.5 text-figure-lg">
                <Money :value="figure.value" />
            </div>
            <div v-if="figure.note" class="mt-0.5 text-small text-ink-2">
                {{ figure.note }}
            </div>
        </div>
    </div>
</template>
