<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Menu } from '@lucide/vue';
import { computed } from 'vue';
import AppWordmark from '@/components/AppWordmark.vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sheet,
    SheetContent,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { usePermissions } from '@/composables/usePermissions';
import { moduleNavigation } from '@/lib/navigation';
import { toUrl } from '@/lib/utils';
import { dashboard } from '@/routes';

/**
 * The 48px ink header: wordmark, company, module menu (active item underlined
 * in signal yellow) and the user. Below 768px the menu moves into a drawer.
 */
const page = usePage();
const auth = computed(() => page.props.auth);
const { can } = usePermissions();
const { isCurrentOrParentUrl } = useCurrentUrl();

const items = computed(() =>
    moduleNavigation.filter((item) => !item.ability || can(item.ability)),
);
</script>

<template>
    <header class="bg-header px-4 text-header-text md:px-6">
        <div
            class="mx-auto flex min-h-12 w-full max-w-page flex-wrap items-center gap-x-7 gap-y-2"
        >
            <div class="flex h-12 items-center gap-3">
                <Sheet>
                    <SheetTrigger as-child>
                        <button
                            type="button"
                            class="-ml-1 flex size-9 items-center justify-center text-white md:hidden"
                            aria-label="Open menu"
                        >
                            <Menu class="size-5" :stroke-width="1.75" />
                        </button>
                    </SheetTrigger>
                    <SheetContent side="left" class="w-72 gap-0 p-0">
                        <SheetTitle
                            class="flex h-12 items-center bg-header px-4 text-white"
                        >
                            <AppWordmark />
                        </SheetTitle>
                        <nav aria-label="Modules" class="flex flex-col py-2">
                            <Link
                                v-for="item in items"
                                :key="item.title"
                                :href="item.href"
                                class="border-l-[3px] px-4 py-3 text-body"
                                :class="
                                    isCurrentOrParentUrl(item.href)
                                        ? 'border-signal font-semibold text-ink'
                                        : 'border-transparent text-ink-2'
                                "
                                :aria-current="
                                    isCurrentOrParentUrl(item.href)
                                        ? 'page'
                                        : undefined
                                "
                                >{{ item.title }}</Link
                            >
                        </nav>
                    </SheetContent>
                </Sheet>

                <Link :href="dashboard()" class="text-white">
                    <AppWordmark />
                </Link>
                <template v-if="auth.company">
                    <span class="hidden h-5 w-px bg-header-rule sm:block" />
                    <span
                        class="hidden text-small whitespace-nowrap text-header-muted sm:block"
                        >{{ auth.company.name }}</span
                    >
                </template>
            </div>

            <nav
                aria-label="Modules"
                class="hidden flex-[1_1_560px] flex-wrap gap-5 md:flex"
            >
                <Link
                    v-for="item in items"
                    :key="item.title"
                    :href="toUrl(item.href)"
                    class="inline-flex h-12 items-center border-b-[3px] px-0.5 text-[13.5px] whitespace-nowrap"
                    :class="
                        isCurrentOrParentUrl(item.href)
                            ? 'border-signal font-semibold text-white'
                            : 'border-transparent hover:text-white'
                    "
                    :aria-current="
                        isCurrentOrParentUrl(item.href) ? 'page' : undefined
                    "
                    >{{ item.title }}</Link
                >
            </nav>

            <div class="ml-auto flex h-12 items-center">
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <button
                            type="button"
                            class="text-small whitespace-nowrap text-white"
                            data-test="user-menu"
                        >
                            {{ auth.user.name
                            }}<span v-if="auth.role" class="text-header-muted">
                                · {{ auth.role }}</span
                            >
                        </button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent class="w-56" align="end">
                        <UserMenuContent :user="auth.user" />
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </div>
    </header>
</template>
