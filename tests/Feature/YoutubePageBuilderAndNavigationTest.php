<?php

declare(strict_types=1);

use App\Enums\BlockBackground;
use App\Enums\NavigationLocation;
use App\Enums\PageBlockType;
use App\Filament\Blocks\FlexibleSectionWidgets;
use App\Filament\Blocks\PageBuilderBlocks;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\YoutubeChannel;
use App\Models\YoutubeVideo;
use App\Services\SiteLinkCatalog;
use App\Services\SiteShellData;
use Database\Seeders\DatabaseSeeder;

it('registers videos, channels, and core /videos in SiteLinkCatalog and renders dropdown navigation links', function (): void {
    $this->seed(DatabaseSeeder::class);

    $channel = YoutubeChannel::query()->create([
        'youtube_channel_id' => 'UC8888888888888888888888',
        'handle' => '@TiqniaNav',
        'url' => 'https://www.youtube.com/@TiqniaNav',
        'slug' => 'nav-channel',
        'title' => ['ar' => 'قناة النافبار', 'en' => 'Navbar Channel'],
        'is_published' => true,
    ]);

    YoutubeChannel::query()->create([
        'youtube_channel_id' => 'UC8888888888888888888889',
        'url' => 'https://www.youtube.com/channel/UC8888888888888888888889',
        'slug' => 'hidden-nav-channel',
        'title' => ['ar' => 'قناة مخفية'],
        'is_published' => false,
    ]);

    $video = YoutubeVideo::query()->create([
        'channel_id' => $channel->id,
        'youtube_video_id' => 'navVid00001',
        'youtube_url' => 'https://www.youtube.com/watch?v=navVid00001',
        'slug' => 'nav-video-1',
        'title' => ['ar' => 'فيديو النافبار', 'en' => 'Navbar Video'],
        'is_published' => true,
    ]);

    expect(SiteLinkCatalog::typeOptions())
        ->toHaveKey('youtube_channel')
        ->toHaveKey('youtube_video')
        ->and(SiteLinkCatalog::detectType('/videos'))->toBe('core')
        ->and(SiteLinkCatalog::detectType('/videos/channels/nav-channel'))->toBe('youtube_channel')
        ->and(SiteLinkCatalog::detectType('/videos/nav-video-1'))->toBe('youtube_video')
        ->and(SiteLinkCatalog::optionsForType('core', 'ar'))->toHaveKey('/videos')
        ->and(SiteLinkCatalog::optionsForType('youtube_channel', 'ar'))->toHaveKey('/videos/channels/nav-channel')
        ->not->toHaveKey('/videos/channels/hidden-nav-channel')
        ->and(SiteLinkCatalog::optionsForType('youtube_video', 'ar'))->toHaveKey('/videos/nav-video-1');

    $parent = NavigationItem::query()->create([
        'location' => NavigationLocation::Header,
        'label' => ['ar' => 'مكتبة الفيديو', 'en' => 'Videos'],
        'url' => '/videos',
        'is_visible' => true,
        'sort_order' => 50,
    ]);

    NavigationItem::query()->create([
        'parent_id' => $parent->id,
        'location' => NavigationLocation::Header,
        'label' => ['ar' => 'قناة النافبار', 'en' => 'Navbar Channel'],
        'url' => '/videos/channels/'.$channel->slug,
        'is_visible' => true,
        'sort_order' => 1,
    ]);

    NavigationItem::query()->create([
        'parent_id' => $parent->id,
        'location' => NavigationLocation::Header,
        'label' => ['ar' => 'فيديو النافبار', 'en' => 'Navbar Video'],
        'url' => '/videos/'.$video->slug,
        'is_visible' => true,
        'sort_order' => 2,
    ]);

    SiteShellData::flushCache();

    $this->get('/')
        ->assertOk()
        ->assertSee('/videos/channels/nav-channel', false)
        ->assertSee('/videos/nav-video-1', false);

    $this->get('/en')
        ->assertOk()
        ->assertSee('/en/videos/channels/nav-channel', false)
        ->assertSee('/en/videos/nav-video-1', false);
});

it('renders all 5 youtube_videos Page Builder modes and the video_library Flexible Section widget on CMS pages', function (): void {
    $this->seed(DatabaseSeeder::class);

    $blockNames = array_map(static fn ($b): string => $b->getName(), PageBuilderBlocks::all());
    $widgetNames = array_map(static fn ($w): string => $w->getName(), FlexibleSectionWidgets::all());
    expect($blockNames)->toContain('youtube_videos')
        ->and($widgetNames)->toContain('video_library');

    $ch1 = YoutubeChannel::query()->create([
        'youtube_channel_id' => 'UC1010101010101010101010',
        'handle' => '@ChannelOne',
        'url' => 'https://www.youtube.com/@ChannelOne',
        'slug' => 'channel-one',
        'title' => ['ar' => 'القناة الأولى', 'en' => 'Channel One'],
        'is_published' => true,
    ]);

    $ch2 = YoutubeChannel::query()->create([
        'youtube_channel_id' => 'UC2020202020202020202020',
        'handle' => '@ChannelTwo',
        'url' => 'https://www.youtube.com/@ChannelTwo',
        'slug' => 'channel-two',
        'title' => ['ar' => 'القناة الثانية', 'en' => 'Channel Two'],
        'is_published' => true,
    ]);

    $v1 = YoutubeVideo::query()->create([
        'channel_id' => $ch1->id,
        'youtube_video_id' => 'blkVid00001',
        'youtube_url' => 'https://www.youtube.com/watch?v=blkVid00001',
        'slug' => 'block-video-1',
        'title' => ['ar' => 'فيديو أول مميز', 'en' => 'Featured Video One'],
        'is_featured' => true,
        'is_published' => true,
        'sort_order' => 1,
    ]);

    $v2 = YoutubeVideo::query()->create([
        'channel_id' => $ch2->id,
        'youtube_video_id' => 'blkVid00002',
        'youtube_url' => 'https://www.youtube.com/watch?v=blkVid00002',
        'slug' => 'block-video-2',
        'title' => ['ar' => 'فيديو ثاني عادي', 'en' => 'Regular Video Two'],
        'is_featured' => false,
        'is_published' => true,
        'sort_order' => 2,
    ]);

    $sections = [
        [
            'type' => PageBlockType::YoutubeVideos->value,
            'data' => [
                'is_visible' => true,
                'background' => BlockBackground::Default->value,
                'heading' => 'قسم الفيديو المنفرد',
                'display_mode' => 'single_video',
                'video_id' => $v1->id,
                'show_description' => true,
                'show_view_all' => true,
            ],
        ],
        [
            'type' => PageBlockType::YoutubeVideos->value,
            'data' => [
                'is_visible' => true,
                'background' => BlockBackground::Muted->value,
                'heading' => 'مجموعة فيديوهات مختارة',
                'display_mode' => 'selected_videos',
                'video_ids' => [$v2->id, $v1->id],
                'layout_style' => 'grid',
                'columns' => 2,
                'show_view_all' => false,
            ],
        ],
        [
            'type' => PageBlockType::YoutubeVideos->value,
            'data' => [
                'is_visible' => true,
                'background' => BlockBackground::Default->value,
                'heading' => 'قسم قناة واحدة',
                'display_mode' => 'single_channel',
                'channel_id' => $ch1->id,
                'limit' => 4,
            ],
        ],
        [
            'type' => PageBlockType::YoutubeVideos->value,
            'data' => [
                'is_visible' => true,
                'background' => BlockBackground::Muted->value,
                'heading' => 'مجموعة قنوات تقنية',
                'display_mode' => 'selected_channels',
                'channel_ids' => [$ch1->id, $ch2->id],
                'columns' => 2,
            ],
        ],
        [
            'type' => PageBlockType::YoutubeVideos->value,
            'data' => [
                'is_visible' => true,
                'background' => BlockBackground::Default->value,
                'heading' => 'المميز فقط',
                'display_mode' => 'latest_featured',
                'only_featured' => true,
                'limit' => 4,
            ],
        ],
        [
            'type' => PageBlockType::FlexibleSection->value,
            'data' => [
                'is_visible' => true,
                'background' => BlockBackground::Default->value,
                'section_title' => 'قسم مرن فيديو',
                'padding' => 'normal',
                'widgets' => [
                    [
                        'type' => 'video_library',
                        'data' => [
                            'is_visible' => true,
                            'span' => '12',
                            'heading' => 'ويدجت مكتبة الفيديو المرنة',
                            'display_mode' => 'selected_channels',
                            'channel_ids' => [$ch2->id],
                            'columns' => 2,
                            'show_view_all' => true,
                        ],
                    ],
                ],
            ],
        ],
    ];

    Page::query()->create([
        'slug' => 'video-showcase',
        'title' => ['ar' => 'عرض الفيديوهات', 'en' => 'Video Showcase'],
        'sections' => ['ar' => $sections, 'en' => $sections],
        'is_system' => false,
        'is_published' => true,
        'sort_order' => 90,
    ]);

    SiteShellData::flushCache();

    $this->get('/video-showcase')
        ->assertOk()
        ->assertSee('data-block-type="youtube_videos"', false)
        ->assertSee('قسم الفيديو المنفرد')
        ->assertSee('مجموعة فيديوهات مختارة')
        ->assertSee('قسم قناة واحدة')
        ->assertSee('مجموعة قنوات تقنية')
        ->assertSee('المميز فقط')
        ->assertSee('ويدجت مكتبة الفيديو المرنة')
        ->assertSee('فيديو أول مميز')
        ->assertSee('فيديو ثاني عادي')
        ->assertSee('القناة الأولى')
        ->assertSee('القناة الثانية');

    $this->get('/en/video-showcase')
        ->assertOk()
        ->assertSee('Featured Video One')
        ->assertSee('Regular Video Two')
        ->assertSee('Channel One')
        ->assertSee('Channel Two');
});
