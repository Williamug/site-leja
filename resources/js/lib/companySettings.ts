import ApprovalRuleController from '@/actions/App/Http/Controllers/Settings/ApprovalRuleController';
import CostCategoryController from '@/actions/App/Http/Controllers/Settings/CostCategoryController';
import UserController from '@/actions/App/Http/Controllers/Access/UserController';
import type { TabItem } from '@/types';

/**
 * The company settings sections, in the design's order (CompanySettings,
 * ApprovalRules). Sections whose module is not built are shown, disabled.
 */
export function companySettingsTabs(
    current: 'approval-rules' | 'cost-categories' | 'users',
): TabItem[] {
    return [
        {
            title: 'Company & financial set-up',
            href: '#',
            disabled: true,
            hint: 'Available with the Company settings module',
        },
        {
            title: 'Users & roles',
            href: UserController.index.url(),
            current: current === 'users',
        },
        {
            title: 'Approval rules & policies',
            href: ApprovalRuleController.edit.url(),
            current: current === 'approval-rules',
        },
        {
            title: 'Cost categories',
            href: CostCategoryController.index.url(),
            current: current === 'cost-categories',
        },
        {
            title: 'Notification defaults',
            href: '#',
            disabled: true,
            hint: 'Available with the Notifications module',
        },
    ];
}
