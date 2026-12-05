<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { Paginated } from '@/types';

/**
 * "Showing 1–25 of 140" with previous and next. Filters are kept, because the
 * backend paginates with withQueryString().
 */
defineProps<{ page: Paginated<unknown> }>();
</script>

<template>
    <div
        v-if="page.last_page > 1"
        class="flex items-center justify-between gap-3 border-t border-rule-2 px-4 py-3 text-small text-ink-2"
    >
        <span>Showing {{ page.from }}–{{ page.to }} of {{ page.total }}</span>
        <div class="flex gap-4">
            <Link
                v-if="page.prev_page_url"
                :href="page.prev_page_url"
                preserve-scroll
                class="text-status-blue hover:underline"
                >Previous</Link
            >
            <Link
                v-if="page.next_page_url"
                :href="page.next_page_url"
                preserve-scroll
                class="text-status-blue hover:underline"
                >Next</Link
            >
        </div>
    </div>
</template>
