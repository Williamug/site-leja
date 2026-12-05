<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { PageWidth } from '@/lib/pageWidth';
import { pageWidthClass } from '@/lib/pageWidth';
import type { BreadcrumbItem, TabItem } from '@/types';

/**
 * The white band under the ink header: breadcrumb, the page's one H1, its
 * status, its actions, and section tabs.
 */
const {
    title,
    breadcrumbs = [],
    tabs = [],
    width = 'page',
} = defineProps<{
    title: string;
    breadcrumbs?: BreadcrumbItem[];
    tabs?: TabItem[];
    width?: PageWidth;
}>();
</script>

<template>
    <div
        class="border-b border-rule bg-surface px-4 pt-4 md:px-6"
        :class="{ 'pb-4': tabs.length === 0 }"
    >
        <div class="mx-auto w-full" :class="pageWidthClass[width]">
            <nav
                v-if="breadcrumbs.length"
                aria-label="Breadcrumb"
                class="text-small text-ink-2"
            >
                <template v-for="(crumb, index) in breadcrumbs" :key="index">
                    <span v-if="index > 0" aria-hidden="true"> / </span>
                    <Link
                        v-if="index < breadcrumbs.length - 1"
                        :href="crumb.href"
                        class="text-ink-2 hover:text-ink"
                        >{{ crumb.title }}</Link
                    >
                    <span v-else aria-current="page">{{ crumb.title }}</span>
                </template>
            </nav>
            <div
                class="flex flex-wrap items-end justify-between gap-3"
                :class="{ 'mt-1': breadcrumbs.length }"
            >
                <div class="flex flex-wrap items-baseline gap-3.5">
                    <h1 class="text-display">{{ title }}</h1>
                    <slot name="status" />
                </div>
                <div
                    v-if="$slots.actions"
                    class="flex flex-wrap items-center gap-2"
                >
                    <slot name="actions" />
                </div>
            </div>
            <p v-if="$slots.default" class="mt-1 text-small text-ink-2">
                <slot />
            </p>
            <slot name="meta" />
            <nav
                v-if="tabs.length"
                aria-label="Sections"
                class="mt-3 flex gap-5.5 overflow-x-auto"
            >
                <template v-for="tab in tabs" :key="tab.title">
                    <span
                        v-if="tab.disabled"
                        aria-disabled="true"
                        :title="tab.hint"
                        class="cursor-not-allowed border-b-2 border-transparent py-2.5 font-medium whitespace-nowrap text-ink-2/50"
                        >{{ tab.title }}</span
                    >
                    <Link
                        v-else
                        :href="tab.href"
                        :title="tab.hint"
                        :aria-current="tab.current ? 'page' : undefined"
                        class="border-b-2 py-2.5 font-medium whitespace-nowrap"
                        :class="
                            tab.current
                                ? 'border-ink font-semibold text-ink'
                                : 'border-transparent text-ink-2 hover:text-ink'
                        "
                        >{{ tab.title
                        }}<span
                            v-if="tab.badge"
                            class="ml-1.5 text-small font-semibold text-status-amber"
                            >· {{ tab.badge }}</span
                        ></Link
                    >
                </template>
            </nav>
        </div>
    </div>
</template>
