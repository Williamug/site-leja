<script setup lang="ts">
import type { StatusTone } from '@/types';

/**
 * Square marker + label. Filled means the state is reached; hollow means not
 * yet. The label carries the meaning, so colour is never the only signal.
 */
const {
    tone = 'gray',
    hollow = false,
    struck = false,
} = defineProps<{
    tone?: StatusTone;
    hollow?: boolean;
    struck?: boolean;
}>();

const toneClasses: Record<StatusTone, string> = {
    blue: 'text-status-blue',
    green: 'text-status-green',
    amber: 'text-status-amber',
    red: 'text-status-red',
    gray: 'text-status-gray',
    ink: 'text-ink',
};
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 text-small font-medium whitespace-nowrap"
        :class="toneClasses[tone]"
    >
        <span
            aria-hidden="true"
            class="size-2 shrink-0"
            :class="
                hollow
                    ? 'shadow-[inset_0_0_0_1.5px_currentColor]'
                    : 'bg-current'
            "
        />
        <component :is="struck ? 's' : 'span'"><slot /></component>
    </span>
</template>
