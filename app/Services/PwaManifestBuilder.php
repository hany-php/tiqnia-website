<?php

declare(strict_types=1);

namespace App\Services;

use App\Settings\GeneralSettings;
use App\Settings\PwaSettings;
use App\Settings\ThemeSettings;
use App\Support\TiqniaConfig;

final class PwaManifestBuilder
{
    /** @var list<string> */
    public const ALLOWED_DISPLAY_MODES = [
        'standalone',
        'minimal-ui',
        'browser',
    ];

    public function __construct(
        private readonly PwaSettings $pwaSettings,
        private readonly GeneralSettings $generalSettings,
        private readonly ThemeSettings $themeSettings,
        private readonly ThemeCssGenerator $themeCssGenerator,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(string $locale): array
    {
        $resolvedLocale = in_array($locale, TiqniaConfig::locales(), true)
            ? $locale
            : TiqniaConfig::defaultLocale();

        $isArabic = $resolvedLocale === 'ar';
        $prefix = $isArabic ? '' : '/'.$resolvedLocale;

        $appName = $this->pwaSettings->localizedValue($this->pwaSettings->app_name, $resolvedLocale);
        if ($appName === '') {
            $appName = $this->generalSettings->localizedValue($this->generalSettings->company_name, $resolvedLocale);
        }
        if ($appName === '') {
            $appName = __('ui.site_name', locale: $resolvedLocale);
        }

        $shortName = $this->pwaSettings->localizedValue($this->pwaSettings->short_name, $resolvedLocale);
        if ($shortName === '') {
            $shortName = $appName;
        }

        $description = $this->pwaSettings->localizedValue($this->pwaSettings->description, $resolvedLocale);
        if ($description === '') {
            $description = $this->generalSettings->localizedValue($this->generalSettings->tagline, $resolvedLocale);
        }

        $display = in_array($this->pwaSettings->display, self::ALLOWED_DISPLAY_MODES, true)
            ? $this->pwaSettings->display
            : 'standalone';

        return [
            'id' => '/',
            'name' => $appName,
            'short_name' => $shortName,
            'description' => $description,
            'lang' => $resolvedLocale,
            'dir' => $isArabic ? 'rtl' : 'ltr',
            'start_url' => $isArabic ? '/?source=pwa' : $prefix.'?source=pwa',
            'scope' => '/',
            'display' => $display,
            'orientation' => 'any',
            'theme_color' => $this->resolveThemeColor(),
            'background_color' => $this->resolveBackgroundColor(),
            'categories' => ['business', 'shopping', 'utilities'],
            'icons' => [
                [
                    'src' => '/images/pwa/icon-192.png',
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => '/images/pwa/icon-512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => '/images/pwa/icon-maskable-192.png',
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
                [
                    'src' => '/images/pwa/icon-maskable-512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
            ],
            'shortcuts' => [
                [
                    'name' => __('ui.pwa_shortcut_shop', locale: $resolvedLocale),
                    'short_name' => __('ui.pwa_shortcut_shop_short', locale: $resolvedLocale),
                    'url' => $prefix.'/shop',
                    'icons' => [
                        [
                            'src' => '/images/pwa/icon-192.png',
                            'sizes' => '192x192',
                            'type' => 'image/png',
                        ],
                    ],
                ],
                [
                    'name' => __('ui.pwa_shortcut_services', locale: $resolvedLocale),
                    'short_name' => __('ui.pwa_shortcut_services_short', locale: $resolvedLocale),
                    'url' => $prefix.'/services',
                    'icons' => [
                        [
                            'src' => '/images/pwa/icon-192.png',
                            'sizes' => '192x192',
                            'type' => 'image/png',
                        ],
                    ],
                ],
                [
                    'name' => __('ui.pwa_shortcut_contact', locale: $resolvedLocale),
                    'short_name' => __('ui.pwa_shortcut_contact_short', locale: $resolvedLocale),
                    'url' => $prefix.'/contact',
                    'icons' => [
                        [
                            'src' => '/images/pwa/icon-192.png',
                            'sizes' => '192x192',
                            'type' => 'image/png',
                        ],
                    ],
                ],
            ],
        ];
    }

    public function resolveThemeColor(): string
    {
        $themeFallback = $this->themeCssGenerator->sanitizeHex(
            $this->themeSettings->primary_color,
            ThemeCssGenerator::DEFAULT_PRIMARY,
        );

        return $this->themeCssGenerator->sanitizeHex(
            $this->pwaSettings->theme_color,
            $themeFallback,
        );
    }

    public function resolveBackgroundColor(): string
    {
        $surfaceFallback = $this->themeCssGenerator->sanitizeHex(
            $this->themeSettings->surface_color,
            ThemeCssGenerator::DEFAULT_SURFACE,
        );

        return $this->themeCssGenerator->sanitizeHex(
            $this->pwaSettings->background_color,
            $surfaceFallback,
        );
    }
}
