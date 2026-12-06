import RoleController from '@/actions/App/Http/Controllers/Access/RoleController';
import UserController from '@/actions/App/Http/Controllers/Access/UserController';
import type { SidebarSection } from '@/types';

/**
 * User management's sidebar (D19, D20).
 */
export function userManagementSections(
    current: 'users' | 'roles',
): SidebarSection[] {
    return [
        {
            title: 'Users',
            hint: 'People, their roles and projects, invitations',
            href: UserController.index.url(),
            current: current === 'users',
            ability: 'users.view',
        },
        {
            title: 'Roles & permissions',
            hint: 'What each role may do',
            href: RoleController.index.url(),
            current: current === 'roles',
            ability: 'users.view',
        },
    ];
}
