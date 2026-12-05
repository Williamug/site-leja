<?php

namespace App\Enums;

/**
 * A closed site keeps its history but takes no new requests.
 */
enum SiteStatus: string
{
    case Active = 'active';
    case OnHold = 'on_hold';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::OnHold => 'On hold',
            self::Closed => 'Closed',
        };
    }

    /**
     * The StatusLabel tone (Foundations · Status vocabulary).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Active => 'green',
            self::OnHold => 'amber',
            self::Closed => 'gray',
        };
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
            'hollow' => false,
            'struck' => false,
        ];
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $status): array => ['value' => $status->value, 'label' => $status->label()],
            self::cases(),
        );
    }
}
