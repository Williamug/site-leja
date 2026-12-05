<?php

namespace App\Enums;

/**
 * A budget revision is drafted and submitted by the Project Manager, then
 * approved or rejected by the Director (D5). Only a draft can be changed;
 * a decided revision is a permanent part of the budget's history.
 */
enum BudgetRevisionStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft, not submitted',
            self::Submitted => 'Submitted for approval',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
        };
    }

    /**
     * The StatusLabel tone (HANDOFF · Status → label → colour).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Submitted => 'blue',
            self::Approved => 'green',
            self::Rejected => 'red',
        };
    }

    /**
     * Whether the revision is still waiting on someone: a project has at most
     * one of these at a time.
     */
    public function isPending(): bool
    {
        return $this === self::Draft || $this === self::Submitted;
    }

    /**
     * Everything a StatusLabel needs.
     *
     * @return array{value: string, label: string, tone: string, hollow: bool, struck: bool}
     */
    public function display(): array
    {
        return [
            'value' => $this->value,
            'label' => $this->label(),
            'tone' => $this->tone(),
            'hollow' => $this === self::Draft,
            'struck' => false,
        ];
    }
}
