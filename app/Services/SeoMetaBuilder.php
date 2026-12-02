<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\SeoViewModel;
use App\Support\SiteShellViewModel;
use App\Support\TiqniaConfig;

final class SeoMetaBuilder
{
    public const DEFAULT_OG_IMAGE_PATH = '/images/brand/og-default.png';

    public function __construct(
        private readonly JsonLdBuilder $jsonLdBuilder,
    ) {}

    /**
     * @param  list<array<string, mixed>|null>  $jsonLdSchemas
     */
    public function build(
        SiteShellViewModel $shell,
        string $canonicalPath,
        ?string $baseUrl = null,
        ?string $seoTitle = null,
        ?string $pageTitle = null,
        ?string $description = null,
        ?string $ogImagePath = null,
        ?string $ogImageAlt = null,
        string $ogType = 'website',
        bool $noIndex = false,
        array $jsonLdSchemas = [],
        ?string $ogVideoUrl = null,
    ): SeoViewModel {
        $origin = $this->resolveOrigin($baseUrl);
        $neutralPath = $this->stripLocalePrefix($canonicalPath);

        $arPath = $neutralPath;
        $enPath = $neutralPath === '/' ? '/en' : '/en'.$neutralPath;
        $localizedPath = $shell->locale === 'en' ? $enPath : $arPath;

        $resolvedTitle = $this->resolveTitle($shell, $seoTitle, $pageTitle);
        $resolvedDescription = $this->resolveDescription($shell, $description);

        $isCustomImage = is_string($ogImagePath) && trim($ogImagePath) !== '';
        $resolvedOgImage = $isCustomImage
            ? $this->absolutize($origin, trim($ogImagePath))
            : $origin.self::DEFAULT_OG_IMAGE_PATH;

        $encodedScripts = [];
        foreach ($jsonLdSchemas as $schema) {
            if (is_array($schema) && $schema !== []) {
                $encodedScripts[] = $this->jsonLdBuilder->encode($schema);
            }
        }

        $canonicalUrl = $noIndex ? null : $origin.$localizedPath;
        $alternateArUrl = $noIndex ? null : $origin.$arPath;
        $alternateEnUrl = $noIndex ? null : $origin.$enPath;
        $xDefaultUrl = $noIndex ? null : $origin.$arPath;

        return new SeoViewModel(
            title: $resolvedTitle,
            description: $resolvedDescription,
            robots: $noIndex ? 'noindex, nofollow' : 'index, follow',
            canonicalUrl: $canonicalUrl,
            alternateArUrl: $alternateArUrl,
            alternateEnUrl: $alternateEnUrl,
            xDefaultUrl: $xDefaultUrl,
            ogType: $ogType,
            ogSiteName: $shell->companyName,
            ogLocale: $shell->locale === 'en' ? 'en_US' : 'ar_EG',
            ogAlternateLocale: $shell->locale === 'en' ? 'ar_EG' : 'en_US',
            ogUrl: $origin.$localizedPath,
            ogImageUrl: $resolvedOgImage,
            ogImageWidth: $isCustomImage ? null : 1200,
            ogImageHeight: $isCustomImage ? null : 630,
            ogImageAlt: $this->cleanText($ogImageAlt) ?: $resolvedTitle,
            jsonLdScripts: $encodedScripts,
            ogVideoUrl: is_string($ogVideoUrl) && trim($ogVideoUrl) !== '' ? trim($ogVideoUrl) : null,
        );
    }

    public function resolveOrigin(?string $baseUrl = null): string
    {
        if (is_string($baseUrl) && trim($baseUrl) !== '') {
            return rtrim(trim($baseUrl), '/');
        }

        $requestOrigin = request()->getSchemeAndHttpHost();

        if ($requestOrigin !== '') {
            return rtrim($requestOrigin, '/');
        }

        return 'https://'.TiqniaConfig::domain();
    }

    private function resolveTitle(SiteShellViewModel $shell, ?string $seoTitle, ?string $pageTitle): string
    {
        $custom = $this->cleanText($seoTitle);
        if ($custom !== '') {
            return $custom;
        }

        $page = $this->cleanText($pageTitle);
        if ($page !== '') {
            return $page.' | '.$shell->companyName;
        }

        return $shell->companyName.' | '.$shell->tagline;
    }

    private function resolveDescription(SiteShellViewModel $shell, ?string $description): string
    {
        $clean = $this->cleanText($description);

        if ($clean !== '') {
            return $clean;
        }

        return $this->cleanText($shell->tagline) ?: $shell->companyName;
    }

    private function cleanText(?string $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        $stripped = strip_tags($value);

        return trim((string) preg_replace('/\s+/u', ' ', $stripped));
    }

    private function stripLocalePrefix(string $path): string
    {
        $parsedPath = parse_url($path, PHP_URL_PATH);
        $normalized = '/'.ltrim(is_string($parsedPath) && $parsedPath !== '' ? $parsedPath : '/', '/');

        if ($normalized !== '/') {
            $normalized = rtrim($normalized, '/');
        }

        $locales = function_exists('app') && app()->bound('config')
            ? TiqniaConfig::locales()
            : ['ar', 'en'];

        foreach ($locales as $localeCode) {
            if ($normalized === '/'.$localeCode) {
                return '/';
            }

            if (str_starts_with($normalized, '/'.$localeCode.'/')) {
                return substr($normalized, strlen('/'.$localeCode));
            }
        }

        return $normalized;
    }

    private function absolutize(string $origin, string $pathOrUrl): string
    {
        if (str_starts_with($pathOrUrl, 'http://') || str_starts_with($pathOrUrl, 'https://')) {
            return $pathOrUrl;
        }

        return $origin.'/'.ltrim($pathOrUrl, '/');
    }
}
