<?php

namespace App\Enums;

/**
 * A step in a request's approval chain (D4, D12). The Project Manager step
 * is taken by the project's assigned manager; the Finance Manager and
 * Director steps by any company user holding that approval ability.
 * Chains always run in this order.
 */
enum ApprovalStage: string
{
    case ProjectManager = 'project_manager';
    case FinanceManager = 'finance_manager';
    case Director = 'director';

    public function label(): string
    {
        return match ($this) {
            self::ProjectManager => 'Project Manager',
            self::FinanceManager => 'Finance Manager',
            self::Director => 'Director',
        };
    }

    /**
     * The ability that lets someone act on this step.
     */
    public function ability(): string
    {
        return match ($this) {
            self::ProjectManager => 'requests.approve',
            self::FinanceManager => 'requests.approve-finance',
            self::Director => 'requests.approve-director',
        };
    }

    /**
     * Stages in chain order, for the settings page.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $stage): array => ['value' => $stage->value, 'label' => $stage->label()], self::cases());
    }
}
