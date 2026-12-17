<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CouponDiscountType: string implements HasColor, HasLabel
{
    case Percent = 'percent';
    case Fixed = 'fixed';

    public function getLabel(): string
    {
        return match ($this) {
            self::Percent => __('ui.coupon_type_percent'),
            self::Fixed => __('ui.coupon_type_fixed'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Percent => 'info',
            self::Fixed => 'success',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }
}
