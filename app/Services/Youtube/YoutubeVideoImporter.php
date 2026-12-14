<?php

declare(strict_types=1);

namespace App\Services\Youtube;

use App\Models\YoutubeChannel;
use App\Models\YoutubeVideo;
use App\Services\Youtube\Data\YoutubeVideoData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Throwable;

final class YoutubeVideoImporter
{
    private const MAX_IMAGE_BYTES = 5_242_880;

    public function __construct(
        private readonly YoutubeUrlParser $urlParser,
        private readonly YoutubeApiClient $apiClient,
    ) {}

    public function findDuplicateVideo(?string $urlOrId, ?int $ignoreVideoId = null): ?YoutubeVideo
    {
        $videoId = $this->urlParser->extractVideoId($urlOrId);
        if ($videoId === null) {
            return null;
        }

        return YoutubeVideo::query()
            ->with('channel')
            ->where('youtube_video_id', $videoId)
            ->when($ignoreVideoId !== null, static fn ($q) => $q->where('id', '!=', $ignoreVideoId))
            ->first();
    }

    public function findDuplicateChannel(?string $urlOrId, ?int $ignoreChannelId = null): ?YoutubeChannel
    {
        $parsed = $this->urlParser->parseChannel($urlOrId);
        if ($parsed === null || $parsed['type'] !== 'id') {
            return null;
        }

        return YoutubeChannel::query()
            ->where('youtube_channel_id', $parsed['value'])
            ->when($ignoreChannelId !== null, static fn ($q) => $q->where('id', '!=', $ignoreChannelId))
            ->first();
    }

    public function duplicateVideoMessage(YoutubeVideo $existing): string
    {
        $locale = app()->getLocale();
        $channelName = $existing->channel?->localizedTitle($locale)
            ?? __('ui.admin_video_standalone_channel');

        return __('ui.admin_video_duplicate_error', [
            'channel' => $channelName,
            'title' => $existing->localizedTitle($locale),
        ]);
    }

    /**
     * @param  list<YoutubeVideoData>  $videos
     * @return array{added: int, skipped: int}
     */
    public function importVideos(array $videos, ?YoutubeChannel $channel = null, bool $publish = true): array
    {
        if ($videos === []) {
            return ['added' => 0, 'skipped' => 0];
        }

        $videoIds = array_values(array_unique(array_map(
            static fn (YoutubeVideoData $dto): string => $dto->videoId,
            $videos,
        )));

        $existingIds = YoutubeVideo::query()
            ->whereIn('youtube_video_id', $videoIds)
            ->pluck('youtube_video_id')
            ->flip()
            ->all();

        $createdVideos = [];
        $skipped = 0;

        DB::transaction(function () use ($videos, $channel, $publish, &$existingIds, &$createdVideos, &$skipped): void {
            $nextSort = (int) YoutubeVideo::query()->max('sort_order');

            foreach ($videos as $dto) {
                if (isset($existingIds[$dto->videoId])) {
                    $skipped++;

                    continue;
                }

                $existingIds[$dto->videoId] = true;
                $nextSort++;

                $slug = $this->uniqueVideoSlug($dto->title, $dto->videoId);

                $video = YoutubeVideo::query()->create([
                    'channel_id' => $channel?->id,
                    'youtube_video_id' => $dto->videoId,
                    'youtube_url' => $this->urlParser->canonicalVideoUrl($dto->videoId),
                    'slug' => $slug,
                    'title' => ['ar' => $dto->title],
                    'description' => $dto->description !== '' ? ['ar' => $dto->description] : ['ar' => ''],
                    'published_at' => $dto->publishedAt,
                    'duration_seconds' => $dto->durationSeconds,
                    'is_short' => $dto->isShort,
                    'is_published' => $publish,
                    'is_featured' => false,
                    'sort_order' => $nextSort,
                    'synced_at' => now(),
                ]);

                $createdVideos[] = ['model' => $video, 'thumbnailUrl' => $dto->thumbnailUrl];
            }

            if ($channel !== null) {
                $channel->forceFill(['last_synced_at' => now()])->save();
            }
        });

        // Download thumbnails outside the SQLite write transaction so network IO never holds DB locks.
        foreach ($createdVideos as $item) {
            $thumbUrl = $item['thumbnailUrl'];
            if (is_string($thumbUrl) && $thumbUrl !== '') {
                $this->downloadImage($item['model'], $thumbUrl, 'thumbnail', $item['model']->youtube_video_id);
            }
        }

        return [
            'added' => count($createdVideos),
            'skipped' => $skipped,
        ];
    }

    public function resyncVideo(YoutubeVideo $video, bool $overwriteText = false): YoutubeVideo
    {
        $dto = $this->apiClient->fetchSingleVideo($video->youtube_video_id);

        if ($overwriteText) {
            $video->setTranslation('title', 'ar', $dto->title);
            $video->setTranslation('description', 'ar', $dto->description);
        }

        $video->published_at = $dto->publishedAt ?? $video->published_at;
        $video->duration_seconds = $dto->durationSeconds ?? $video->duration_seconds;
        $video->is_short = $dto->isShort;
        $video->synced_at = now();
        $video->save();

        if ($dto->thumbnailUrl !== null) {
            $this->downloadImage($video, $dto->thumbnailUrl, 'thumbnail', $video->youtube_video_id);
        }

        return $video->refresh();
    }

    public function downloadImage(HasMedia $model, ?string $url, string $collection, string $filenameBase): bool
    {
        if (! $this->urlParser->isAllowedImageUrl($url)) {
            return false;
        }

        try {
            $response = Http::timeout(10)
                ->connectTimeout(5)
                ->get((string) $url);
        } catch (Throwable) {
            return false;
        }

        if (! $response->successful()) {
            return false;
        }

        $body = $response->body();
        if ($body === '' || strlen($body) > self::MAX_IMAGE_BYTES) {
            return false;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->buffer($body);
        $ext = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => null,
        };

        if ($ext === null) {
            return false;
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'ytimg_');
        if ($tempPath === false) {
            return false;
        }

        try {
            file_put_contents($tempPath, $body);
            $safeName = preg_replace('/[^A-Za-z0-9_-]/', '', $filenameBase) ?: 'media';
            $model->addMedia($tempPath)
                ->usingFileName($safeName.'.'.$ext)
                ->toMediaCollection($collection);

            return true;
        } catch (Throwable) {
            return false;
        } finally {
            if (is_file($tempPath)) {
                @unlink($tempPath);
            }
        }
    }

    public function uniqueVideoSlug(string $title, string $videoId, ?int $ignoreId = null): string
    {
        return $this->buildUniqueSlug(
            YoutubeVideo::class,
            $title,
            'video-'.strtolower($videoId),
            120,
            $ignoreId,
        );
    }

    public function uniqueChannelSlug(string $title, string $channelId, ?int $ignoreId = null): string
    {
        return $this->buildUniqueSlug(
            YoutubeChannel::class,
            $title,
            strtolower($channelId),
            100,
            $ignoreId,
        );
    }

    /**
     * @param  class-string<YoutubeVideo|YoutubeChannel>  $modelClass
     */
    private function buildUniqueSlug(
        string $modelClass,
        string $source,
        string $fallback,
        int $maxLength,
        ?int $ignoreId = null,
    ): string {
        $base = Str::slug($source);
        if ($base === '') {
            $base = Str::slug($fallback) ?: 'item';
        }

        $base = substr($base, 0, $maxLength);
        $candidate = $base;
        $suffix = 2;

        while (
            in_array($candidate, ['channels', 'playlists'], true)
            || $modelClass::query()
                ->where('slug', $candidate)
                ->when($ignoreId !== null, static fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $tag = '-'.$suffix;
            $candidate = substr($base, 0, $maxLength - strlen($tag)).$tag;
            $suffix++;
        }

        return $candidate;
    }
}
