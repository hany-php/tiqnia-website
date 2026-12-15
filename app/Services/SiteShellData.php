<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\NavigationLocation;
use App\Http\Controllers\SitemapController;
use App\Models\NavigationItem;
use App\Settings\GeneralSettings;
use App\Settings\PwaSettings;
use App\Settings\StoreSettings;
use App\Settings\ThemeSettings;
use App\Support\SiteShellViewModel;
use App\Support\TiqniaConfig;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

final class SiteShellData
{
    private const CACHE_KEY_PREFIX = 'tiqnia.site_shell.';

    private const CONTENT_VERSION_KEY = 'tiqnia.content.version';

    public function __construct(
        private readonly GeneralSettings $generalSettings,
        private readonly ThemeSettings $themeSettings,
        private readonly PwaSettings $pwaSettings,
        private readonly StoreSettings $storeSettings,
        private readonly ThemeCssGenerator $themeCssGenerator,
        private readonly PwaManifestBuilder $pwaManifestBuilder,
        private readonly MapUrlSanitizer $mapUrlSanitizer,
        private readonly SafeUrlValidator $urlValidator,
    ) {}

    public static function contentVersion(): string
    {
        $raw = Cache::get(self::CONTENT_VERSION_KEY, 1);

        return is_scalar($raw) ? (string) $raw : '1';
    }

    public static function flushCache(): void
    {
        foreach (TiqniaConfig::locales() as $locale) {
            Cache::forget(self::CACHE_KEY_PREFIX.$locale);
        }

        foreach ([SitemapController::CACHE_VERSION_KEY, self::CONTENT_VERSION_KEY] as $versionKey) {
            $current = Cache::get($versionKey, 1);
            $next = is_numeric($current) ? ((int) $current + 1) : 2;
            Cache::forever($versionKey, $next);
        }
    }

    public function build(string $locale, string $currentPath = '/'): SiteShellViewModel
    {
        $resolvedLocale = in_array($locale, TiqniaConfig::locales(), true)
            ? $locale
            : TiqniaConfig::defaultLocale();

        /** @var array<string, mixed> $cached */
        $cached = Cache::remember(
            self::CACHE_KEY_PREFIX.$resolvedLocale,
            now()->addMinutes(30),
            fn (): array => $this->resolvePayload($resolvedLocale),
        );

        $normalizedCurrentPath = '/'.ltrim(parse_url($currentPath, PHP_URL_PATH) ?: '/', '/');

        /** @var array<int, array{label: string, href: string, openInNewTab: bool, isCta: bool, children?: array<int, array{label: string, href: string, openInNewTab: bool}>}> $rawHeaderLinks */
        $rawHeaderLinks = $cached['headerLinks'];

        $headerLinks = array_map(
            static function (array $item) use ($normalizedCurrentPath): array {
                $hrefPath = parse_url($item['href'], PHP_URL_PATH);
                $hrefFragment = parse_url($item['href'], PHP_URL_FRAGMENT);
                $normalizedHrefPath = is_string($hrefPath) ? '/'.ltrim($hrefPath, '/') : null;

                $isCurrent = $hrefFragment === null
                    && ! $item['openInNewTab']
                    && $normalizedHrefPath === $normalizedCurrentPath;

                return [
                    'label' => $item['label'],
                    'href' => $item['href'],
                    'openInNewTab' => $item['openInNewTab'],
                    'isCta' => $item['isCta'],
                    'isCurrent' => $isCurrent,
                    'children' => $item['children'] ?? [],
                ];
            },
            $rawHeaderLinks,
        );

        $otherLocale = $resolvedLocale === 'ar' ? 'en' : 'ar';
        $switchUrl = $this->resolveSwitchLocaleUrl($otherLocale, $normalizedCurrentPath);

        /** @var array<int, array{platform: string, label: string, url: string}> $socialLinks */
        $socialLinks = $cached['socialLinks'];

        /** @var array<int, array{label: string, href: string, openInNewTab: bool}> $footerQuickLinks */
        $footerQuickLinks = $cached['footerQuickLinks'];

        /** @var array<int, array{label: string, href: string, openInNewTab: bool}> $footerServiceLinks */
        $footerServiceLinks = $cached['footerServiceLinks'];

        return new SiteShellViewModel(
            locale: $resolvedLocale,
            isRtl: $resolvedLocale === 'ar',
            domain: TiqniaConfig::domain(),
            companyName: $this->stringValue($cached['companyName']),
            tagline: $this->stringValue($cached['tagline']),
            phone: $this->stringValue($cached['phone']),
            phoneHref: $this->stringValue($cached['phoneHref']),
            whatsappHref: $this->stringValue($cached['whatsappHref']),
            address: $this->stringValue($cached['address']),
            workingHours: $this->stringValue($cached['workingHours']),
            mapEmbedUrl: is_string($cached['mapEmbedUrl']) ? $cached['mapEmbedUrl'] : null,
            socialLinks: $socialLinks,
            logoUrl: $this->stringValue($cached['logoUrl']),
            faviconUrl: $this->stringValue($cached['faviconUrl']),
            showWhatsappFab: (bool) $cached['showWhatsappFab'],
            showMobileActionBar: (bool) $cached['showMobileActionBar'],
            enableDarkModeToggle: (bool) $cached['enableDarkModeToggle'],
            themeCss: $this->stringValue($cached['themeCss']),
            switchLocaleUrl: $switchUrl,
            headerLinks: $headerLinks,
            footerQuickLinks: $footerQuickLinks,
            footerServiceLinks: $footerServiceLinks,
            pwaEnabled: (bool) ($cached['pwaEnabled'] ?? true),
            pwaShowInstallButton: (bool) ($cached['pwaShowInstallButton'] ?? true),
            pwaThemeColor: $this->stringValue($cached['pwaThemeColor'] ?? ThemeCssGenerator::DEFAULT_PRIMARY),
            pwaManifestUrl: $resolvedLocale === 'ar' ? '/manifest.webmanifest' : '/'.$resolvedLocale.'/manifest.webmanifest',
            pwaShortName: $this->stringValue($cached['pwaShortName'] ?? $cached['companyName']),
            storeCartEnabled: (bool) ($cached['storeCartEnabled'] ?? true),
            customerAccountsEnabled: (bool) ($cached['customerAccountsEnabled'] ?? true),
            publicEmail: $this->stringValue($cached['publicEmail'] ?? ''),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function resolvePayload(string $locale): array
    {
        $companyName = $this->generalSettings->localizedValue($this->generalSettings->company_name, $locale);
        $tagline = $this->generalSettings->localizedValue($this->generalSettings->tagline, $locale);
        $address = $this->generalSettings->localizedValue($this->generalSettings->address, $locale);
        $workingHours = $this->generalSettings->localizedValue($this->generalSettings->working_hours, $locale);
        $whatsappMessage = $this->generalSettings->localizedValue(
            $this->generalSettings->whatsapp_default_message,
            $locale,
        );

        $phone = trim($this->generalSettings->phone);
        $phoneDigits = preg_replace('/[^0-9+]/', '', $phone) ?? $phone;
        $phoneHref = $phoneDigits !== '' ? 'tel:'.$phoneDigits : '#contact';

        $whatsappDigits = preg_replace('/[^0-9]/', '', $this->generalSettings->whatsapp_number) ?? '';
        $whatsappHref = $whatsappDigits !== ''
            ? 'https://wa.me/'.$whatsappDigits.'?text='.rawurlencode($whatsappMessage)
            : '#contact';

        $socialLinks = $this->resolveActiveSocialLinks();

        return [
            'companyName' => $companyName !== '' ? $companyName : __('ui.site_name', locale: $locale),
            'tagline' => $tagline !== '' ? $tagline : __('ui.tagline', locale: $locale),
            'phone' => $phone,
            'phoneHref' => $phoneHref,
            'whatsappHref' => $whatsappHref,
            'address' => $address,
            'workingHours' => $workingHours,
            'mapEmbedUrl' => $this->mapUrlSanitizer->sanitize($this->generalSettings->map_embed_url),
            'socialLinks' => $socialLinks,
            'logoUrl' => $this->resolvePublicAssetUrl($this->generalSettings->logo_path, 'images/brand/logo.svg'),
            'faviconUrl' => $this->resolvePublicAssetUrl($this->generalSettings->favicon_path, 'images/brand/favicon.png'),
            'showWhatsappFab' => $this->generalSettings->show_whatsapp_fab,
            'showMobileActionBar' => $this->generalSettings->show_mobile_action_bar,
            'enableDarkModeToggle' => $this->themeSettings->enable_dark_mode_toggle,
            'themeCss' => $this->themeCssGenerator->generate($this->themeSettings),
            'headerLinks' => $this->resolveNavigationItems(NavigationLocation::Header, $locale),
            'footerQuickLinks' => $this->resolveNavigationItems(NavigationLocation::FooterQuick, $locale),
            'footerServiceLinks' => $this->resolveNavigationItems(NavigationLocation::FooterServices, $locale),
            'pwaEnabled' => $this->pwaSettings->enabled,
            'pwaShowInstallButton' => $this->pwaSettings->enabled && $this->pwaSettings->enable_install_button,
            'pwaThemeColor' => $this->pwaManifestBuilder->resolveThemeColor(),
            'pwaShortName' => $this->pwaSettings->localizedValue($this->pwaSettings->short_name, $locale)
                ?: ($companyName !== '' ? $companyName : __('ui.site_name', locale: $locale)),
            'storeCartEnabled' => $this->storeSettings->enable_cart,
            'customerAccountsEnabled' => $this->storeSettings->enable_customer_accounts,
            'publicEmail' => filter_var(trim($this->generalSettings->public_email), FILTER_VALIDATE_EMAIL) !== false ? trim($this->generalSettings->public_email) : '',
        ];
    }

    /**
     * @return array<int, array{platform: string, label: string, url: string}>
     */
    private function resolveActiveSocialLinks(): array
    {
        $items = [];

        foreach ($this->generalSettings->social_links as $entry) {
            $isActive = (bool) ($entry['is_active'] ?? false);
            $url = is_string($entry['url'] ?? null) ? trim($entry['url']) : '';
            $platform = is_string($entry['platform'] ?? null) ? strtolower(trim($entry['platform'])) : '';

            if (! $isActive || $url === '' || $platform === '' || ! $this->urlValidator->isSafeExternalUrl($url)) {
                continue;
            }

            $items[] = [
                'platform' => $platform,
                'label' => ucfirst($platform),
                'url' => $url,
            ];
        }

        return $items;
    }

    /**
     * @return array<int, array{label: string, href: string, openInNewTab: bool, isCta: bool, children?: array<int, array{label: string, href: string, openInNewTab: bool}>}>
     */
    private function resolveNavigationItems(NavigationLocation $location, string $locale): array
    {
        $records = NavigationItem::query()
            ->visible()
            ->forLocation($location)
            ->get();

        $childrenByParent = [];
        foreach ($records as $record) {
            if ($record->parent_id === null) {
                continue;
            }

            $label = trim((string) $record->getTranslation('label', $locale, true));
            if ($label === '') {
                continue;
            }

            $childrenByParent[$record->parent_id][] = [
                'label' => $label,
                'href' => $this->localizeNavigationUrl($record->url, $locale),
                'openInNewTab' => $record->open_in_new_tab,
            ];
        }

        $items = [];

        foreach ($records as $record) {
            if ($record->parent_id !== null) {
                continue;
            }

            $label = trim((string) $record->getTranslation('label', $locale, true));

            if ($label === '') {
                continue;
            }

            $entry = [
                'label' => $label,
                'href' => $this->localizeNavigationUrl($record->url, $locale),
                'openInNewTab' => $record->open_in_new_tab,
                'isCta' => $record->is_cta,
            ];

            if (isset($childrenByParent[$record->id])) {
                $entry['children'] = $childrenByParent[$record->id];
            }

            $items[] = $entry;
        }

        return $items;
    }

    private function localizeNavigationUrl(string $rawUrl, string $locale): string
    {
        $trimmed = trim($rawUrl);

        if (! $this->urlValidator->isSafeNavigationUrl($trimmed)) {
            return '#';
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://') || str_starts_with($trimmed, '#')) {
            return $trimmed;
        }

        [$path, $fragment] = array_pad(explode('#', $trimmed, 2), 2, null);
        $canonical = $this->stripLocalePrefix('/'.ltrim($path, '/'));

        $resolvedBase = $locale === TiqniaConfig::defaultLocale()
            ? $canonical
            : ($canonical === '/' ? '/'.$locale : '/'.$locale.$canonical);

        if ($fragment !== null && $fragment !== '') {
            if ($canonical === '/') {
                $trimmedBase = rtrim($resolvedBase, '/');

                return ($trimmedBase === '' ? '' : $trimmedBase).'/#'.$fragment;
            }

            return $resolvedBase.'#'.$fragment;
        }

        return $resolvedBase;
    }

    private function resolveSwitchLocaleUrl(string $targetLocale, string $currentPath = '/'): string
    {
        $canonical = $this->stripLocalePrefix($currentPath);

        if ($targetLocale === TiqniaConfig::defaultLocale()) {
            return $canonical;
        }

        return $canonical === '/' ? '/'.$targetLocale : '/'.$targetLocale.$canonical;
    }

    private function stripLocalePrefix(string $path): string
    {
        $normalized = '/'.ltrim($path, '/');

        foreach (TiqniaConfig::locales() as $localeCode) {
            if ($normalized === '/'.$localeCode || $normalized === '/'.$localeCode.'/') {
                return '/';
            }

            if (str_starts_with($normalized, '/'.$localeCode.'/')) {
                return substr($normalized, strlen('/'.$localeCode));
            }
        }

        return $normalized;
    }

    private function resolvePublicAssetUrl(?string $storagePath, string $fallbackPublicAsset): string
    {
        if (is_string($storagePath) && trim($storagePath) !== '') {
            $cleanPath = ltrim(trim($storagePath), '/');

            if (Storage::disk('public')->exists($cleanPath)) {
                return $this->toRelativePath(Storage::disk('public')->url($cleanPath));
            }
        }

        return '/'.ltrim($fallbackPublicAsset, '/');
    }

    private function toRelativePath(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);
        $query = parse_url($url, PHP_URL_QUERY);

        $normalizedPath = is_string($path) && $path !== '' ? '/'.ltrim($path, '/') : '/';

        if (is_string($query) && $query !== '') {
            return $normalizedPath.'?'.$query;
        }

        return $normalizedPath;
    }

    private function stringValue(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
