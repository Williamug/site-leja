<script setup lang="ts">
/**
 * White, ruled, square. A statement panel (a figure summary) gets a 3px ink
 * rule on top. Content is unpadded so tables can run edge to edge; use the
 * `padded` prop for prose and forms.
 */
const {
    title,
    statement = false,
    padded = false,
} = defineProps<{
    title?: string;
    statement?: boolean;
    padded?: boolean;
}>();
</script>

<template>
    <section
        class="border border-rule bg-surface"
        :class="{ 'border-t-[3px] border-t-ink': statement }"
    >
        <header
            v-if="title || $slots.aside"
            class="flex flex-wrap items-baseline justify-between gap-3 border-b border-rule px-4 py-3"
        >
            <h2 class="text-title">{{ title }}</h2>
            <div class="text-[12.5px] text-ink-2"><slot name="aside" /></div>
        </header>
        <div :class="{ 'p-4': padded }">
            <slot />
        </div>
    </section>
</template>
