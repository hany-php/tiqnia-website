<?php

declare(strict_types=1);

namespace App\Services\Youtube;

use App\Services\Youtube\Data\YoutubeChannelData;
use App\Services\Youtube\Data\YoutubeChannelVideosResult;
use App\Services\Youtube\Data\YoutubeVideoData;
use App\Settings\VideoSettings;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

final class YoutubeApiClient
{
    private const API_BASE = 'https://www.googleapis.com/youtube/v3';

    private const RSS_URL = 'https://www.youtube.com/feeds/videos.xml';

    private const OEMBED_URL = 'https://www.youtube.com/oembed';

    private const MAX_PAGES = 50;

    private const CACHE_TTL_MINUTES = 30;

    public function __construct(
        private readonly VideoSettings $settings,
        private readonly YoutubeUrlParser $urlParser,
        private readonly YoutubeRssParser $rssParser,
    ) {}

    /**
     * @return array{ok: bool, mode: 'api'|'rss', message: string}
     */
    public function testConnection(?string $overrideKey = null): array
    {
        $apiKey = $this->resolveApiKey($overrideKey);

        if ($apiKey === '') {
            return [
                'ok' => true,
                'mode' => 'rss',
                'message' => __('ui.admin_youtube_test_rss_only'),
            ];
        }

        try {
            $response = Http::timeout(10)
                ->connectTimeout(5)
                ->acceptJson()
                ->get(self::API_BASE.'/channels', [
                    'part' => 'id',
                    'id' => 'UC_x5XG1OV2P6uZZ5FSM9Ttw',
                    'key' => $apiKey,
                ]);
        } catch (Throwable) {
            return [
                'ok' => false,
                'mode' => 'api',
                'message' => __('ui.youtube_error_network'),
            ];
        }

        if ($response->successful()) {
            return [
                'ok' => true,
                'mode' => 'api',
                'message' => __('ui.admin_youtube_test_ok'),
            ];
        }

        return [
            'ok' => false,
            'mode' => 'api',
            'message' => $this->mapErrorResponse($response)->getMessage(),
        ];
    }

    public function fetchChannel(string $urlOrInput): YoutubeChannelData
    {
        $parsed = $this->urlParser->parseChannel($urlOrInput);

        if ($parsed === null) {
            throw YoutubeApiException::invalidUrl();
        }

        $apiKey = $this->resolveApiKey();

        if ($apiKey === '') {
            if ($parsed['type'] !== 'id') {
                throw YoutubeApiException::missingApiKeyForHandle();
            }

            return $this->fetchRssFeed($parsed['value'])['channel'];
        }

        $item = $this->resolveChannelItemViaApi($parsed['type'], $parsed['value'], $apiKey);

        if ($item === null) {
            throw YoutubeApiException::notFound();
        }

        return $this->hydrateChannelFromApiItem($item);
    }

    public function fetchChannelVideos(
        string $channelId,
        ?string $uploadsPlaylistId = null,
        bool $forceRefresh = false,
    ): YoutubeChannelVideosResult {
        if (! $this->urlParser->isValidChannelId($channelId)) {
            throw YoutubeApiException::invalidUrl();
        }

        $apiKey = $this->resolveApiKey();
        $mode = $apiKey !== '' ? 'api' : 'rss';
        $cacheKey = 'youtube.channel_videos.'.$channelId.'.'.$mode;

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        /** @var YoutubeChannelVideosResult $result */
        $result = Cache::remember(
            $cacheKey,
            now()->addMinutes(self::CACHE_TTL_MINUTES),
            function () use ($channelId, $uploadsPlaylistId, $apiKey): YoutubeChannelVideosResult {
                if ($apiKey === '') {
                    $rss = $this->fetchRssFeed($channelId);

                    return new YoutubeChannelVideosResult(
                        channelId: $channelId,
                        videos: $rss['videos'],
                        source: 'rss',
                        truncated: true,
                    );
                }

                return $this->fetchAllChannelVideosViaApi($channelId, $uploadsPlaylistId, $apiKey);
            },
        );

        return $result;
    }

    public function forgetChannelCache(string $channelId): void
    {
        Cache::forget('youtube.channel_videos.'.$channelId.'.api');
        Cache::forget('youtube.channel_videos.'.$channelId.'.rss');
    }

    /**
     * Fetches only the most recent page of channel uploads (1 API unit or RSS fallback)
     * for lightweight scheduled discovery checks.
     */
    public function fetchLatestChannelVideos(
        string $channelId,
        ?string $uploadsPlaylistId = null,
    ): YoutubeChannelVideosResult {
        if (! $this->urlParser->isValidChannelId($channelId)) {
            throw YoutubeApiException::invalidUrl();
        }

        $apiKey = $this->resolveApiKey();
        if ($apiKey === '') {
            $rss = $this->fetchRssFeed($channelId);

            return new YoutubeChannelVideosResult(
                channelId: $channelId,
                videos: $rss['videos'],
                source: 'rss',
                truncated: true,
            );
        }

        return $this->fetchAllChannelVideosViaApi($channelId, $uploadsPlaylistId, $apiKey, 1);
    }

    public function fetchSingleVideo(string $urlOrId): YoutubeVideoData
    {
        $videoId = $this->urlParser->extractVideoId($urlOrId);

        if ($videoId === null) {
            throw YoutubeApiException::invalidUrl();
        }

        $apiKey = $this->resolveApiKey();

        if ($apiKey === '') {
            return $this->fetchSingleVideoViaOembed($videoId);
        }

        $items = $this->fetchVideosBatchViaApi([$videoId], $apiKey);

        if ($items === []) {
            throw YoutubeApiException::notFound();
        }

        return $items[0];
    }

    public function parseIsoDuration(?string $iso): ?int
    {
        if ($iso === null || trim($iso) === '') {
            return null;
        }

        if (preg_match('/^P(?:(\d+)D)?T?(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?$/i', trim($iso), $matches) !== 1) {
            return null;
        }

        $days = (int) ($matches[1] ?? 0);
        $hours = (int) ($matches[2] ?? 0);
        $minutes = (int) ($matches[3] ?? 0);
        $seconds = (int) ($matches[4] ?? 0);

        $total = ($days * 86400) + ($hours * 3600) + ($minutes * 60) + $seconds;

        return $total >= 0 ? $total : null;
    }

    private function resolveApiKey(?string $overrideKey = null): string
    {
        $raw = $overrideKey !== null ? $overrideKey : $this->settings->youtube_api_key;

        return trim($raw);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveChannelItemViaApi(string $type, string $value, string $apiKey): ?array
    {
        $query = [
            'part' => 'snippet,contentDetails,statistics,brandingSettings',
            'key' => $apiKey,
        ];

        if ($type === 'id') {
            $query['id'] = $value;
        } elseif ($type === 'handle') {
            $query['forHandle'] = $value;
        } elseif ($type === 'username') {
            $query['forUsername'] = $value;
        } else {
            // Try modern @handle first, then search API for legacy /c/ names.
            $query['forHandle'] = '@'.$value;
        }

        $data = $this->getApiJson('/channels', $query);
        /** @var list<array<string, mixed>> $items */
        $items = is_array($data['items'] ?? null) ? $data['items'] : [];

        if ($items !== []) {
            return $items[0];
        }

        if ($type !== 'custom') {
            return null;
        }

        $search = $this->getApiJson('/search', [
            'part' => 'snippet',
            'type' => 'channel',
            'maxResults' => 1,
            'q' => $value,
            'key' => $apiKey,
        ]);

        /** @var list<array<string, mixed>> $searchItems */
        $searchItems = is_array($search['items'] ?? null) ? $search['items'] : [];
        $resolvedId = (string) ($searchItems[0]['snippet']['channelId'] ?? $searchItems[0]['id']['channelId'] ?? '');

        if (! $this->urlParser->isValidChannelId($resolvedId)) {
            return null;
        }

        return $this->resolveChannelItemViaApi('id', $resolvedId, $apiKey);
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function hydrateChannelFromApiItem(array $item): YoutubeChannelData
    {
        $channelId = trim((string) ($item['id'] ?? ''));
        if (! $this->urlParser->isValidChannelId($channelId)) {
            throw YoutubeApiException::notFound();
        }

        /** @var array<string, mixed> $snippet */
        $snippet = is_array($item['snippet'] ?? null) ? $item['snippet'] : [];
        /** @var array<string, mixed> $contentDetails */
        $contentDetails = is_array($item['contentDetails'] ?? null) ? $item['contentDetails'] : [];
        /** @var array<string, mixed> $statistics */
        $statistics = is_array($item['statistics'] ?? null) ? $item['statistics'] : [];
        /** @var array<string, mixed> $branding */
        $branding = is_array($item['brandingSettings'] ?? null) ? $item['brandingSettings'] : [];

        $customUrl = trim((string) ($snippet['customUrl'] ?? ''));
        $handle = str_starts_with($customUrl, '@') && $this->urlParser->isValidHandle($customUrl)
            ? $customUrl
            : null;

        /** @var array<string, mixed> $thumbnails */
        $thumbnails = is_array($snippet['thumbnails'] ?? null) ? $snippet['thumbnails'] : [];
        $avatarUrl = $this->pickBestThumbnailUrl($thumbnails);

        $rawBanner = trim((string) ($branding['image']['bannerExternalUrl'] ?? ''));
        $bannerUrl = $this->urlParser->isAllowedImageUrl($rawBanner) ? $rawBanner : null;

        $uploadsId = trim((string) ($contentDetails['relatedPlaylists']['uploads'] ?? ''));
        $subscriberCount = isset($statistics['subscriberCount']) && is_numeric($statistics['subscriberCount'])
            ? (int) $statistics['subscriberCount']
            : null;
        $videoCount = isset($statistics['videoCount']) && is_numeric($statistics['videoCount'])
            ? (int) $statistics['videoCount']
            : null;

        $title = trim((string) ($snippet['title'] ?? ''));

        return new YoutubeChannelData(
            channelId: $channelId,
            title: $title !== '' ? $title : $channelId,
            description: trim((string) ($snippet['description'] ?? '')),
            handle: $handle,
            url: $this->urlParser->canonicalChannelUrl($channelId, $handle),
            avatarUrl: $avatarUrl,
            bannerUrl: $bannerUrl,
            uploadsPlaylistId: $uploadsId !== '' ? $uploadsId : null,
            subscriberCount: $subscriberCount,
            videoCount: $videoCount,
        );
    }

    private function fetchAllChannelVideosViaApi(
        string $channelId,
        ?string $uploadsPlaylistId,
        string $apiKey,
        int $maxPages = self::MAX_PAGES,
    ): YoutubeChannelVideosResult {
        $playlistId = trim((string) $uploadsPlaylistId);

        if ($playlistId === '') {
            $channelItem = $this->resolveChannelItemViaApi('id', $channelId, $apiKey);
            if ($channelItem === null) {
                throw YoutubeApiException::notFound();
            }
            $playlistId = (string) ($this->hydrateChannelFromApiItem($channelItem)->uploadsPlaylistId ?? '');
        }

        if ($playlistId === '') {
            return new YoutubeChannelVideosResult(
                channelId: $channelId,
                videos: [],
                source: 'api',
                truncated: false,
            );
        }

        $videoIds = [];
        $pageToken = null;
        $truncated = false;

        $pageLimit = max(1, min(self::MAX_PAGES, $maxPages));

        for ($page = 0; $page < $pageLimit; $page++) {
            $params = [
                'part' => 'contentDetails',
                'playlistId' => $playlistId,
                'maxResults' => 50,
                'key' => $apiKey,
            ];

            if ($pageToken !== null) {
                $params['pageToken'] = $pageToken;
            }

            $response = $this->getApiJson('/playlistItems', $params);
            /** @var list<array<string, mixed>> $items */
            $items = is_array($response['items'] ?? null) ? $response['items'] : [];

            foreach ($items as $item) {
                $vid = trim((string) ($item['contentDetails']['videoId'] ?? ''));
                if ($this->urlParser->isValidVideoId($vid) && ! isset($videoIds[$vid])) {
                    $videoIds[$vid] = $vid;
                }
            }

            $next = is_string($response['nextPageToken'] ?? null) ? trim($response['nextPageToken']) : '';
            if ($next === '') {
                $pageToken = null;
                break;
            }

            $pageToken = $next;
            if ($page === $pageLimit - 1) {
                $truncated = true;
            }
        }

        $videos = [];
        foreach (array_chunk(array_values($videoIds), 50) as $chunk) {
            foreach ($this->fetchVideosBatchViaApi($chunk, $apiKey) as $video) {
                $videos[] = $video;
            }
        }

        return new YoutubeChannelVideosResult(
            channelId: $channelId,
            videos: $videos,
            source: 'api',
            truncated: $truncated,
        );
    }

    /**
     * @param  list<string>  $videoIds
     * @return list<YoutubeVideoData>
     */
    private function fetchVideosBatchViaApi(array $videoIds, string $apiKey): array
    {
        if ($videoIds === []) {
            return [];
        }

        $data = $this->getApiJson('/videos', [
            'part' => 'snippet,contentDetails',
            'id' => implode(',', $videoIds),
            'key' => $apiKey,
        ]);

        /** @var list<array<string, mixed>> $items */
        $items = is_array($data['items'] ?? null) ? $data['items'] : [];
        $videos = [];

        foreach ($items as $item) {
            $videoId = trim((string) ($item['id'] ?? ''));
            if (! $this->urlParser->isValidVideoId($videoId)) {
                continue;
            }

            /** @var array<string, mixed> $snippet */
            $snippet = is_array($item['snippet'] ?? null) ? $item['snippet'] : [];
            /** @var array<string, mixed> $contentDetails */
            $contentDetails = is_array($item['contentDetails'] ?? null) ? $item['contentDetails'] : [];
            /** @var array<string, mixed> $thumbnails */
            $thumbnails = is_array($snippet['thumbnails'] ?? null) ? $snippet['thumbnails'] : [];

            $channelId = trim((string) ($snippet['channelId'] ?? ''));
            $title = trim((string) ($snippet['title'] ?? ''));
            $description = trim((string) ($snippet['description'] ?? ''));
            $duration = $this->parseIsoDuration(is_string($contentDetails['duration'] ?? null) ? $contentDetails['duration'] : null);
            $publishedAt = $this->parseDate(is_string($snippet['publishedAt'] ?? null) ? $snippet['publishedAt'] : '');

            $isShort = $duration !== null
                && $duration > 0
                && ($duration <= 60 || ($duration <= 180 && str_contains(strtolower($title.' '.$description), '#short')));

            $videos[] = new YoutubeVideoData(
                videoId: $videoId,
                channelId: $this->urlParser->isValidChannelId($channelId) ? $channelId : null,
                title: $title !== '' ? $title : $videoId,
                description: $description,
                thumbnailUrl: $this->pickBestThumbnailUrl($thumbnails) ?? 'https://i.ytimg.com/vi/'.$videoId.'/hqdefault.jpg',
                publishedAt: $publishedAt,
                durationSeconds: $duration,
                isShort: $isShort,
            );
        }

        return $videos;
    }

    /**
     * @return array{channel: YoutubeChannelData, videos: list<YoutubeVideoData>}
     */
    private function fetchRssFeed(string $channelId): array
    {
        try {
            $response = Http::timeout(12)
                ->connectTimeout(5)
                ->get(self::RSS_URL, ['channel_id' => $channelId]);
        } catch (Throwable) {
            throw YoutubeApiException::networkError();
        }

        if ($response->status() === 404) {
            throw YoutubeApiException::notFound();
        }

        if (! $response->successful()) {
            throw YoutubeApiException::networkError();
        }

        return $this->rssParser->parse($response->body(), $channelId);
    }

    private function fetchSingleVideoViaOembed(string $videoId): YoutubeVideoData
    {
        try {
            $response = Http::timeout(10)
                ->connectTimeout(5)
                ->acceptJson()
                ->get(self::OEMBED_URL, [
                    'url' => $this->urlParser->canonicalVideoUrl($videoId),
                    'format' => 'json',
                ]);
        } catch (Throwable) {
            throw YoutubeApiException::networkError();
        }

        if ($response->status() === 404 || $response->status() === 401) {
            throw YoutubeApiException::notFound();
        }

        if (! $response->successful()) {
            throw YoutubeApiException::networkError();
        }

        $json = $response->json();
        if (! is_array($json)) {
            throw YoutubeApiException::notFound();
        }

        $title = trim((string) ($json['title'] ?? ''));
        $rawThumb = trim((string) ($json['thumbnail_url'] ?? ''));
        $thumbUrl = $this->urlParser->isAllowedImageUrl($rawThumb)
            ? $rawThumb
            : 'https://i.ytimg.com/vi/'.$videoId.'/hqdefault.jpg';

        return new YoutubeVideoData(
            videoId: $videoId,
            channelId: null,
            title: $title !== '' ? $title : $videoId,
            description: '',
            thumbnailUrl: $thumbUrl,
            publishedAt: null,
            durationSeconds: null,
            isShort: false,
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function getApiJson(string $endpoint, array $query): array
    {
        try {
            $response = Http::timeout(12)
                ->connectTimeout(5)
                ->acceptJson()
                ->get(self::API_BASE.$endpoint, $query);
        } catch (Throwable) {
            throw YoutubeApiException::networkError();
        }

        if (! $response->successful()) {
            throw $this->mapErrorResponse($response);
        }

        $decoded = $response->json();

        return is_array($decoded) ? $decoded : [];
    }

    private function mapErrorResponse(Response $response): YoutubeApiException
    {
        $json = $response->json();
        $reason = '';

        if (is_array($json) && is_array($json['error']['errors'][0] ?? null)) {
            $reason = strtolower((string) ($json['error']['errors'][0]['reason'] ?? ''));
        }

        if (in_array($reason, ['quotaexceeded', 'dailylimitexceeded'], true)) {
            return YoutubeApiException::quotaExceeded();
        }

        if (in_array($reason, ['keyinvalid', 'accessnotconfigured', 'forbidden'], true) || $response->status() === 400) {
            return YoutubeApiException::invalidApiKey();
        }

        if ($response->status() === 404) {
            return YoutubeApiException::notFound();
        }

        return YoutubeApiException::networkError();
    }

    /**
     * @param  array<string, mixed>  $thumbnails
     */
    private function pickBestThumbnailUrl(array $thumbnails): ?string
    {
        foreach (['maxres', 'standard', 'high', 'medium', 'default'] as $size) {
            $url = trim((string) ($thumbnails[$size]['url'] ?? ''));
            if ($this->urlParser->isAllowedImageUrl($url)) {
                return $url;
            }
        }

        return null;
    }

    private function parseDate(string $raw): ?CarbonImmutable
    {
        if ($raw === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($raw);
        } catch (Throwable) {
            return null;
        }
    }
}
