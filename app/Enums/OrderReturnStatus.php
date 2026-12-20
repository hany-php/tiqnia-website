<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum OrderReturnStatus: string implements HasColor, HasLabel
{
    case Requested = 'requested';
    case Approved = 'approved';
    case Received = 'received';
    case Refunded = 'refunded';
    case Rejected = 'rejected';

    public function getLabel(): string
    {
        return match ($this) {
            self::Requested => __('ui.return_status_requested'),
            self::Approved => __('ui.return_status_approved'),
            self::Received => __('ui.return_status_received'),
            self::Refunded => __('ui.return_status_refunded'),
            self::Rejected => __('ui.return_status_rejected'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Requested => 'warning',
            self::Approved => 'info',
            self::Received => 'primary',
            self::Refunded => 'success',
            self::Rejected => 'danger',
        };
    }

    public function isTerminal(): bool
    {
        return $this === self::Refunded || $this === self::Rejected;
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
