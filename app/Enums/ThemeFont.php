<?php

declare(strict_types=1);

namespace App\Enums;

enum ThemeFont: string
{
    case IbmPlexSansArabic = 'ibm_plex_sans_arabic';
    case Cairo = 'cairo';

    public static function tryFromOrDefault(?string $value): self
    {
        if ($value === null) {
            return self::IbmPlexSansArabic;
        }

        return self::tryFrom($value) ?? self::IbmPlexSansArabic;
    }

    public function label(): string
    {
        return match ($this) {
            self::IbmPlexSansArabic => 'IBM Plex Sans Arabic',
            self::Cairo => 'Cairo (Variable)',
        };
    }

    public function cssStack(): string
    {
        return match ($this) {
            self::IbmPlexSansArabic => "'IBM Plex Sans Arabic', ui-sans-serif, system-ui, -apple-system, sans-serif",
            self::Cairo => "'Cairo Variable', 'Cairo', ui-sans-serif, system-ui, -apple-system, sans-serif",
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::IbmPlexSansArabic->value => self::IbmPlexSansArabic->label(),
            self::Cairo->value => self::Cairo->label(),
        ];
    }
}
