<script setup lang="ts">
/**
 * One sentence saying what will appear here, plus the action that creates
 * it (Foundations · Layout).
 */
</script>

<template>
    <div class="flex flex-col items-start gap-3 px-4 py-8 text-body text-ink-2">
        <p><slot /></p>
        <div v-if="$slots.action"><slot name="action" /></div>
    </div>
</template>
