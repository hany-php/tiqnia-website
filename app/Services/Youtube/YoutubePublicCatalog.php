<?php

declare(strict_types=1);

namespace App\Services\Youtube;

use App\Models\YoutubeChannel;
use App\Models\YoutubePlaylist;
use App\Models\YoutubeVideo;
use App\Services\SeoMetaBuilder;
use Illuminate\Support\Str;

final class YoutubePublicCatalog
{
    /**
     * @return array{
     *     id: int,
     *     slug: string,
     *     youtubeVideoId: string,
     *     title: string,
     *     description: string,
     *     descriptionExcerpt: string,
     *     descriptionHtml: string,
     *     seoTitle: string,
     *     seoDescription: string,
     *     thumbnailUrl: string,
     *     thumbnailHeroUrl: string,
     *     embedUrl: string,
     *     watchUrl: string,
     *     url: string,
     *     publishedAtIso: ?string,
     *     publishedAtHuman: ?string,
     *     durationSeconds: ?int,
     *     durationFormatted: ?string,
     *     isoDuration: ?string,
     *     isShort: bool,
     *     channelId: ?int,
     *     channelTitle: string,
     *     channelSlug: ?string,
     *     channelUrl: ?string,
     *     channelAvatarUrl: ?string,
     * }
     */
    public function videoDto(YoutubeVideo $video, string $locale): array
    {
        $title = $video->localizedTitle($locale);
        $description = trim((string) $video->getTranslation('description', $locale, true));
        $seoTitle = trim((string) $video->getTranslation('seo_title', $locale, true));
        $rawSeoDesc = trim((string) $video->getTranslation('seo_description', $locale, true));

        $excerpt = $description !== '' ? Str::limit(preg_replace('/\s+/', ' ', $description) ?? $description, 160) : '';
        $resolvedSeoDesc = $rawSeoDesc !== '' ? $rawSeoDesc : ($excerpt !== '' ? $excerpt : $title);

        $cardThumb = $video->thumbnailUrl('card') ?? SeoMetaBuilder::DEFAULT_OG_IMAGE_PATH;
        $heroThumb = $video->thumbnailUrl('hero') ?? $video->thumbnailUrl('card') ?? SeoMetaBuilder::DEFAULT_OG_IMAGE_PATH;

        $channel = $video->channel;
        $channelPublished = $channel instanceof YoutubeChannel && $channel->is_published;

        return [
            'id' => $video->id,
            'slug' => $video->slug,
            'youtubeVideoId' => $video->youtube_video_id,
            'title' => $title,
            'description' => $description,
            'descriptionExcerpt' => $excerpt,
            'descriptionHtml' => $this->formatSafeDescriptionHtml($description),
            'seoTitle' => $seoTitle,
            'seoDescription' => $resolvedSeoDesc,
            'thumbnailUrl' => $cardThumb,
            'thumbnailHeroUrl' => $heroThumb,
            'embedUrl' => $video->youtubeEmbedUrl(),
            'watchUrl' => $video->youtubeWatchUrl(),
            'url' => $video->publicUrl($locale),
            'publishedAtIso' => $video->published_at?->toIso8601String(),
            'publishedAtHuman' => $video->published_at?->format('Y-m-d'),
            'durationSeconds' => $video->duration_seconds,
            'durationFormatted' => $video->formattedDuration(),
            'isoDuration' => $video->isoDuration(),
            'isShort' => $video->is_short,
            'channelId' => $channelPublished ? $channel->id : null,
            'channelTitle' => $channelPublished ? $channel->localizedTitle($locale) : '',
            'channelSlug' => $channelPublished ? $channel->slug : null,
            'channelUrl' => $channelPublished ? $channel->publicUrl($locale) : null,
            'channelAvatarUrl' => $channelPublished ? $channel->avatarUrl('thumb') : null,
        ];
    }

    /**
     * @return array{
     *     id: int,
     *     slug: string,
     *     youtubeChannelId: string,
     *     handle: ?string,
     *     title: string,
     *     description: string,
     *     seoTitle: string,
     *     seoDescription: string,
     *     url: string,
     *     youtubeUrl: string,
     *     avatarUrl: ?string,
     *     bannerUrl: ?string,
     *     subscriberCount: ?int,
     *     videosCount: int,
     * }
     */
    public function channelDto(YoutubeChannel $channel, string $locale, ?int $publishedVideosCount = null): array
    {
        $title = $channel->localizedTitle($locale);
        $description = trim((string) $channel->getTranslation('description', $locale, true));
        $seoTitle = trim((string) $channel->getTranslation('seo_title', $locale, true));
        $rawSeoDesc = trim((string) $channel->getTranslation('seo_description', $locale, true));
        $excerpt = $description !== '' ? Str::limit(preg_replace('/\s+/', ' ', $description) ?? $description, 160) : '';

        $countAttr = $channel->getAttribute('published_videos_count');
        $resolvedCount = $publishedVideosCount
            ?? (is_numeric($countAttr) ? (int) $countAttr : 0);

        return [
            'id' => $channel->id,
            'slug' => $channel->slug,
            'youtubeChannelId' => $channel->youtube_channel_id,
            'handle' => $channel->handle,
            'title' => $title,
            'description' => $description,
            'seoTitle' => $seoTitle,
            'seoDescription' => $rawSeoDesc !== '' ? $rawSeoDesc : ($excerpt !== '' ? $excerpt : $title),
            'url' => $channel->publicUrl($locale),
            'youtubeUrl' => $channel->url,
            'avatarUrl' => $channel->avatarUrl('card'),
            'bannerUrl' => $channel->bannerUrl('banner'),
            'subscriberCount' => $channel->subscriber_count,
            'videosCount' => $resolvedCount,
        ];
    }

    /**
     * @return array{
     *     id: int,
     *     slug: string,
     *     title: string,
     *     description: string,
     *     descriptionExcerpt: string,
     *     seoTitle: string,
     *     seoDescription: string,
     *     url: string,
     *     coverUrl: string,
     *     coverHeroUrl: string,
     *     videosCount: int,
     *     totalDurationSeconds: int,
     *     totalDurationFormatted: ?string,
     * }
     */
    public function playlistDto(
        YoutubePlaylist $playlist,
        string $locale,
        ?int $publishedVideosCount = null,
        ?string $fallbackThumbUrl = null,
        ?int $totalDurationSeconds = null,
    ): array {
        $title = $playlist->localizedTitle($locale);
        $description = trim((string) $playlist->getTranslation('description', $locale, true));
        $seoTitle = trim((string) $playlist->getTranslation('seo_title', $locale, true));
        $rawSeoDesc = trim((string) $playlist->getTranslation('seo_description', $locale, true));
        $excerpt = $description !== '' ? Str::limit(preg_replace('/\s+/', ' ', $description) ?? $description, 160) : '';

        $countAttr = $playlist->getAttribute('published_videos_count');
        $resolvedCount = $publishedVideosCount
            ?? (is_numeric($countAttr) ? (int) $countAttr : 0);

        $coverCard = $playlist->coverUrl('card')
            ?? $fallbackThumbUrl
            ?? SeoMetaBuilder::DEFAULT_OG_IMAGE_PATH;
        $coverHero = $playlist->coverUrl('hero')
            ?? $playlist->coverUrl('card')
            ?? $fallbackThumbUrl
            ?? SeoMetaBuilder::DEFAULT_OG_IMAGE_PATH;

        $durationSec = max(0, $totalDurationSeconds ?? 0);

        return [
            'id' => $playlist->id,
            'slug' => $playlist->slug,
            'title' => $title,
            'description' => $description,
            'descriptionExcerpt' => $excerpt,
            'seoTitle' => $seoTitle,
            'seoDescription' => $rawSeoDesc !== '' ? $rawSeoDesc : ($excerpt !== '' ? $excerpt : $title),
            'url' => $playlist->publicUrl($locale),
            'coverUrl' => $coverCard,
            'coverHeroUrl' => $coverHero,
            'videosCount' => $resolvedCount,
            'totalDurationSeconds' => $durationSec,
            'totalDurationFormatted' => $this->formatDurationSeconds($durationSec),
        ];
    }

    public function formatDurationSeconds(?int $seconds): ?string
    {
        if ($seconds === null || $seconds <= 0) {
            return null;
        }

        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        if ($hours > 0) {
            return sprintf('%d:%02d:%02d', $hours, $minutes, $secs);
        }

        return sprintf('%d:%02d', $minutes, $secs);
    }

    /**
     * Escapes all HTML first, then turns http/https URLs into safe external links.
     */
    public function formatSafeDescriptionHtml(string $description): string
    {
        if (trim($description) === '') {
            return '';
        }

        $escaped = e($description);
        $linked = preg_replace_callback(
            '/(https?:\/\/[^\s<>"\']+)/i',
            static function (array $matches): string {
                $rawUrl = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (filter_var($rawUrl, FILTER_VALIDATE_URL) === false) {
                    return $matches[1];
                }

                $safeHref = e($rawUrl);

                return '<a href="'.$safeHref.'" target="_blank" rel="nofollow noopener ugc" class="text-[var(--color-primary)] underline break-all hover:opacity-80">'.$matches[1].'</a>';
            },
            $escaped,
        );

        return nl2br($linked ?? $escaped, false);
    }
}
