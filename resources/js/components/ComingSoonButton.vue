<script setup lang="ts">
import { Button } from '@/components/ui/button';

/**
 * An action from the design whose module is not built yet: shown in its
 * place, disabled, with the reason on hover.
 */
const { module, variant = 'outline' } = defineProps<{
    module: string;
    variant?: 'default' | 'outline';
}>();
</script>

<template>
    <span :title="`Available with the ${module} module`" class="inline-flex">
        <Button :variant="variant" disabled><slot /></Button>
    </span>
</template>
