<?php

namespace App\Support;

/**
 * Every ability SiteLedger has, and the system roles composed from them.
 *
 * One source, read by everything that must agree: the Gate definitions
 * (PermissionServiceProvider), the `permissions` rows (RoleProvisioningService),
 * the frontend's shared abilities, and the audit trail (AuditTrail names every
 * act by the ability that permits it).
 *
 * The verbs are the business's verbs, not CRUD. Approving at each stage of the
 * chain, recording a payment and reviewing an accountability are separate
 * abilities, because segregation of duties is the point (PRD §4, D4).
 *
 * Adding a module means adding it here. Nothing else enumerates them.
 */
class PermissionCatalogue
{
    /**
     * module => label, description and the verbs it supports.
     *
     * @return array<string, array{label: string, description: string, verbs: array<string, string>}>
     */
    public static function modules(): array
    {
        return [
            'dashboard' => [
                'label' => 'Dashboard',
                'description' => 'Company and project position pages.',
                'verbs' => ['view' => 'Open the dashboards.'],
            ],
            'projects' => [
                'label' => 'Projects',
                'description' => 'Projects and who is assigned to them.',
                'verbs' => [
                    'view' => 'See projects they are assigned to.',
                    'view-all' => 'See every project in the company, assigned or not.',
                    'create' => 'Create a project.',
                    'edit' => 'Change project details and status.',
                    'assign' => 'Assign people to a project or site.',
                ],
            ],
            'sites' => [
                'label' => 'Sites',
                'description' => 'Construction sites within a project.',
                'verbs' => [
                    'view' => 'See sites.',
                    'create' => 'Add a site to a project.',
                    'edit' => 'Change site details and status.',
                ],
            ],
            'budgets' => [
                'label' => 'Budgets',
                'description' => 'Project budgets and their revisions.',
                'verbs' => [
                    'view' => 'See budgets and revision history.',
                    'propose' => 'Draft and submit a budget revision.',
                    'approve' => 'Approve or reject a budget revision.',
                ],
            ],
            'requests' => [
                'label' => 'Financial Requests',
                'description' => 'Requests for money and their approval chain.',
                'verbs' => [
                    'view' => 'See requests.',
                    'create' => 'Raise and submit a request.',
                    'approve' => 'Act on the Project Manager step for projects they manage.',
                    'approve-finance' => 'Act on the Finance Manager step.',
                    'approve-director' => 'Act on the Director step.',
                    'cancel-any' => 'Cancel a request raised by someone else.',
                ],
            ],
            'payments' => [
                'label' => 'Payments',
                'description' => 'Money paid out against approved requests.',
                'verbs' => [
                    'view' => 'See payments.',
                    'record' => 'Record a payment against an approved request.',
                    'reverse' => 'Reverse a recorded payment.',
                ],
            ],
            'advances' => [
                'label' => 'Advances',
                'description' => 'Money issued to staff and its accountability.',
                'verbs' => [
                    'view' => 'See advances.',
                    'review' => 'Accept, return or reject accountability lines.',
                    'receive-return' => 'Record unused cash returned.',
                    'write-off' => 'Propose writing off an unaccounted balance.',
                    'approve-write-off' => 'Approve or reject a write-off.',
                    'extend-due' => 'Change an advance\'s accountability due date.',
                    'close' => 'Close a settled advance.',
                ],
            ],
            'expenses' => [
                'label' => 'Expenses',
                'description' => 'The expense register.',
                'verbs' => [
                    'view' => 'See the expense register.',
                    'reverse' => 'Reverse an expense entry.',
                ],
            ],
            'suppliers' => [
                'label' => 'Suppliers',
                'description' => 'Suppliers, payees and the invoices and credit notes they send.',
                'verbs' => [
                    'view' => 'See suppliers.',
                    'create' => 'Add a supplier.',
                    'edit' => 'Change supplier details.',
                    'view-bank-details' => 'See a supplier\'s bank and payment details.',
                    'record-invoice' => 'Record an invoice received from a supplier.',
                    'record-credit' => 'Record a credit note against a supplier invoice.',
                ],
            ],
            'reports' => [
                'label' => 'Reports',
                'description' => 'Management reports.',
                'verbs' => [
                    'view' => 'Open reports.',
                    'export' => 'Download reports as files.',
                ],
            ],
            'audit' => [
                'label' => 'Audit Trail',
                'description' => 'The record of who did what.',
                'verbs' => ['view' => 'See the audit trail.'],
            ],
            'users' => [
                'label' => 'Users',
                'description' => 'People with access to the company.',
                'verbs' => [
                    'view' => 'See users.',
                    'invite' => 'Invite a user.',
                    'edit' => 'Change a user\'s role or deactivate them.',
                ],
            ],
            'roles' => [
                'label' => 'Roles',
                'description' => 'Roles and the abilities they grant.',
                'verbs' => ['manage' => 'Create and change roles.'],
            ],
            'settings' => [
                'label' => 'Company Settings',
                'description' => 'Company profile, approval rules and policies.',
                'verbs' => ['manage' => 'Change company-wide settings.'],
            ],
        ];
    }

    /**
     * Modules whose abilities are declared before their pages exist, and the
     * roadmap module that brings them. Their abilities can be given out now,
     * so roles are ready, but nothing checks them yet: the role editor says
     * so (D15), and the catalogue coverage test lets them go unchecked until
     * their module lands, when the entry is removed.
     *
     * @var array<string, string>
     */
    public const PENDING_MODULES = [
        'requests' => 'Financial requests',
        'payments' => 'Payments',
        'advances' => 'Advances and accountability',
        'expenses' => 'Expense register',
        'reports' => 'Reports',
        'audit' => 'Audit trail',
    ];

    /**
     * The module that will bring a pending module's pages, or null when its
     * abilities are already enforced.
     */
    public static function pendingModule(string $module): ?string
    {
        return self::PENDING_MODULES[$module] ?? null;
    }

    /**
     * Every ability name, `module.verb`.
     *
     * @return array<int, string>
     */
    public static function names(): array
    {
        $names = [];

        foreach (self::modules() as $module => $definition) {
            foreach (array_keys($definition['verbs']) as $verb) {
                $names[] = "{$module}.{$verb}";
            }
        }

        return $names;
    }

    public static function has(string $ability): bool
    {
        return in_array($ability, self::names(), true);
    }

    /**
     * The system roles every company starts with, and what each holds.
     *
     * The Administrator holds no approval or payment ability: a system
     * administrator is not a business approver (PRD §4.8). Procurement Officer
     * and Storekeeper are added with their modules in Phase 2.
     *
     * The Director grants everything: it holds every ability, including ones a
     * later release adds, and can't be edited down (D19).
     *
     * @return array<string, array{description: string, abilities: array<int, string>, grants_everything?: bool}>
     */
    public static function systemRoles(): array
    {
        $viewAbilities = array_values(array_filter(
            self::names(),
            fn (string $ability): bool => str_ends_with($ability, '.view'),
        ));

        return [
            'Director' => [
                'description' => 'Owner or director. Sees everything and gives final approval.',
                'abilities' => self::names(),
                'grants_everything' => true,
            ],
            'Finance Manager' => [
                'description' => 'Reviews requests, records payments and reviews accountabilities.',
                'abilities' => [
                    'dashboard.view',
                    'projects.view', 'projects.view-all',
                    'sites.view',
                    'budgets.view',
                    'requests.view', 'requests.create', 'requests.approve-finance',
                    'payments.view', 'payments.record', 'payments.reverse',
                    'advances.view', 'advances.review', 'advances.receive-return', 'advances.write-off',
                    'advances.extend-due', 'advances.close',
                    'expenses.view', 'expenses.reverse',
                    'suppliers.view', 'suppliers.create', 'suppliers.edit', 'suppliers.view-bank-details',
                    'suppliers.record-invoice', 'suppliers.record-credit',
                    'reports.view', 'reports.export',
                    'audit.view',
                ],
            ],
            'Project Manager' => [
                'description' => 'Manages assigned projects and approves within the first step of the chain.',
                'abilities' => [
                    'dashboard.view',
                    'projects.view', 'projects.edit', 'projects.assign',
                    'sites.view', 'sites.create', 'sites.edit',
                    'budgets.view', 'budgets.propose',
                    'requests.view', 'requests.create', 'requests.approve',
                    'payments.view',
                    'advances.view',
                    'expenses.view',
                    'suppliers.view', 'suppliers.create',
                    'reports.view',
                ],
            ],
            'Site Manager' => [
                'description' => 'Raises requests and accounts for advances on assigned sites.',
                'abilities' => [
                    'dashboard.view',
                    'projects.view',
                    'sites.view',
                    'budgets.view',
                    'requests.view', 'requests.create',
                    'payments.view',
                    'advances.view',
                    'expenses.view',
                    'suppliers.view',
                ],
            ],
            'Auditor' => [
                'description' => 'Read-only access to every record, for review.',
                'abilities' => [...$viewAbilities, 'projects.view-all', 'reports.export'],
            ],
            'Administrator' => [
                'description' => 'Manages users, roles and settings. Cannot approve or pay.',
                'abilities' => ['dashboard.view', 'users.view', 'users.invite', 'users.edit', 'roles.manage', 'settings.manage'],
            ],
        ];
    }
}
