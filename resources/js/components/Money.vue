<script setup lang="ts">
import type { MoneyValue } from '@/types';

/**
 * An amount formatted by the backend. Negatives are red and in brackets
 * (Foundations rule 1). Right-align it with its cell, not here.
 */
const { value, strong = false } = defineProps<{
    value: MoneyValue | null | undefined;
    strong?: boolean;
}>();
</script>

<template>
    <span
        class="whitespace-nowrap tabular-nums"
        :class="{
            'font-semibold text-status-red': value?.negative,
            'font-semibold': strong,
        }"
        >{{ value?.formatted ?? '—' }}</span
    >
</template>
