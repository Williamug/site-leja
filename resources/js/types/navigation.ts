import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon;
    isActive?: boolean;
};

/**
 * One section in a module's sidebar (ModuleShell, D20).
 */
export type SidebarSection = {
    title: string;
    href: string;
    /** One line under the title, saying what the section holds. */
    hint?: string;
    current?: boolean;
    /** Shown but not yet usable: its module is not built (D15). */
    disabled?: boolean;
    /** What will appear there, and when. */
    disabledHint?: string;
    /** Shown only to users holding this ability: the one its page checks. */
    ability?: string;
};
