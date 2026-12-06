<?php

namespace App\Enums;

/**
 * What happens when someone with an overdue advance asks for more money
 * (design: ApprovalRules · Advances & accountability).
 */
enum OverdueAdvancePolicy: string
{
    case Warn = 'warn';
    case Block = 'block';

    public function label(): string
    {
        return match ($this) {
            self::Warn => 'Warn the approver',
            self::Block => 'Block the request',
        };
    }
}
