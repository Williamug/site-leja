<script setup lang="ts">
import { Monitor, Moon, Sun } from '@lucide/vue';
import { useAppearance } from '@/composables/useAppearance';

const { appearance, updateAppearance } = useAppearance();

const options = [
    { value: 'light', Icon: Sun, label: 'Light' },
    { value: 'dark', Icon: Moon, label: 'Dark' },
    { value: 'system', Icon: Monitor, label: 'System' },
] as const;
</script>

<template>
    <div
        role="radiogroup"
        aria-label="Theme"
        class="inline-flex border border-field bg-surface"
    >
        <button
            v-for="{ value, Icon, label } in options"
            :key="value"
            type="button"
            role="radio"
            :aria-checked="appearance === value"
            class="flex min-h-9 items-center gap-1.5 border-r border-rule px-3.5 text-[13.5px] last:border-r-0"
            :class="
                appearance === value
                    ? 'bg-ink font-semibold text-on-ink'
                    : 'text-ink-2 hover:bg-surface-hover hover:text-ink'
            "
            @click="updateAppearance(value)"
        >
            <component :is="Icon" class="size-4" :stroke-width="1.75" />
            {{ label }}
        </button>
    </div>
</template>
