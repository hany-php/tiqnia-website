<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

// Target path in repo: app/Enums/OrderStatus.php
// Pattern copied from App\Enums\InquiryStatus (HasColor + HasLabel + options()).
//
// Flow: new -> confirmed -> preparing -> out_for_delivery -> delivered
// Any non-terminal state may go to cancelled. Stock is decremented when
// the order is placed at checkout (see OrderPlacementService), not on
// the new -> confirmed status change.

enum OrderStatus: string implements HasColor, HasLabel
{
    case New = 'new';
    case Confirmed = 'confirmed';
    case Preparing = 'preparing';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => __('ui.order_status_new'),
            self::Confirmed => __('ui.order_status_confirmed'),
            self::Preparing => __('ui.order_status_preparing'),
            self::OutForDelivery => __('ui.order_status_out_for_delivery'),
            self::Delivered => __('ui.order_status_delivered'),
            self::Cancelled => __('ui.order_status_cancelled'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'warning',
            self::Confirmed => 'info',
            self::Preparing => 'info',
            self::OutForDelivery => 'info',
            self::Delivered => 'success',
            self::Cancelled => 'gray',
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

    public function isTerminal(): bool
    {
        return $this === self::Delivered || $this === self::Cancelled;
    }
}
