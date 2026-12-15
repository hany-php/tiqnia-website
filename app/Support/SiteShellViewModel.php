<?php

declare(strict_types=1);

namespace App\Support;

final readonly class SiteShellViewModel
{
    /**
     * @param  array<int, array{platform: string, label: string, url: string}>  $socialLinks
     * @param  array<int, array{label: string, href: string, openInNewTab: bool, isCta: bool, isCurrent: bool, children?: array<int, array{label: string, href: string, openInNewTab: bool}>}>  $headerLinks
     * @param  array<int, array{label: string, href: string, openInNewTab: bool}>  $footerQuickLinks
     * @param  array<int, array{label: string, href: string, openInNewTab: bool}>  $footerServiceLinks
     */
    public function __construct(
        public string $locale,
        public bool $isRtl,
        public string $domain,
        public string $companyName,
        public string $tagline,
        public string $phone,
        public string $phoneHref,
        public string $whatsappHref,
        public string $address,
        public string $workingHours,
        public ?string $mapEmbedUrl,
        public array $socialLinks,
        public string $logoUrl,
        public string $faviconUrl,
        public bool $showWhatsappFab,
        public bool $showMobileActionBar,
        public bool $enableDarkModeToggle,
        public string $themeCss,
        public string $switchLocaleUrl,
        public array $headerLinks,
        public array $footerQuickLinks,
        public array $footerServiceLinks,
        public bool $pwaEnabled = true,
        public bool $pwaShowInstallButton = true,
        public string $pwaThemeColor = '#3D4199',
        public string $pwaManifestUrl = '/manifest.webmanifest',
        public string $pwaShortName = 'تقنية',
        public bool $storeCartEnabled = true,
        public bool $customerAccountsEnabled = true,
        public string $publicEmail = '',
    ) {}
}
