<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

// Target path in repo: app/Settings/StoreSettings.php
// Pattern copied from App\Settings\NotificationSettings (spatie settings
// class with a group()). A Filament settings page (ManageStoreSettings)
// following ManageGeneralSettings must be added at build time — the page
// itself was NOT verified in this draft (see README).
//
// Money: integer piasters. tahta_delivery_fee = 0 means free delivery in
// Tahta until Hany decides a fee (open question #1).

class StoreSettings extends Settings
{
    /** Tahta delivery fee in piasters. */
    public int $tahta_delivery_fee = 0;

    /** Stock at or below this quantity counts as "low stock" in the panel. */
    public int $low_stock_threshold = 3;

    public static function group(): string
    {
        return 'store';
    }
}
