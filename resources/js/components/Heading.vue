<script setup lang="ts">
type Props = {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
};

withDefaults(defineProps<Props>(), {
    variant: 'default',
});
</script>

<template>
    <header :class="variant === 'small' ? '' : 'mb-6 space-y-0.5'">
        <h2 class="text-title">
            {{ title }}
        </h2>
        <p v-if="description" class="text-small text-ink-2">
            {{ description }}
        </p>
    </header>
</template>
