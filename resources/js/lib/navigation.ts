import type { InertiaLinkProps } from '@inertiajs/vue3';
import { dashboard } from '@/routes';
import { index as audit } from '@/routes/audit';
import { edit as companySettings } from '@/routes/company-settings';
import { index as projects } from '@/routes/projects';
import { index as suppliers } from '@/routes/suppliers';
import { index as users } from '@/routes/users';

export type ModuleNavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    /** Shown only to users holding this ability. */
    ability?: string;
};

/**
 * The module menu in the ink header, in the design's order: Dashboard,
 * Projects, Budgets, Requests, Advances, Expenses, Suppliers, Reports, Audit,
 * then User management (D19, its own module rather than a settings tab) and
 * Settings. Each module adds its entry here when its pages exist.
 */
export const moduleNavigation: ModuleNavItem[] = [
    { title: 'Dashboard', href: dashboard() },
    { title: 'Projects', href: projects(), ability: 'projects.view' },
    { title: 'Suppliers', href: suppliers(), ability: 'suppliers.view' },
    { title: 'Audit', href: audit(), ability: 'audit.view' },
    { title: 'User management', href: users(), ability: 'users.view' },
    { title: 'Settings', href: companySettings(), ability: 'settings.manage' },
];
