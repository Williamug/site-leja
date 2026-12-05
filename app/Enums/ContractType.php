<?php

namespace App\Enums;

/**
 * How the contract prices the work. It decides how the client pays: a
 * measured contract is paid on quantities certified against the bill of
 * quantities, a lump sum on progress against an agreed price.
 */
enum ContractType: string
{
    case LumpSum = 'lump_sum';
    case Measured = 'measured';
    case DesignAndBuild = 'design_build';
    case CostPlus = 'cost_plus';

    public function label(): string
    {
        return match ($this) {
            self::LumpSum => 'Lump sum',
            self::Measured => 'Measured (bill of quantities)',
            self::DesignAndBuild => 'Design and build',
            self::CostPlus => 'Cost plus',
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
