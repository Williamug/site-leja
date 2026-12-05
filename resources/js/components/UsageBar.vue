<script setup lang="ts">
/**
 * Budget used: actual (ink) plus committed (ink-3) against the revised
 * budget, with the company's alert threshold marked. Percentages come from
 * the backend; this only draws them. Over budget fills red.
 */
const {
    actualPercent,
    committedPercent,
    alertPercent,
    over = false,
} = defineProps<{
    actualPercent: number;
    committedPercent: number;
    alertPercent?: number;
    over?: boolean;
}>();

const clamp = (value: number): number => Math.min(Math.max(value, 0), 100);
</script>

<template>
    <div class="relative mt-1.5 flex h-2.5 bg-rule-2" aria-hidden="true">
        <div v-if="over" class="absolute inset-0 bg-status-red" />
        <template v-else>
            <div
                class="bg-ink"
                :style="{ width: `${clamp(actualPercent)}%` }"
            />
            <div
                class="bg-ink-3"
                :style="{ width: `${clamp(committedPercent)}%` }"
            />
        </template>
        <div
            v-if="alertPercent !== undefined"
            class="absolute -top-0.5 -bottom-0.5 w-px bg-status-amber"
            :style="{ left: `${clamp(alertPercent)}%` }"
        />
    </div>
</template>
