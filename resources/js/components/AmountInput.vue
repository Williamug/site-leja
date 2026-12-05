<script setup lang="ts">
import { computed } from 'vue';

/**
 * An amount field: currency prefix, right-aligned, digits grouped as typed.
 * The model holds the plain decimal string ("3450000") that the backend
 * validates; grouping is display only.
 */
const {
    id,
    name,
    currency = 'UGX',
    invalid = false,
} = defineProps<{
    id?: string;
    name?: string;
    currency?: string;
    invalid?: boolean;
}>();

const model = defineModel<string>({ default: '' });

const display = computed(() => {
    const [whole, cents] = model.value.split('.');
    const grouped = (whole ?? '').replace(/\B(?=(\d{3})+(?!\d))/g, ',');

    return cents === undefined ? grouped : `${grouped}.${cents}`;
});

function onInput(event: Event): void {
    const typed = (event.target as HTMLInputElement).value;
    const [whole = '', ...rest] = typed.replace(/[^\d.]/g, '').split('.');
    const cents = rest.join('').slice(0, 2);

    model.value = rest.length ? `${whole}.${cents}` : whole;
}
</script>

<template>
    <div
        class="flex h-10 rounded border bg-surface focus-within:outline-2 focus-within:outline-offset-1 focus-within:outline-status-blue"
        :class="invalid ? 'border-status-red' : 'border-field'"
    >
        <span
            class="flex items-center border-r border-rule px-2.5 text-small text-ink-2"
            >{{ currency }}</span
        >
        <input
            :id="id"
            type="text"
            inputmode="decimal"
            autocomplete="off"
            class="min-w-0 flex-1 bg-transparent px-2.5 text-right font-semibold tabular-nums outline-none"
            :value="display"
            :aria-invalid="invalid || undefined"
            @input="onInput"
        />
        <input v-if="name" type="hidden" :name="name" :value="model" />
    </div>
</template>
