import { usePage } from '@inertiajs/vue3';

/**
 * Whether the signed-in user holds an ability, for hiding what they cannot
 * do. The backend authorises every request regardless; this is not security.
 */
export function usePermissions(): { can: (ability: string) => boolean } {
    const page = usePage();

    return {
        can: (ability: string): boolean =>
            page.props.auth.permissions.includes(ability),
    };
}
