<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import PageContent from '@/components/PageContent.vue';
import PageHeader from '@/components/PageHeader.vue';
import { usePermissions } from '@/composables/usePermissions';
import type { BreadcrumbItem, SidebarSection } from '@/types';

/**
 * A module with more than one section (D20): the page header, then a
 * sidebar listing the module's sections beside the page's content. On small
 * screens the sidebar becomes a row of links above the content. Tabs stay
 * for views of one record (a project, a supplier).
 */
const {
    title,
    label,
    sections,
    breadcrumbs = [],
} = defineProps<{
    title: string;
    /** The module's name, for the sidebar's accessible label. */
    label: string;
    sections: SidebarSection[];
    breadcrumbs?: BreadcrumbItem[];
}>();

const { can } = usePermissions();

// Only the sections this person may open (D20).
const visibleSections = computed(() =>
    sections.filter(
        (section) => section.ability === undefined || can(section.ability),
    ),
);
</script>

<template>
    <PageHeader :title="title" :breadcrumbs="breadcrumbs">
        <slot name="intro" />
        <template v-if="$slots.status" #status>
            <slot name="status" />
        </template>
        <template v-if="$slots.actions" #actions>
            <slot name="actions" />
        </template>
    </PageHeader>

    <PageContent>
        <div class="flex flex-col gap-6 md:flex-row md:items-start">
            <nav
                :aria-label="label"
                class="flex shrink-0 gap-1 overflow-x-auto md:sticky md:top-4 md:w-56 md:flex-col"
            >
                <template
                    v-for="section in visibleSections"
                    :key="section.title"
                >
                    <span
                        v-if="section.disabled"
                        class="block shrink-0 cursor-not-allowed border-b-2 border-transparent px-3 py-2 text-ink-2/70 md:border-b-0 md:border-l-2"
                        :title="section.disabledHint"
                    >
                        {{ section.title }}
                        <span class="hidden text-small md:block">{{
                            section.disabledHint ?? section.hint
                        }}</span>
                    </span>
                    <Link
                        v-else
                        :href="section.href"
                        :aria-current="section.current ? 'page' : undefined"
                        class="block shrink-0 border-b-2 px-3 py-2 md:border-b-0 md:border-l-2"
                        :class="
                            section.current
                                ? 'border-ink bg-surface font-semibold text-ink'
                                : 'border-transparent text-ink-2 hover:bg-surface-hover hover:text-ink'
                        "
                    >
                        {{ section.title }}
                        <span
                            v-if="section.hint"
                            class="hidden text-small font-normal text-ink-2 md:block"
                            >{{ section.hint }}</span
                        >
                    </Link>
                </template>
            </nav>
            <div class="flex min-w-0 flex-1 flex-col gap-6">
                <slot />
            </div>
        </div>
    </PageContent>
</template>
