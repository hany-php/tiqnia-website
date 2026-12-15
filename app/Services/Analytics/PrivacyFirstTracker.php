<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use App\Models\BlogPost;
use App\Models\Page;
use App\Models\Product;
use App\Models\Project;
use App\Models\Service;
use App\Models\YoutubePlaylist;
use App\Models\YoutubeVideo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Privacy-first server-side visitor & conversion analytics collector.
 *
 * Guarantees:
 * - Zero third-party scripts, zero cookies, and zero IP/User-Agent storage in DB.
 * - Daily unique visitor check uses a non-reversible ephemeral daily salted hash in Cache only (`24h` TTL).
 * - Filters out known crawlers, Lighthouse, synthetic prefetch requests, and admin/Livewire/API paths.
 */
final class PrivacyFirstTracker
{
    public const ALLOWED_EVENTS = [
        'whatsapp_click',
        'phone_click',
        'add_to_cart',
        'video_play',
    ];

    private const BOT_PATTERN = '/bot|crawl|spider|slurp|lighthouse|pagespeed|chrome-lighthouse|headless|curl|wget|python-requests|go-http-client|playwright|symfony|guzzle|pingdom|uptimerobot|gtmetrix|facebookexternalhit|whatsapp|telegrambot|twitterbot|linkedinbot|semrush|ahrefs|mj12bot/i';

    public function shouldSkipRequest(Request $request): bool
    {
        if (! in_array(strtoupper($request->method()), ['GET', 'HEAD'], true)) {
            return true;
        }

        if ($request->expectsJson() || $request->hasHeader('X-Livewire') || $request->boolean('preview')) {
            return true;
        }

        $purpose = strtolower((string) ($request->header('Sec-Purpose') ?? $request->header('Purpose') ?? $request->header('X-Purpose') ?? ''));
        if (str_contains($purpose, 'prefetch') || str_contains($purpose, 'preview')) {
            return true;
        }

        $ua = trim((string) $request->userAgent());
        if ($ua === '' || preg_match(self::BOT_PATTERN, $ua) === 1) {
            return true;
        }

        $path = '/'.ltrim($request->getPathInfo(), '/');

        return $this->isNonPublicPath($path);
    }

    public function recordPageVisit(Request $request, int $statusCode): void
    {
        if ($statusCode !== 200 || $this->shouldSkipRequest($request)) {
            return;
        }

        $today = now()->toDateString();
        $path = $this->normalizePath($request->getPathInfo());
        $locale = $path === '/en' || str_starts_with($path, '/en/') ? 'en' : 'ar';
        $deviceType = $this->detectDeviceType((string) $request->userAgent());

        // Ephemeral daily salted hash cached 24h ONLY — never written to SQLite!
        $visitorFingerprint = hash('sha256', $today.'|'.((string) config('app.key')).'|'.((string) $request->ip()).'|'.((string) $request->userAgent()));
        $siteUniqueIncrement = Cache::add("tiqnia.analytics.uv.{$today}.{$visitorFingerprint}", 1, now()->endOfDay()) ? 1 : 0;
        $pageUniqueIncrement = Cache::add("tiqnia.analytics.puv.{$today}.".hash('sha256', $path.'|'.$visitorFingerprint), 1, now()->endOfDay()) ? 1 : 0;

        DB::statement(
            'INSERT INTO analytics_daily_traffic (date, locale, device_type, views_count, unique_visitors_count)
             VALUES (?, ?, ?, 1, ?)
             ON CONFLICT(date, locale, device_type) DO UPDATE SET
                views_count = analytics_daily_traffic.views_count + 1,
                unique_visitors_count = analytics_daily_traffic.unique_visitors_count + excluded.unique_visitors_count',
            [$today, $locale, $deviceType, $siteUniqueIncrement],
        );

        [$entityType, $entityId] = $this->resolveEntity($path);

        DB::statement(
            'INSERT INTO analytics_daily_pages (date, entity_type, entity_id, path, views_count, unique_visitors_count)
             VALUES (?, ?, ?, ?, 1, ?)
             ON CONFLICT(date, path) DO UPDATE SET
                entity_id = COALESCE(analytics_daily_pages.entity_id, excluded.entity_id),
                views_count = analytics_daily_pages.views_count + 1,
                unique_visitors_count = analytics_daily_pages.unique_visitors_count + excluded.unique_visitors_count',
            [$today, $entityType, $entityId, Str::limit($path, 200, ''), $pageUniqueIncrement],
        );

        [$sourceCategory, $sourceHost] = $this->resolveReferrer($request);
        if ($sourceHost !== '') {
            DB::statement(
                'INSERT INTO analytics_daily_referrers (date, source_category, source_host, visits_count)
                 VALUES (?, ?, ?, 1)
                 ON CONFLICT(date, source_host) DO UPDATE SET
                    visits_count = analytics_daily_referrers.visits_count + 1',
                [$today, $sourceCategory, Str::limit($sourceHost, 120, '')],
            );
        }
    }

    public function recordConversionEvent(Request $request, string $eventName, string $locale): bool
    {
        if (! in_array($eventName, self::ALLOWED_EVENTS, true)) {
            return false;
        }

        $ua = trim((string) $request->userAgent());
        if ($ua === '' || preg_match(self::BOT_PATTERN, $ua) === 1) {
            return true;
        }

        $safeLocale = $locale === 'en' ? 'en' : 'ar';
        $today = now()->toDateString();

        DB::statement(
            'INSERT INTO analytics_daily_events (date, event_name, locale, events_count)
             VALUES (?, ?, ?, 1)
             ON CONFLICT(date, event_name, locale) DO UPDATE SET
                events_count = analytics_daily_events.events_count + 1',
            [$today, $eventName, $safeLocale],
        );

        return true;
    }

    private function isNonPublicPath(string $path): bool
    {
        $nonPublicPrefixes = [
            '/admin',
            '/livewire',
            '/api',
            '/analytics',
            '/account',
            '/en/account',
            '/storage',
            '/build',
            '/up',
            '/manifest.webmanifest',
            '/en/manifest.webmanifest',
            '/sw.js',
            '/robots.txt',
            '/sitemap.xml',
            '/offline',
            '/en/offline',
        ];

        foreach ($nonPublicPrefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return true;
            }
        }

        return (bool) preg_match('/\.(css|js|map|png|jpe?g|webp|svg|ico|woff2?|json|xml|txt)$/i', $path);
    }

    private function normalizePath(string $rawPath): string
    {
        $clean = '/'.trim($rawPath, '/');

        return $clean === '/' ? '/' : rtrim($clean, '/');
    }

    private function detectDeviceType(string $userAgent): string
    {
        if (preg_match('/ipad|tablet|playbook|silk|(android(?!.*mobile))/i', $userAgent) === 1) {
            return 'tablet';
        }

        if (preg_match('/mobile|iphone|ipod|android|blackberry|iemobile|opera mini/i', $userAgent) === 1) {
            return 'mobile';
        }

        return 'desktop';
    }

    /**
     * @return array{0: string, 1: ?int}
     */
    private function resolveEntity(string $path): array
    {
        $unlocalized = $path === '/en'
            ? '/'
            : (str_starts_with($path, '/en/') ? substr($path, 3) : $path);

        if ($unlocalized === '/') {
            $id = Cache::remember('tiqnia.analytics.home_id', now()->addHour(), static fn (): ?int => Page::query()->where('is_homepage', true)->value('id'));

            return ['page', is_numeric($id) ? (int) $id : null];
        }

        $segments = array_values(array_filter(explode('/', trim($unlocalized, '/'))));
        $first = $segments[0] ?? '';
        $second = $segments[1] ?? null;
        $third = $segments[2] ?? null;

        if ($first === 'services' && $second !== null) {
            return ['service', $this->cachedSlugId('service', $second, Service::class)];
        }

        if ($first === 'portfolio' && $second !== null) {
            return ['project', $this->cachedSlugId('project', $second, Project::class)];
        }

        if ($first === 'shop' && $second !== null) {
            return ['product', $this->cachedSlugId('product', $second, Product::class)];
        }

        if ($first === 'blog' && $second !== null) {
            return ['blog_post', $this->cachedSlugId('blog_post', $second, BlogPost::class)];
        }

        if ($first === 'videos' && $second === 'playlists' && $third !== null) {
            return ['playlist', $this->cachedSlugId('playlist', $third, YoutubePlaylist::class)];
        }

        if ($first === 'videos' && $second !== null && ! in_array($second, ['channels', 'playlists'], true)) {
            return ['video', $this->cachedSlugId('video', $second, YoutubeVideo::class)];
        }

        if (count($segments) === 1) {
            $pageId = $this->cachedSlugId('page', $first, Page::class);
            if ($pageId !== null || in_array($first, ['services', 'portfolio', 'shop', 'blog', 'videos', 'contact', 'cart', 'checkout'], true)) {
                return ['page', $pageId];
            }
        }

        return ['other', null];
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private function cachedSlugId(string $type, string $slug, string $modelClass): ?int
    {
        $val = Cache::remember(
            "tiqnia.analytics.eid.{$type}.{$slug}",
            now()->addMinutes(30),
            static fn (): ?int => $modelClass::query()->where('slug', $slug)->value('id'),
        );

        return is_numeric($val) ? (int) $val : null;
    }

    /**
     * Extracts ONLY sanitized host + category (`direct`, `search`, `social`, `referral`).
     * Never stores full referrer URLs, paths, or query tokens.
     *
     * @return array{0: string, 1: string}
     */
    private function resolveReferrer(Request $request): array
    {
        $referer = trim((string) $request->headers->get('referer', ''));
        if ($referer === '') {
            return ['direct', 'direct'];
        }

        $parsedHost = strtolower((string) parse_url($referer, PHP_URL_HOST));
        $appHost = strtolower((string) $request->getHost());

        if ($parsedHost === '' || $parsedHost === $appHost || $parsedHost === 'www.'.$appHost || 'www.'.$parsedHost === $appHost) {
            return ['direct', 'direct'];
        }

        $cleanHost = preg_replace('/^www\./', '', $parsedHost) ?? $parsedHost;

        if (preg_match('/(google\.|bing\.com|yahoo\.com|duckduckgo\.com|yandex\.)/i', $cleanHost) === 1) {
            return ['search', $cleanHost];
        }

        if (preg_match('/(facebook\.com|fb\.com|l\.facebook\.com|instagram\.com|l\.instagram\.com|youtube\.com|youtu\.be|tiktok\.com|t\.co|x\.com|twitter\.com|linkedin\.com|wa\.me|whatsapp\.com|t\.me)/i', $cleanHost) === 1) {
            return ['social', $cleanHost];
        }

        return ['referral', $cleanHost];
    }
}
