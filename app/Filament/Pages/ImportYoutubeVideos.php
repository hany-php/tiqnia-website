<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Filament\Resources\YoutubeVideoResource;
use App\Models\User;
use App\Models\YoutubeChannel;
use App\Models\YoutubeDiscoveredVideo;
use App\Models\YoutubeVideo;
use App\Services\Youtube\Data\YoutubeVideoData;
use App\Services\Youtube\YoutubeApiClient;
use App\Services\Youtube\YoutubeApiException;
use App\Services\Youtube\YoutubeDiscoveryService;
use App\Services\Youtube\YoutubeVideoImporter;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Url;
use UnitEnum;

class ImportYoutubeVideos extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCloudArrowDown;

    protected static ?int $navigationSort = 12;

    protected string $view = 'filament.pages.import-youtube-videos';

    #[Url(as: 'channel')]
    public ?int $selectedChannelId = null;

    public string $channelUrlInput = '';

    public string $search = '';

    public string $filterMode = 'all';

    public bool $publishImmediately = true;

    public string $fetchSource = '';

    public bool $isTruncated = false;

    public ?int $loadedChannelId = null;

    public string $loadedChannelTitle = '';

    /** @var list<array{videoId: string, title: string, description: string, thumbnailUrl: ?string, publishedAt: ?string, durationSeconds: ?int, durationFormatted: ?string, isShort: bool, existingChannelName: ?string, existingEditUrl: ?string}> */
    public array $videos = [];

    /** @var list<string> */
    public array $selectedVideoIds = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasPermission(AdminPermission::VideosImport);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Videos;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_video_import_nav');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = app(YoutubeDiscoveryService::class)->pendingCount();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'info';
    }

    public function getTitle(): string|Htmlable
    {
        return __('ui.admin_video_import_title');
    }

    public function mount(): void
    {
        if ($this->selectedChannelId !== null && YoutubeChannel::query()->whereKey($this->selectedChannelId)->exists()) {
            $this->loadFromChannelId($this->selectedChannelId, false);
        }
    }

    /**
     * @return array<int, string>
     */
    public function channelOptions(): array
    {
        $locale = app()->getLocale();

        return YoutubeChannel::query()
            ->ordered()
            ->get()
            ->mapWithKeys(static fn (YoutubeChannel $channel): array => [
                $channel->id => $channel->localizedTitle($locale),
            ])
            ->all();
    }

    public function loadChannelVideos(bool $forceRefresh = false): void
    {
        if (! static::canAccess()) {
            abort(403);
        }

        $rateKey = 'youtube-api:'.(string) auth()->id();
        if (RateLimiter::tooManyAttempts($rateKey, 20)) {
            Notification::make()
                ->title(__('ui.youtube_error_rate_limited'))
                ->danger()
                ->send();

            return;
        }
        RateLimiter::hit($rateKey, 60);

        $urlInput = trim($this->channelUrlInput);

        if ($urlInput !== '') {
            $this->loadFromChannelUrl($urlInput, $forceRefresh);

            return;
        }

        if ($this->selectedChannelId !== null) {
            $this->loadFromChannelId($this->selectedChannelId, $forceRefresh);

            return;
        }

        if ($forceRefresh && $this->loadedChannelId !== null) {
            $this->loadFromChannelId($this->loadedChannelId, true);

            return;
        }

        Notification::make()
            ->title(__('ui.youtube_error_invalid_url'))
            ->warning()
            ->send();
    }

    public function selectAllAvailable(): void
    {
        $ids = [];
        foreach ($this->filteredVideos() as $row) {
            if ($row['existingEditUrl'] === null) {
                $ids[] = $row['videoId'];
            }
        }

        $this->selectedVideoIds = array_values(array_unique(array_merge($this->selectedVideoIds, $ids)));
    }

    public function clearSelection(): void
    {
        $this->selectedVideoIds = [];
    }

    public function importSelected(YoutubeVideoImporter $importer): void
    {
        if (! static::canAccess()) {
            abort(403);
        }

        if ($this->selectedVideoIds === []) {
            return;
        }

        $channel = $this->loadedChannelId !== null
            ? YoutubeChannel::query()->find($this->loadedChannelId)
            : null;

        $selectedMap = array_fill_keys($this->selectedVideoIds, true);
        $dtos = [];

        foreach ($this->videos as $row) {
            if (! isset($selectedMap[$row['videoId']])) {
                continue;
            }

            $dtos[] = new YoutubeVideoData(
                videoId: $row['videoId'],
                channelId: $channel?->youtube_channel_id,
                title: $row['title'],
                description: $row['description'],
                thumbnailUrl: $row['thumbnailUrl'],
                publishedAt: $row['publishedAt'] !== null ? CarbonImmutable::parse($row['publishedAt']) : null,
                durationSeconds: $row['durationSeconds'],
                isShort: $row['isShort'],
            );
        }

        $summary = $importer->importVideos($dtos, $channel, $this->publishImmediately);
        $this->selectedVideoIds = [];
        $this->refreshExistingVideoMarkers();

        Notification::make()
            ->title(__('ui.admin_video_import_done', [
                'added' => $summary['added'],
                'skipped' => $summary['skipped'],
            ]))
            ->success()
            ->send();
    }

    /**
     * @return list<array{id: int, videoId: string, title: string, channelTitle: string, thumbnailUrl: ?string, publishedAt: ?string, durationFormatted: ?string, isShort: bool}>
     */
    public function pendingDiscoveries(): array
    {
        $locale = app()->getLocale();

        return YoutubeDiscoveredVideo::query()
            ->pending()
            ->with('channel')
            ->whereHas('channel')
            ->ordered()
            ->limit(50)
            ->get()
            ->map(static fn (YoutubeDiscoveredVideo $item): array => [
                'id' => $item->id,
                'videoId' => $item->youtube_video_id,
                'title' => $item->title,
                'channelTitle' => $item->channel?->localizedTitle($locale) ?? '',
                'thumbnailUrl' => $item->thumbnail_url,
                'publishedAt' => $item->published_at?->format('Y-m-d'),
                'durationFormatted' => $item->formattedDuration(),
                'isShort' => $item->is_short,
            ])
            ->values()
            ->all();
    }

    public function checkAllChannelsNow(YoutubeDiscoveryService $service): void
    {
        if (! static::canAccess()) {
            abort(403);
        }

        $rateKey = 'youtube-discover:'.(string) auth()->id();
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            Notification::make()
                ->title(__('ui.youtube_error_rate_limited'))
                ->danger()
                ->send();

            return;
        }
        RateLimiter::hit($rateKey, 120);

        $result = $service->discoverAllChannels(true);

        if ($result['newFound'] > 0) {
            Notification::make()
                ->title(__('ui.admin_video_discovery_check_found', [
                    'count' => $result['newFound'],
                    'channels' => $result['channelsChecked'],
                ]))
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title(__('ui.admin_video_discovery_check_none', [
                    'channels' => $result['channelsChecked'],
                ]))
                ->info()
                ->send();
        }
    }

    public function importSingleDiscovery(int $discoveryId, bool $publish, YoutubeDiscoveryService $service): void
    {
        if (! static::canAccess()) {
            abort(403);
        }

        $summary = $service->importDiscoveries([$discoveryId], $publish);
        $this->refreshExistingVideoMarkers();

        Notification::make()
            ->title(__('ui.admin_video_import_done', [
                'added' => $summary['added'],
                'skipped' => $summary['skipped'],
            ]))
            ->success()
            ->send();
    }

    public function dismissSingleDiscovery(int $discoveryId, YoutubeDiscoveryService $service): void
    {
        if (! static::canAccess()) {
            abort(403);
        }

        $service->dismissDiscoveries([$discoveryId]);

        Notification::make()
            ->title(__('ui.admin_video_discovery_dismissed_one'))
            ->info()
            ->send();
    }

    public function importAllDiscoveries(bool $publish, YoutubeDiscoveryService $service): void
    {
        if (! static::canAccess()) {
            abort(403);
        }

        $ids = array_map(
            static fn (array $row): int => $row['id'],
            $this->pendingDiscoveries(),
        );
        if ($ids === []) {
            return;
        }

        $summary = $service->importDiscoveries($ids, $publish);
        $this->refreshExistingVideoMarkers();

        Notification::make()
            ->title(__('ui.admin_video_import_done', [
                'added' => $summary['added'],
                'skipped' => $summary['skipped'],
            ]))
            ->success()
            ->send();
    }

    public function dismissAllDiscoveries(YoutubeDiscoveryService $service): void
    {
        if (! static::canAccess()) {
            abort(403);
        }

        $ids = array_map(
            static fn (array $row): int => $row['id'],
            $this->pendingDiscoveries(),
        );
        if ($ids === []) {
            return;
        }

        $count = $service->dismissDiscoveries($ids);

        Notification::make()
            ->title(__('ui.admin_video_discovery_dismissed_all', ['count' => $count]))
            ->info()
            ->send();
    }

    /**
     * @return array{all: int, available: int, existing: int, regular: int, shorts: int}
     */
    public function filterCounts(): array
    {
        $available = 0;
        $existing = 0;
        $regular = 0;
        $shorts = 0;

        foreach ($this->videos as $row) {
            if ($row['existingEditUrl'] === null) {
                $available++;
            } else {
                $existing++;
            }

            if ($row['isShort']) {
                $shorts++;
            } else {
                $regular++;
            }
        }

        return [
            'all' => count($this->videos),
            'available' => $available,
            'existing' => $existing,
            'regular' => $regular,
            'shorts' => $shorts,
        ];
    }

    /**
     * @return list<array{videoId: string, title: string, description: string, thumbnailUrl: ?string, publishedAt: ?string, durationSeconds: ?int, durationFormatted: ?string, isShort: bool, existingChannelName: ?string, existingEditUrl: ?string}>
     */
    public function filteredVideos(): array
    {
        $needle = mb_strtolower(trim($this->search));

        return array_values(array_filter($this->videos, function (array $row) use ($needle): bool {
            if ($this->filterMode === 'available' && $row['existingEditUrl'] !== null) {
                return false;
            }

            if ($this->filterMode === 'regular' && $row['isShort']) {
                return false;
            }

            if ($this->filterMode === 'shorts' && ! $row['isShort']) {
                return false;
            }

            if ($needle !== '') {
                $haystack = mb_strtolower($row['title'].' '.$row['description']);

                return str_contains($haystack, $needle);
            }

            return true;
        }));
    }

    private function loadFromChannelUrl(string $url, bool $forceRefresh): void
    {
        $client = app(YoutubeApiClient::class);
        $importer = app(YoutubeVideoImporter::class);

        try {
            $channelDto = $client->fetchChannel($url);
        } catch (YoutubeApiException $exception) {
            Notification::make()
                ->title($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        $channel = YoutubeChannel::query()
            ->where('youtube_channel_id', $channelDto->channelId)
            ->first();

        if ($channel === null) {
            $nextSort = (int) YoutubeChannel::query()->max('sort_order') + 1;
            $channel = YoutubeChannel::query()->create([
                'youtube_channel_id' => $channelDto->channelId,
                'handle' => $channelDto->handle,
                'url' => $channelDto->url,
                'slug' => $importer->uniqueChannelSlug($channelDto->title, $channelDto->channelId),
                'title' => ['ar' => $channelDto->title],
                'description' => ['ar' => $channelDto->description],
                'uploads_playlist_id' => $channelDto->uploadsPlaylistId,
                'subscriber_count' => $channelDto->subscriberCount,
                'video_count' => $channelDto->videoCount,
                'is_published' => true,
                'is_featured' => false,
                'sort_order' => $nextSort,
            ]);

            if ($channelDto->avatarUrl !== null) {
                $importer->downloadImage($channel, $channelDto->avatarUrl, 'avatar', $channel->youtube_channel_id.'-avatar');
            }
            if ($channelDto->bannerUrl !== null) {
                $importer->downloadImage($channel, $channelDto->bannerUrl, 'banner', $channel->youtube_channel_id.'-banner');
            }
        } else {
            $channel->forceFill([
                'uploads_playlist_id' => $channelDto->uploadsPlaylistId ?? $channel->uploads_playlist_id,
                'subscriber_count' => $channelDto->subscriberCount ?? $channel->subscriber_count,
                'video_count' => $channelDto->videoCount ?? $channel->video_count,
            ])->save();
        }

        $this->selectedChannelId = $channel->id;
        $this->channelUrlInput = '';
        $this->loadFromChannelId($channel->id, $forceRefresh);
    }

    private function loadFromChannelId(int $channelId, bool $forceRefresh): void
    {
        $channel = YoutubeChannel::query()->find($channelId);
        if ($channel === null) {
            return;
        }

        $client = app(YoutubeApiClient::class);

        try {
            $result = $client->fetchChannelVideos(
                $channel->youtube_channel_id,
                $channel->uploads_playlist_id,
                $forceRefresh,
            );
        } catch (YoutubeApiException $exception) {
            Notification::make()
                ->title($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        $this->loadedChannelId = $channel->id;
        $this->loadedChannelTitle = $channel->localizedTitle(app()->getLocale());
        $this->fetchSource = $result->source;
        $this->isTruncated = $result->truncated;
        $this->selectedVideoIds = [];

        $rows = [];
        foreach ($result->videos as $dto) {
            $rows[] = [
                'videoId' => $dto->videoId,
                'title' => $dto->title,
                'description' => $dto->description,
                'thumbnailUrl' => $dto->thumbnailUrl,
                'publishedAt' => $dto->publishedAt?->toIso8601String(),
                'durationSeconds' => $dto->durationSeconds,
                'durationFormatted' => $this->formatSeconds($dto->durationSeconds),
                'isShort' => $dto->isShort,
                'existingChannelName' => null,
                'existingEditUrl' => null,
            ];
        }

        $this->videos = $rows;
        $this->refreshExistingVideoMarkers();
    }

    private function refreshExistingVideoMarkers(): void
    {
        if ($this->videos === []) {
            return;
        }

        $locale = app()->getLocale();
        $ids = array_column($this->videos, 'videoId');

        /** @var array<string, YoutubeVideo> $existingMap */
        $existingMap = YoutubeVideo::query()
            ->with('channel')
            ->whereIn('youtube_video_id', $ids)
            ->get()
            ->keyBy('youtube_video_id')
            ->all();

        $updated = [];
        foreach ($this->videos as $row) {
            $existing = $existingMap[$row['videoId']] ?? null;
            if ($existing instanceof YoutubeVideo) {
                $row['existingChannelName'] = $existing->channel?->localizedTitle($locale)
                    ?? __('ui.admin_video_standalone_channel');
                $row['existingEditUrl'] = YoutubeVideoResource::getUrl('edit', ['record' => $existing->id]);
            } else {
                $row['existingChannelName'] = null;
                $row['existingEditUrl'] = null;
            }
            $updated[] = $row;
        }

        $this->videos = $updated;
    }

    private function formatSeconds(?int $seconds): ?string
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
}
