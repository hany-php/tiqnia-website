<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Stateless registry of verified Google Material Symbols Outlined names and inline SVG keys.
 */
final class MaterialSymbolRegistry
{
    /**
     * Icon names embedded directly as inline SVGs in `resources/views/components/ui/material-icon.blade.php`.
     *
     * @var array<string, true>
     */
    public const INLINE_SVG_ICONS = [
        'menu' => true,
        'close' => true,
        'dark_mode' => true,
        'light_mode' => true,
        'translate' => true,
        'call' => true,
        'arrow_forward' => true,
        'arrow_back' => true,
        'open_in_new' => true,
        'location_on' => true,
        'schedule' => true,
        'computer' => true,
        'videocam' => true,
        'local_fire_department' => true,
        'code' => true,
        'campaign' => true,
        'info' => true,
        'work' => true,
        'mail' => true,
        'check_circle' => true,
        'verified' => true,
        'support_agent' => true,
        'handshake' => true,
        'bolt' => true,
        'shield' => true,
        'shopping_cart' => true,
        'add_shopping_cart' => true,
        'inventory_2' => true,
        'storefront' => true,
        'chevron_left' => true,
        'chevron_right' => true,
        'expand_more' => true,
        'download' => true,
        'refresh' => true,
        'wifi_off' => true,
        'search' => true,
        'tune' => true,
        'filter_list' => true,
        'laptop' => true,
        'monitor' => true,
        'keyboard' => true,
        'hard_drive' => true,
        'usb' => true,
        'sd_card' => true,
        'memory' => true,
        'point_of_sale' => true,
        'headphones' => true,
        'sports_esports' => true,
        'router' => true,
        'cable' => true,
        'devices' => true,
        'category' => true,
        'payments' => true,
        'local_shipping' => true,
        'sell' => true,
        'auto_awesome' => true,
        'delete' => true,
        'delete_sweep' => true,
        'add' => true,
        'remove' => true,
        'print' => true,
        'smartphone' => true,
        'tablet' => true,
        'watch' => true,
        'speaker' => true,
        'mic' => true,
        'battery_charging_full' => true,
        'power' => true,
        'security' => true,
        'sensors' => true,
        'lock' => true,
        'hub' => true,
        'wifi' => true,
        'bluetooth' => true,
        'tv' => true,
        'photo_camera' => true,
        'qr_code_scanner' => true,
        'build' => true,
        'shopping_bag' => true,
        'zoom_in' => true,
        'article' => true,
        'calendar_today' => true,
        'laptop_windows' => true,
        'assignment_return' => true,
        'build_circle' => true,
        'star' => true,
        'star_filled' => true,
        'star_half' => true,
        'compare_arrows' => true,
        'inventory' => true,
        'verified_user' => true,
        'rate_review' => true,
        'local_offer' => true,
        'timer' => true,
    ];

    /** @var list<string>|null */
    private static ?array $allSymbols = null;

    /** @var array<string, true>|null */
    private static ?array $symbolSet = null;

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        if (self::$allSymbols !== null) {
            return self::$allSymbols;
        }

        $path = resource_path('data/material-symbols.php');

        if (! is_file($path)) {
            self::$allSymbols = array_keys(self::INLINE_SVG_ICONS);

            return self::$allSymbols;
        }

        /** @var list<string> $loaded */
        $loaded = require $path;
        self::$allSymbols = $loaded;

        return self::$allSymbols;
    }

    public static function count(): int
    {
        return count(self::all());
    }

    public static function exists(?string $name): bool
    {
        if ($name === null) {
            return false;
        }

        $normalized = strtolower(trim($name));
        if ($normalized === '') {
            return false;
        }

        if (self::$symbolSet === null) {
            self::$symbolSet = array_fill_keys(self::all(), true);
        }

        return isset(self::$symbolSet[$normalized]) || isset(self::INLINE_SVG_ICONS[$normalized]);
    }

    public static function sanitize(?string $name): ?string
    {
        if ($name === null) {
            return null;
        }

        $normalized = strtolower(trim($name));

        return self::exists($normalized) ? $normalized : null;
    }

    public static function isInlineSvg(string $name): bool
    {
        return isset(self::INLINE_SVG_ICONS[strtolower(trim($name))]);
    }

    /**
     * @param  iterable<string|null>  $iconNames
     */
    public static function needsFontForIcons(iterable $iconNames): bool
    {
        foreach ($iconNames as $iconName) {
            if (! is_string($iconName)) {
                continue;
            }

            $normalized = strtolower(trim($iconName));
            if ($normalized === '') {
                continue;
            }

            if (! self::isInlineSvg($normalized) && self::exists($normalized)) {
                return true;
            }
        }

        return false;
    }
}
