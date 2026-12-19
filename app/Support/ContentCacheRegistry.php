<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;

final class ContentCacheRegistry
{
    public const CONTENT_VERSION_KEY = 'tiqnia.content.version';

    public const SITEMAP_VERSION_KEY = 'tiqnia.sitemap.version';

    public const SITE_SHELL_PREFIX = 'tiqnia.site_shell.';

    public static function contentVersion(): string
    {
        $raw = Cache::get(self::CONTENT_VERSION_KEY, 1);

        return is_scalar($raw) ? (string) $raw : '1';
    }

    public static function sitemapVersion(): string
    {
        $raw = Cache::get(self::SITEMAP_VERSION_KEY, 1);

        return is_scalar($raw) ? (string) $raw : '1';
    }

    public static function flushAll(): void
    {
        foreach (TiqniaConfig::locales() as $locale) {
            Cache::forget(self::SITE_SHELL_PREFIX.$locale);
        }

        foreach ([self::SITEMAP_VERSION_KEY, self::CONTENT_VERSION_KEY] as $versionKey) {
            $current = Cache::get($versionKey, 1);
            $next = is_numeric($current) ? ((int) $current + 1) : 2;
            Cache::forever($versionKey, $next);
        }
    }
}
