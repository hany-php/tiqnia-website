<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\YoutubeChannel;
use App\Models\YoutubePlaylist;
use App\Models\YoutubeVideo;
use App\Services\JsonLdBuilder;
use App\Services\SeoMetaBuilder;
use App\Services\SiteShellData;
use App\Services\Youtube\YoutubePublicCatalog;
use App\Settings\VideoSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

final class VideoController extends Controller
{
    public function index(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        YoutubePublicCatalog $catalog,
        VideoSettings $videoSettings,
    ): View {
        $locale = $this->resolveLocale();
        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();
        $hideShorts = ! $videoSettings->show_shorts;

        $activeChannelSlug = '';
        $rawChannel = $request->query('channel');
        if (is_string($rawChannel)) {
            $trimmed = strtolower(trim($rawChannel));
            if (preg_match('/^[a-z0-9-]+$/', $trimmed) === 1) {
                $activeChannelSlug = $trimmed;
            }
        }

        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $typeFilter = is_string($request->query('type')) ? strtolower(trim($request->query('type'))) : 'all';
        if (! in_array($typeFilter, ['all', 'regular', 'shorts'], true) || $hideShorts) {
            $typeFilter = 'all';
        }

        $channels = YoutubeChannel::query()
            ->published()
            ->ordered()
            ->with('media')
            ->withCount(['videos as published_videos_count' => static function (Builder $query) use ($hideShorts): void {
                $query->where('is_published', true)
                    ->when($hideShorts, static fn (Builder $q): Builder => $q->where('is_short', false));
            }])
            ->get()
            ->filter(static fn (YoutubeChannel $channel): bool => (int) $channel->getAttribute('published_videos_count') > 0)
            ->map(static fn (YoutubeChannel $channel): array => $catalog->channelDto($channel, $locale))
            ->values()
            ->all();

        $paginator = YoutubeVideo::query()
            ->published()
            ->excludingShorts($hideShorts)
            ->with(['media', 'channel.media'])
            ->when($activeChannelSlug !== '', static function (Builder $query) use ($activeChannelSlug): void {
                $query->whereHas('channel', static fn (Builder $q): Builder => $q->where('slug', $activeChannelSlug));
            })
            ->when($typeFilter === 'regular', static fn (Builder $query): Builder => $query->where('is_short', false))
            ->when($typeFilter === 'shorts', static fn (Builder $query): Builder => $query->where('is_short', true))
            ->when($search !== '', static function (Builder $query) use ($search): void {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%';
                $query->where(static function (Builder $nested) use ($like): void {
                    $nested->where('title', 'like', $like)
                        ->orWhere('description', 'like', $like);
                });
            })
            ->ordered()
            ->paginate($videoSettings->resolvedPerPage())
            ->withQueryString();

        $videos = [];
        $listItems = [];
        foreach ($paginator->items() as $video) {
            $dto = $catalog->videoDto($video, $locale);
            $videos[] = $dto;
            $listItems[] = ['name' => $dto['title'], 'url' => $origin.$dto['url']];
        }

        $videosPath = $locale === 'en' ? '/en/videos' : '/videos';
        $homeUrl = $origin.($locale === 'en' ? '/en' : '/');
        $seoTitle = $videoSettings->localizedValue($videoSettings->index_seo_title, $locale);
        $seoDesc = $videoSettings->localizedValue($videoSettings->index_seo_description, $locale);
        $pageHeading = (string) __('ui.videos_page_title', locale: $locale);

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $videosPath,
            baseUrl: $origin,
            seoTitle: $seoTitle !== '' ? $seoTitle : null,
            pageTitle: $pageHeading,
            description: $seoDesc !== '' ? $seoDesc : (string) __('ui.videos_page_subtitle', locale: $locale),
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
                $jsonLdBuilder->breadcrumbList([
                    ['name' => (string) __('ui.breadcrumb_home', locale: $locale), 'url' => $homeUrl],
                    ['name' => $pageHeading, 'url' => $origin.$videosPath],
                ]),
                $jsonLdBuilder->videoCollectionPage(
                    $pageHeading,
                    $seoDesc,
                    $origin.$videosPath,
                    $listItems,
                ),
            ],
        );

        $playlistsCount = Schema::hasTable('youtube_playlists')
            ? YoutubePlaylist::query()
                ->published()
                ->whereHas('videos', static function (Builder $query) use ($hideShorts): void {
                    $query->published()->excludingShorts($hideShorts);
                })
                ->count()
            : 0;

        return view('videos.index', [
            'shell' => $shell,
            'seo' => $seo,
            'locale' => $locale,
            'baseVideosUrl' => $videosPath,
            'playlistsUrl' => $videosPath.'/playlists',
            'playlistsCount' => $playlistsCount,
            'channels' => $channels,
            'videos' => $videos,
            'paginator' => $paginator,
            'activeChannelSlug' => $activeChannelSlug,
            'search' => $search,
            'typeFilter' => $typeFilter,
            'showShortsFilter' => $videoSettings->show_shorts,
        ]);
    }

    public function playlists(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        YoutubePublicCatalog $catalog,
        VideoSettings $videoSettings,
    ): View {
        $locale = $this->resolveLocale();
        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();
        $hideShorts = ! $videoSettings->show_shorts;

        $records = YoutubePlaylist::query()
            ->published()
            ->ordered()
            ->with([
                'media',
                'videos' => static function ($query) use ($hideShorts): void {
                    $query->published()
                        ->excludingShorts($hideShorts)
                        ->with('media');
                },
            ])
            ->get();

        $playlists = [];
        $listItems = [];
        foreach ($records as $playlist) {
            $visibleVideos = $playlist->videos;
            if ($visibleVideos->isEmpty()) {
                continue;
            }

            $firstVideo = $visibleVideos->first();
            $fallbackThumb = $firstVideo->thumbnailUrl('card');
            $totalDuration = (int) $visibleVideos->sum(static fn (YoutubeVideo $v): int => (int) ($v->duration_seconds ?? 0));
            $dto = $catalog->playlistDto($playlist, $locale, $visibleVideos->count(), $fallbackThumb, $totalDuration);
            $playlists[] = $dto;
            $listItems[] = ['name' => $dto['title'], 'url' => $origin.$dto['url']];
        }

        $videosIndexPath = $locale === 'en' ? '/en/videos' : '/videos';
        $playlistsPath = $videosIndexPath.'/playlists';
        $homeUrl = $origin.($locale === 'en' ? '/en' : '/');
        $pageHeading = (string) __('ui.videos_playlists_page_title', locale: $locale);
        $pageSubtitle = (string) __('ui.videos_playlists_page_subtitle', locale: $locale);

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $playlistsPath,
            baseUrl: $origin,
            pageTitle: $pageHeading,
            description: $pageSubtitle,
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
                $jsonLdBuilder->breadcrumbList([
                    ['name' => (string) __('ui.breadcrumb_home', locale: $locale), 'url' => $homeUrl],
                    ['name' => (string) __('ui.videos_page_title', locale: $locale), 'url' => $origin.$videosIndexPath],
                    ['name' => $pageHeading, 'url' => $origin.$playlistsPath],
                ]),
                $jsonLdBuilder->videoCollectionPage(
                    $pageHeading,
                    $pageSubtitle,
                    $origin.$playlistsPath,
                    $listItems,
                ),
            ],
        );

        return view('videos.playlists', [
            'shell' => $shell,
            'seo' => $seo,
            'locale' => $locale,
            'baseVideosUrl' => $videosIndexPath,
            'playlists' => $playlists,
        ]);
    }

    public function playlist(
        string $slug,
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        YoutubePublicCatalog $catalog,
        VideoSettings $videoSettings,
    ): View {
        $locale = $this->resolveLocale();
        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();
        $hideShorts = ! $videoSettings->show_shorts;

        $playlist = YoutubePlaylist::query()
            ->published()
            ->with([
                'media',
                'videos' => static function ($query) use ($hideShorts): void {
                    $query->published()
                        ->excludingShorts($hideShorts)
                        ->with(['media', 'channel.media']);
                },
            ])
            ->where('slug', $slug)
            ->firstOrFail();

        $visibleVideos = $playlist->videos;
        if ($visibleVideos->isEmpty()) {
            abort(404);
        }

        $videos = [];
        $listItems = [];
        $totalDuration = 0;
        foreach ($visibleVideos as $video) {
            $dto = $catalog->videoDto($video, $locale);
            $videos[] = $dto;
            $listItems[] = ['name' => $dto['title'], 'url' => $origin.$dto['url']];
            $totalDuration += (int) ($video->duration_seconds ?? 0);
        }

        $requestedVideoSlug = is_string($request->query('v')) ? trim($request->query('v')) : '';
        $activeVideo = $videos[0];
        $activeIndex = 0;
        if ($requestedVideoSlug !== '') {
            foreach ($videos as $idx => $candidate) {
                if ($candidate['slug'] === $requestedVideoSlug) {
                    $activeVideo = $candidate;
                    $activeIndex = $idx;
                    break;
                }
            }
        }

        $firstThumb = $videos[0]['thumbnailUrl'];
        $playlistDto = $catalog->playlistDto($playlist, $locale, count($videos), $firstThumb, $totalDuration);

        $videosIndexPath = $locale === 'en' ? '/en/videos' : '/videos';
        $playlistsIndexPath = $videosIndexPath.'/playlists';
        $playlistPath = $playlist->publicUrl($locale);
        $homeUrl = $origin.($locale === 'en' ? '/en' : '/');

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $playlistPath,
            baseUrl: $origin,
            seoTitle: $playlistDto['seoTitle'] !== '' ? $playlistDto['seoTitle'] : null,
            pageTitle: $playlistDto['title'],
            description: $playlistDto['seoDescription'],
            ogImagePath: $playlistDto['coverHeroUrl'],
            ogImageAlt: $playlistDto['title'],
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
                $jsonLdBuilder->breadcrumbList([
                    ['name' => (string) __('ui.breadcrumb_home', locale: $locale), 'url' => $homeUrl],
                    ['name' => (string) __('ui.videos_page_title', locale: $locale), 'url' => $origin.$videosIndexPath],
                    ['name' => (string) __('ui.videos_playlists_page_title', locale: $locale), 'url' => $origin.$playlistsIndexPath],
                    ['name' => $playlistDto['title'], 'url' => $origin.$playlistPath],
                ]),
                $jsonLdBuilder->videoCollectionPage(
                    $playlistDto['title'],
                    $playlistDto['seoDescription'],
                    $origin.$playlistPath,
                    $listItems,
                ),
            ],
        );

        return view('videos.playlist', [
            'shell' => $shell,
            'seo' => $seo,
            'locale' => $locale,
            'baseVideosUrl' => $videosIndexPath,
            'playlistsIndexUrl' => $playlistsIndexPath,
            'playlist' => $playlistDto,
            'videos' => $videos,
            'activeVideo' => $activeVideo,
            'activeIndex' => $activeIndex,
        ]);
    }

    public function channel(
        string $slug,
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        YoutubePublicCatalog $catalog,
        VideoSettings $videoSettings,
    ): View {
        $locale = $this->resolveLocale();
        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();
        $hideShorts = ! $videoSettings->show_shorts;

        $channel = YoutubeChannel::query()
            ->published()
            ->with('media')
            ->where('slug', $slug)
            ->firstOrFail();

        $paginator = YoutubeVideo::query()
            ->where('channel_id', $channel->id)
            ->where('is_published', true)
            ->excludingShorts($hideShorts)
            ->with(['media', 'channel.media'])
            ->ordered()
            ->paginate($videoSettings->resolvedPerPage())
            ->withQueryString();

        $channelDto = $catalog->channelDto($channel, $locale, $paginator->total());
        $videos = [];
        $listItems = [];
        foreach ($paginator->items() as $video) {
            $dto = $catalog->videoDto($video, $locale);
            $videos[] = $dto;
            $listItems[] = ['name' => $dto['title'], 'url' => $origin.$dto['url']];
        }

        $videosIndexPath = $locale === 'en' ? '/en/videos' : '/videos';
        $channelPath = $channel->publicUrl($locale);
        $homeUrl = $origin.($locale === 'en' ? '/en' : '/');

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $channelPath,
            baseUrl: $origin,
            seoTitle: $channelDto['seoTitle'] !== '' ? $channelDto['seoTitle'] : null,
            pageTitle: $channelDto['title'],
            description: $channelDto['seoDescription'],
            ogImagePath: $channelDto['bannerUrl'] ?? $channelDto['avatarUrl'],
            ogImageAlt: $channelDto['title'],
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
                $jsonLdBuilder->breadcrumbList([
                    ['name' => (string) __('ui.breadcrumb_home', locale: $locale), 'url' => $homeUrl],
                    ['name' => (string) __('ui.videos_page_title', locale: $locale), 'url' => $origin.$videosIndexPath],
                    ['name' => $channelDto['title'], 'url' => $origin.$channelPath],
                ]),
                $jsonLdBuilder->videoCollectionPage(
                    $channelDto['title'],
                    $channelDto['seoDescription'],
                    $origin.$channelPath,
                    $listItems,
                ),
            ],
        );

        return view('videos.channel', [
            'shell' => $shell,
            'seo' => $seo,
            'locale' => $locale,
            'baseVideosUrl' => $videosIndexPath,
            'channel' => $channelDto,
            'videos' => $videos,
            'paginator' => $paginator,
            'showSubscriberCount' => $videoSettings->show_subscriber_count,
        ]);
    }

    public function show(
        string $slug,
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        YoutubePublicCatalog $catalog,
        VideoSettings $videoSettings,
    ): View {
        $locale = $this->resolveLocale();
        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();
        $hideShorts = ! $videoSettings->show_shorts;

        $video = YoutubeVideo::query()
            ->published()
            ->excludingShorts($hideShorts)
            ->with(['media', 'channel.media'])
            ->where('slug', $slug)
            ->firstOrFail();

        $videoDto = $catalog->videoDto($video, $locale);

        $related = YoutubeVideo::query()
            ->published()
            ->excludingShorts($hideShorts)
            ->with(['media', 'channel.media'])
            ->where('id', '!=', $video->id)
            ->when($video->channel_id !== null, static fn (Builder $q): Builder => $q->orderByRaw('CASE WHEN channel_id = ? THEN 0 ELSE 1 END', [$video->channel_id]))
            ->ordered()
            ->limit(6)
            ->get()
            ->map(static fn (YoutubeVideo $item): array => $catalog->videoDto($item, $locale))
            ->values()
            ->all();

        $videosIndexPath = $locale === 'en' ? '/en/videos' : '/videos';
        $videoPath = $video->publicUrl($locale);
        $homeUrl = $origin.($locale === 'en' ? '/en' : '/');

        $breadcrumbs = [
            ['name' => (string) __('ui.breadcrumb_home', locale: $locale), 'url' => $homeUrl],
            ['name' => (string) __('ui.videos_page_title', locale: $locale), 'url' => $origin.$videosIndexPath],
        ];
        if ($videoDto['channelUrl'] !== null && $videoDto['channelTitle'] !== '') {
            $breadcrumbs[] = ['name' => $videoDto['channelTitle'], 'url' => $origin.$videoDto['channelUrl']];
        }
        $breadcrumbs[] = ['name' => $videoDto['title'], 'url' => $origin.$videoPath];

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $videoPath,
            baseUrl: $origin,
            seoTitle: $videoDto['seoTitle'] !== '' ? $videoDto['seoTitle'] : null,
            pageTitle: $videoDto['title'],
            description: $videoDto['seoDescription'],
            ogImagePath: $videoDto['thumbnailHeroUrl'],
            ogImageAlt: $videoDto['title'],
            ogType: 'video.other',
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
                $jsonLdBuilder->breadcrumbList($breadcrumbs),
                $jsonLdBuilder->videoObject($video, $shell, $origin, $locale),
            ],
            ogVideoUrl: $videoDto['embedUrl'],
        );

        return view('videos.show', [
            'shell' => $shell,
            'seo' => $seo,
            'locale' => $locale,
            'baseVideosUrl' => $videosIndexPath,
            'video' => $videoDto,
            'relatedVideos' => $related,
        ]);
    }
}
