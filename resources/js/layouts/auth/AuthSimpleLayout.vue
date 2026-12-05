<script setup lang="ts">
import AppWordmark from '@/components/AppWordmark.vue';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="flex min-h-svh flex-col bg-canvas">
        <div class="flex h-12 items-center bg-header px-4 text-white md:px-6">
            <AppWordmark />
        </div>
        <div class="flex flex-1 items-start justify-center p-4 pt-12 md:pt-20">
            <section
                class="w-full max-w-sm border border-t-[3px] border-rule border-t-ink bg-surface"
            >
                <header class="border-b border-rule-2 px-6 pt-5 pb-4">
                    <h1 class="text-title">{{ title }}</h1>
                    <p v-if="description" class="mt-1 text-small text-ink-2">
                        {{ description }}
                    </p>
                </header>
                <div class="px-6 py-5">
                    <slot />
                </div>
            </section>
        </div>
    </div>
</template>
