<?php

declare(strict_types=1);

namespace App\Enums;

enum BorderRadiusStyle: string
{
    case Rounded = 'rounded';
    case Sharp = 'sharp';
    case Pill = 'pill';

    public static function tryFromOrDefault(?string $value): self
    {
        if ($value === null) {
            return self::Rounded;
        }

        return self::tryFrom($value) ?? self::Rounded;
    }

    public function label(): string
    {
        return match ($this) {
            self::Rounded => 'Rounded (1rem)',
            self::Sharp => 'Sharp (0.375rem)',
            self::Pill => 'Pill (1.5rem)',
        };
    }

    public function cssValue(): string
    {
        return match ($this) {
            self::Rounded => '1rem',
            self::Sharp => '0.375rem',
            self::Pill => '1.5rem',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Rounded->value => self::Rounded->label(),
            self::Sharp->value => self::Sharp->label(),
            self::Pill->value => self::Pill->label(),
        ];
    }
}
