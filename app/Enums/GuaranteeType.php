<?php

namespace App\Enums;

enum GuaranteeType: string
{
    case PerformanceBond = 'performance_bond';
    case AdvancePaymentGuarantee = 'advance_payment_guarantee';
    case RetentionBond = 'retention_bond';
    case BidSecurity = 'bid_security';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::PerformanceBond => 'Performance bond',
            self::AdvancePaymentGuarantee => 'Advance payment guarantee',
            self::RetentionBond => 'Retention bond',
            self::BidSecurity => 'Bid security',
            self::Other => 'Other guarantee',
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $type): array => ['value' => $type->value, 'label' => $type->label()],
            self::cases(),
        );
    }
}
