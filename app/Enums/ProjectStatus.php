<?php

namespace App\Enums;

/**
 * PRD §5.2. Money can be requested against a project only while it is
 * Planning or Active (checked by the requests module).
 */
enum ProjectStatus: string
{
    case Draft = 'draft';
    case Planning = 'planning';
    case Active = 'active';
    case OnHold = 'on_hold';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Planning => 'Planning',
            self::Active => 'Active',
            self::OnHold => 'On hold',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }

    /**
     * The StatusLabel tone (Foundations · Status vocabulary).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Planning => 'blue',
            self::Active => 'green',
            self::OnHold => 'amber',
            self::Completed, self::Cancelled => 'gray',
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
            'hollow' => $this === self::Draft,
            'struck' => $this === self::Cancelled,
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
