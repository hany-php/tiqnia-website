<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

// Target path in repo: app/Enums/FulfilmentMethod.php
// Pattern copied from App\Enums\InquiryStatus.
// Approved by Hany 22 Nov 2026: pickup from the shop + delivery in Tahta.

enum FulfilmentMethod: string implements HasColor, HasLabel
{
    case Pickup = 'pickup';
    case TahtaDelivery = 'tahta_delivery';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pickup => __('ui.fulfilment_pickup'),
            self::TahtaDelivery => __('ui.fulfilment_tahta_delivery'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pickup => 'info',
            self::TahtaDelivery => 'success',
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
