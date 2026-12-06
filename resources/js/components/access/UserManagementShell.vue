<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import RoleController from '@/actions/App/Http/Controllers/Access/RoleController';
import UserController from '@/actions/App/Http/Controllers/Access/UserController';
import PageContent from '@/components/PageContent.vue';
import PageHeader from '@/components/PageHeader.vue';
import type { BreadcrumbItem } from '@/types';

/**
 * User management (D19): the page header, and a sidebar to move between
 * Users and Roles & permissions. On small screens the sidebar sits above the
 * content as a row of links.
 */
const {
    section,
    title = 'User management',
    breadcrumbs = [],
} = defineProps<{
    section: 'users' | 'roles';
    title?: string;
    breadcrumbs?: BreadcrumbItem[];
}>();

const links = computed(() => [
    {
        key: 'users',
        title: 'Users',
        hint: 'People, their roles and projects, invitations',
        href: UserController.index.url(),
    },
    {
        key: 'roles',
        title: 'Roles & permissions',
        hint: 'What each role may do',
        href: RoleController.index.url(),
    },
]);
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
                aria-label="User management"
                class="flex shrink-0 gap-1 overflow-x-auto md:sticky md:top-4 md:w-56 md:flex-col"
            >
                <Link
                    v-for="link in links"
                    :key="link.key"
                    :href="link.href"
                    :aria-current="section === link.key ? 'page' : undefined"
                    class="block shrink-0 border-b-2 px-3 py-2 md:border-b-0 md:border-l-2"
                    :class="
                        section === link.key
                            ? 'border-ink bg-surface font-semibold text-ink'
                            : 'border-transparent text-ink-2 hover:bg-surface-hover hover:text-ink'
                    "
                >
                    {{ link.title }}
                    <span
                        class="hidden text-small font-normal text-ink-2 md:block"
                        >{{ link.hint }}</span
                    >
                </Link>
            </nav>
            <div class="flex min-w-0 flex-1 flex-col gap-6">
                <slot />
            </div>
        </div>
    </PageContent>
</template>
