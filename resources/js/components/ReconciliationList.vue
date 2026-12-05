<script setup lang="ts">
import Money from '@/components/Money.vue';
import type { MoneyValue } from '@/types';

export type ReconciliationLine = {
    label: string;
    value: MoneyValue;
};

/**
 * A money breakdown read top to bottom like a reconciliation, ending in a
 * bold result line over a double rule. Every line comes from the backend.
 */
const { lines, result } = defineProps<{
    lines: ReconciliationLine[];
    result: ReconciliationLine;
}>();
</script>

<template>
    <dl class="text-body">
        <div
            v-for="(line, index) in lines"
            :key="line.label"
            class="flex justify-between gap-4 border-b py-2"
            :class="index === lines.length - 1 ? 'border-ink' : 'border-rule-2'"
        >
            <dt>{{ line.label }}</dt>
            <dd class="text-right"><Money :value="line.value" /></dd>
        </div>
        <div
            class="flex justify-between gap-4 border-b-[3px] [border-bottom-style:double] border-ink py-2.5 font-bold"
        >
            <dt>{{ result.label }}</dt>
            <dd class="text-right"><Money :value="result.value" strong /></dd>
        </div>
    </dl>
</template>
