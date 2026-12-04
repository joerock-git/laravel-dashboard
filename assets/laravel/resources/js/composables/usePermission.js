import { usePage } from '@inertiajs/vue3';

export function usePermission() {
    const page = usePage();

    function can(module, action = 'view') {
        const perms = page.props.auth?.modulePermissions;
        if (perms === null) return true;   // owner: ผ่านทุกอย่าง
        if (!perms) return false;
        return perms?.[module]?.[action] === true;
    }

    return { can };
}
