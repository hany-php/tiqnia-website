<?php

declare(strict_types=1);

namespace App\Services\Youtube;

use App\Enums\YoutubeDiscoveryStatus;
use App\Models\YoutubeChannel;
use App\Models\YoutubeDiscoveredVideo;
use App\Models\YoutubeVideo;
use App\Services\Youtube\Data\YoutubeVideoData;
use App\Settings\VideoSettings;
use App\Support\SafeLogContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class YoutubeDiscoveryService
{
    public function __construct(
        private readonly YoutubeApiClient $apiClient,
        private readonly YoutubeVideoImporter $importer,
        private readonly VideoSettings $settings,
    ) {}

    /**
     * Checks all published channels for newly uploaded videos and queues them as pending
     * without ever auto-publishing or auto-importing unreviewed content.
     *
     * @return array{
     *     skippedDisabled: bool,
     *     channelsChecked: int,
     *     newFound: int,
     *     skippedExisting: int,
     *     skippedShorts: int,
     *     errors: list<string>,
     * }
     */
    public function discoverAllChannels(bool $force = false): array
    {
        if (! $force && ! $this->settings->auto_sync_enabled) {
            return [
                'skippedDisabled' => true,
                'channelsChecked' => 0,
                'newFound' => 0,
                'skippedExisting' => 0,
                'skippedShorts' => 0,
                'errors' => [],
            ];
        }

        if (! Schema::hasTable('youtube_channels') || ! Schema::hasTable('youtube_discovered_videos')) {
            return [
                'skippedDisabled' => false,
                'channelsChecked' => 0,
                'newFound' => 0,
                'skippedExisting' => 0,
                'skippedShorts' => 0,
                'errors' => [],
            ];
        }

        $channels = YoutubeChannel::query()->published()->ordered()->get();
        $includeShorts = $this->settings->auto_sync_include_shorts;

        $existingVideoIds = YoutubeVideo::query()
            ->pluck('youtube_video_id')
            ->flip()
            ->all();

        $knownDiscoveryIds = YoutubeDiscoveredVideo::query()
            ->pluck('youtube_video_id')
            ->flip()
            ->all();

        $channelsChecked = 0;
        $newFound = 0;
        $skippedExisting = 0;
        $skippedShorts = 0;
        $errors = [];

        foreach ($channels as $channel) {
            try {
                $result = $this->apiClient->fetchLatestChannelVideos(
                    $channel->youtube_channel_id,
                    $channel->uploads_playlist_id,
                );
                $channelsChecked++;

                foreach ($result->videos as $dto) {
                    if (! $includeShorts && $dto->isShort) {
                        $skippedShorts++;

                        continue;
                    }

                    if (isset($existingVideoIds[$dto->videoId]) || isset($knownDiscoveryIds[$dto->videoId])) {
                        $skippedExisting++;

                        continue;
                    }

                    YoutubeDiscoveredVideo::query()->create([
                        'channel_id' => $channel->id,
                        'youtube_video_id' => $dto->videoId,
                        'title' => mb_substr($dto->title, 0, 255),
                        'description' => $dto->description !== '' ? $dto->description : null,
                        'thumbnail_url' => $dto->thumbnailUrl,
                        'published_at' => $dto->publishedAt,
                        'duration_seconds' => $dto->durationSeconds,
                        'is_short' => $dto->isShort,
                        'status' => YoutubeDiscoveryStatus::Pending,
                        'discovered_at' => now(),
                    ]);

                    $knownDiscoveryIds[$dto->videoId] = true;
                    $newFound++;
                }
            } catch (YoutubeApiException $exception) {
                $errors[] = $channel->localizedTitle(app()->getLocale()).': '.$exception->getMessage();
            } catch (Throwable $exception) {
                Log::warning('YouTube channel auto-discovery failed.', SafeLogContext::exception($exception, [
                    'channel_id' => $channel->id,
                ]));
                $errors[] = $channel->localizedTitle(app()->getLocale()).': '.__('ui.youtube_error_network');
            }
        }

        $summary = [
            'channelsChecked' => $channelsChecked,
            'newFound' => $newFound,
            'skippedExisting' => $skippedExisting,
            'skippedShorts' => $skippedShorts,
            'errorsCount' => count($errors),
        ];

        $this->settings->last_auto_sync_at = now()->toIso8601String();
        $this->settings->last_auto_sync_summary = $summary;
        $this->settings->save();

        return [
            'skippedDisabled' => false,
            'channelsChecked' => $channelsChecked,
            'newFound' => $newFound,
            'skippedExisting' => $skippedExisting,
            'skippedShorts' => $skippedShorts,
            'errors' => $errors,
        ];
    }

    public function pendingCount(): int
    {
        if (! Schema::hasTable('youtube_discovered_videos')) {
            return 0;
        }

        return YoutubeDiscoveredVideo::query()
            ->pending()
            ->whereHas('channel')
            ->count();
    }

    /**
     * Imports selected discovered videos through the standard duplicate-safe importer.
     *
     * @param  list<int>  $discoveryIds
     * @return array{added: int, skipped: int}
     */
    public function importDiscoveries(array $discoveryIds, bool $publish = true): array
    {
        $ids = array_values(array_unique(array_filter($discoveryIds, static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return ['added' => 0, 'skipped' => 0];
        }

        $records = YoutubeDiscoveredVideo::query()
            ->with('channel')
            ->whereIn('id', $ids)
            ->get();

        $groupedByChannel = [];
        foreach ($records as $record) {
            $channelKey = $record->channel_id;
            $groupedByChannel[$channelKey]['channel'] = $record->channel;
            $groupedByChannel[$channelKey]['records'][] = $record;
        }

        $totalAdded = 0;
        $totalSkipped = 0;

        foreach ($groupedByChannel as $group) {
            /** @var YoutubeChannel|null $channel */
            $channel = $group['channel'];
            /** @var list<YoutubeDiscoveredVideo> $groupRecords */
            $groupRecords = $group['records'];

            $dtos = [];
            foreach ($groupRecords as $rec) {
                $dtos[] = new YoutubeVideoData(
                    videoId: $rec->youtube_video_id,
                    channelId: $channel?->youtube_channel_id,
                    title: $rec->title,
                    description: (string) ($rec->description ?? ''),
                    thumbnailUrl: $rec->thumbnail_url,
                    publishedAt: $rec->published_at !== null
                        ? CarbonImmutable::instance($rec->published_at)
                        : null,
                    durationSeconds: $rec->duration_seconds,
                    isShort: $rec->is_short,
                );
            }

            $result = $this->importer->importVideos($dtos, $channel, $publish);
            $totalAdded += $result['added'];
            $totalSkipped += $result['skipped'];

            YoutubeDiscoveredVideo::query()
                ->whereIn('id', array_map(static fn (YoutubeDiscoveredVideo $r): int => $r->id, $groupRecords))
                ->update(['status' => YoutubeDiscoveryStatus::Imported->value]);
        }

        return [
            'added' => $totalAdded,
            'skipped' => $totalSkipped,
        ];
    }

    /**
     * @param  list<int>  $discoveryIds
     */
    public function dismissDiscoveries(array $discoveryIds): int
    {
        $ids = array_values(array_unique(array_filter($discoveryIds, static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return 0;
        }

        return YoutubeDiscoveredVideo::query()
            ->whereIn('id', $ids)
            ->update(['status' => YoutubeDiscoveryStatus::Dismissed->value]);
    }
}
