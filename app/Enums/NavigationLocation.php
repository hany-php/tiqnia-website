<?php

declare(strict_types=1);

namespace App\Enums;

enum NavigationLocation: string
{
    case Header = 'header';
    case FooterQuick = 'footer_quick';
    case FooterServices = 'footer_services';

    public function label(): string
    {
        return match ($this) {
            self::Header => __('ui.nav_location_header'),
            self::FooterQuick => __('ui.nav_location_footer_quick'),
            self::FooterServices => __('ui.nav_location_footer_services'),
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Header->value => self::Header->label(),
            self::FooterQuick->value => self::FooterQuick->label(),
            self::FooterServices->value => self::FooterServices->label(),
        ];
    }
}
