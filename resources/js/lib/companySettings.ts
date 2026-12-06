import ApprovalRuleController from '@/actions/App/Http/Controllers/Settings/ApprovalRuleController';
import CompanySettingsController from '@/actions/App/Http/Controllers/Settings/CompanySettingsController';
import CostCategoryController from '@/actions/App/Http/Controllers/Settings/CostCategoryController';
import type { SidebarSection } from '@/types';

export type CompanySettingsSection =
    | 'company'
    | 'approval-rules'
    | 'cost-categories';

/**
 * Company settings' sidebar (D20), in the design's order (CompanySettings,
 * ApprovalRules). Users & roles is its own module, User management (D19).
 * Sections whose module is not built are shown, disabled (D15).
 */
export function companySettingsSections(
    current: CompanySettingsSection,
): SidebarSection[] {
    return [
        {
            title: 'Company & financial set-up',
            hint: 'Profile, money and dates, payment methods, numbering',
            href: CompanySettingsController.edit.url(),
            current: current === 'company',
            ability: 'settings.manage',
        },
        {
            title: 'Approval rules & policies',
            hint: 'Who approves what, advance policies',
            href: ApprovalRuleController.edit.url(),
            current: current === 'approval-rules',
            ability: 'settings.manage',
        },
        {
            title: 'Cost categories',
            hint: 'One list for budgets, requests and expenses',
            href: CostCategoryController.index.url(),
            current: current === 'cost-categories',
            ability: 'settings.manage',
        },
        {
            title: 'Notification defaults',
            href: '#',
            disabled: true,
            disabledHint: 'Available with the Notifications module',
        },
    ];
}
