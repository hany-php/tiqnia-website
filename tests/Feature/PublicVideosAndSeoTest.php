<?php

declare(strict_types=1);

use App\Models\YoutubeChannel;
use App\Models\YoutubeVideo;
use App\Services\SiteShellData;
use App\Settings\VideoSettings;
use Database\Seeders\DatabaseSeeder;

it('renders bilingual /videos, channel, and video detail pages with click-to-load player, safe escaped descriptions, and VideoObject JSON-LD', function (): void {
    $this->seed(DatabaseSeeder::class);

    $channel = YoutubeChannel::query()->create([
        'youtube_channel_id' => 'UC5555555555555555555555',
        'handle' => '@TiqniaTech',
        'url' => 'https://www.youtube.com/@TiqniaTech',
        'slug' => 'tiqnia-tutorials',
        'title' => ['ar' => 'قناة شروحات تقنية', 'en' => 'Tiqnia Tutorials'],
        'description' => ['ar' => 'شروحات عملية للأنظمة', 'en' => 'Practical tech tutorials'],
        'subscriber_count' => 3400,
        'is_published' => true,
    ]);

    $video = YoutubeVideo::query()->create([
        'channel_id' => $channel->id,
        'youtube_video_id' => 'seoVideo001',
        'youtube_url' => 'https://www.youtube.com/watch?v=seoVideo001',
        'slug' => 'hikvision-setup-guide',
        'title' => ['ar' => 'شرح ضبط كاميرات Hikvision', 'en' => 'Hikvision Setup Guide'],
        'description' => [
            'ar' => "زوروا موقعنا https://tiqniacom.com/shop\n<script>alert('xss')</script>",
            'en' => "Visit https://tiqniacom.com/en/shop\n<script>alert('xss')</script>",
        ],
        'seo_title' => ['ar' => 'سيو شرح كاميرات | تقنية', 'en' => 'Hikvision SEO | Tiqnia'],
        'published_at' => now()->subDays(2),
        'duration_seconds' => 615,
        'is_short' => false,
        'is_published' => true,
    ]);

    $this->get('/videos')
        ->assertOk()
        ->assertSee('شرح ضبط كاميرات Hikvision')
        ->assertSee('قناة شروحات تقنية')
        ->assertSee('"@type":"CollectionPage"', false);

    $this->get('/en/videos')
        ->assertOk()
        ->assertSee('Hikvision Setup Guide')
        ->assertSee('Tiqnia Tutorials');

    // Channel page hides subscriber count by default, then shows it when enabled in VideoSettings.
    $this->get('/videos/channels/tiqnia-tutorials')
        ->assertOk()
        ->assertSee('قناة شروحات تقنية')
        ->assertDontSee('3,400');

    $settings = app(VideoSettings::class);
    $settings->show_subscriber_count = true;
    $settings->save();
    SiteShellData::flushCache();

    $this->get('/videos/channels/tiqnia-tutorials')
        ->assertOk()
        ->assertSee('3,400');

    // Video detail page renders VideoObject JSON-LD, og:video, escaped XSS script, and safe external link.
    $detailResponse = $this->get('/videos/hikvision-setup-guide')
        ->assertOk()
        ->assertSee('<title>سيو شرح كاميرات | تقنية</title>', false)
        ->assertSee('property="og:type" content="video.other"', false)
        ->assertSee('property="og:video" content="https://www.youtube-nocookie.com/embed/seoVideo001"', false)
        ->assertSee('"@type":"VideoObject"', false)
        ->assertSee('"duration":"PT10M15S"', false)
        ->assertSee('rel="nofollow noopener ugc"', false)
        ->assertDontSee("<script>alert('xss')</script>", false)
        ->assertSee('&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;', false);

    // Lightweight CSP-safe facade player renders the poster & play button directly without Alpine eval or an eager iframe.
    $detailResponse->assertSee('data-video-facade="true"', false)
        ->assertSee('data-video-embed-url="https://www.youtube-nocookie.com/embed/seoVideo001"', false)
        ->assertSee('data-video-play', false)
        ->assertDontSee('<iframe', false)
        ->assertDontSee('x-data="{ loaded:', false);

    $this->get('/en/videos/hikvision-setup-guide')
        ->assertOk()
        ->assertSee('<title>Hikvision SEO | Tiqnia</title>', false)
        ->assertSee('Hikvision Setup Guide');
});

it('returns 404 for unpublished videos, videos in unpublished channels, and hidden Shorts, and updates sitemap.xml cleanly', function (): void {
    $this->seed(DatabaseSeeder::class);

    $pubChannel = YoutubeChannel::query()->create([
        'youtube_channel_id' => 'UC6666666666666666666666',
        'url' => 'https://www.youtube.com/channel/UC6666666666666666666666',
        'slug' => 'pub-channel',
        'title' => ['ar' => 'قناة منشورة', 'en' => 'Published Channel'],
        'is_published' => true,
    ]);

    $hiddenChannel = YoutubeChannel::query()->create([
        'youtube_channel_id' => 'UC7777777777777777777777',
        'url' => 'https://www.youtube.com/channel/UC7777777777777777777777',
        'slug' => 'hidden-channel',
        'title' => ['ar' => 'قناة مخفية', 'en' => 'Hidden Channel'],
        'is_published' => false,
    ]);

    YoutubeVideo::query()->create([
        'channel_id' => $pubChannel->id,
        'youtube_video_id' => 'pubVid00001',
        'youtube_url' => 'https://www.youtube.com/watch?v=pubVid00001',
        'slug' => 'published-regular',
        'title' => ['ar' => 'فيديو منشور', 'en' => 'Published Regular'],
        'is_short' => false,
        'is_published' => true,
    ]);

    YoutubeVideo::query()->create([
        'channel_id' => $pubChannel->id,
        'youtube_video_id' => 'draftVid002',
        'youtube_url' => 'https://www.youtube.com/watch?v=draftVid002',
        'slug' => 'draft-video',
        'title' => ['ar' => 'فيديو مسودة'],
        'is_published' => false,
    ]);

    YoutubeVideo::query()->create([
        'channel_id' => $hiddenChannel->id,
        'youtube_video_id' => 'hidChVid003',
        'youtube_url' => 'https://www.youtube.com/watch?v=hidChVid003',
        'slug' => 'hidden-channel-video',
        'title' => ['ar' => 'فيديو قناة مخفية'],
        'is_published' => true,
    ]);

    YoutubeVideo::query()->create([
        'channel_id' => $pubChannel->id,
        'youtube_video_id' => 'shortVid004',
        'youtube_url' => 'https://www.youtube.com/shorts/shortVid004',
        'slug' => 'published-short',
        'title' => ['ar' => 'فيديو شورت'],
        'is_short' => true,
        'is_published' => true,
    ]);

    $this->get('/videos/published-regular')->assertOk();
    $this->get('/videos/draft-video')->assertNotFound();
    $this->get('/videos/channels/hidden-channel')->assertNotFound();
    $this->get('/videos/hidden-channel-video')->assertNotFound();
    $this->get('/videos/published-short')->assertOk();

    // Hide Shorts via VideoSettings -> direct Short route returns 404 and sitemap excludes it.
    $settings = app(VideoSettings::class);
    $settings->show_shorts = false;
    $settings->save();
    SiteShellData::flushCache();

    $this->get('/videos/published-short')->assertNotFound();
    $this->get('/videos')
        ->assertOk()
        ->assertSee('فيديو منشور')
        ->assertDontSee('فيديو شورت')
        ->assertDontSee('فيديو مسودة');

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee('/videos</loc>', false)
        ->assertSee('/en/videos</loc>', false)
        ->assertSee('/videos/channels/pub-channel</loc>', false)
        ->assertSee('/videos/published-regular</loc>', false)
        ->assertSee('<video:video>', false)
        ->assertDontSee('draft-video')
        ->assertDontSee('hidden-channel')
        ->assertDontSee('published-short');
});
