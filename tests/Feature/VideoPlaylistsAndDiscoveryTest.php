<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Enums\PageBlockType;
use App\Enums\YoutubeDiscoveryStatus;
use App\Filament\Pages\ImportYoutubeVideos;
use App\Filament\Resources\YoutubePlaylistResource;
use App\Filament\Resources\YoutubePlaylistResource\Pages\CreateYoutubePlaylist;
use App\Filament\Resources\YoutubePlaylistResource\Pages\EditYoutubePlaylist;
use App\Filament\Resources\YoutubePlaylistResource\Pages\ListYoutubePlaylists;
use App\Models\Page;
use App\Models\User;
use App\Models\YoutubeChannel;
use App\Models\YoutubeDiscoveredVideo;
use App\Models\YoutubePlaylist;
use App\Models\YoutubeVideo;
use App\Services\SiteLinkCatalog;
use App\Services\Youtube\YoutubeDiscoveryService;
use App\Settings\VideoSettings;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function createSampleChannelAndVideos(): array
{
    $channel = YoutubeChannel::query()->create([
        'youtube_channel_id' => 'UCPlaylistTest1234567890',
        'handle' => '@TiqniaTutorials',
        'url' => 'https://www.youtube.com/@TiqniaTutorials',
        'slug' => 'tiqnia-tutorials',
        'title' => ['ar' => 'شروحات تقنية', 'en' => 'Tiqnia Tutorials'],
        'description' => ['ar' => 'قناة الشروحات', 'en' => 'Tutorial channel'],
        'uploads_playlist_id' => 'UUPlaylistTest1234567890',
        'is_published' => true,
        'sort_order' => 1,
    ]);

    $video1 = YoutubeVideo::query()->create([
        'channel_id' => $channel->id,
        'youtube_video_id' => 'PlVid000001',
        'youtube_url' => 'https://www.youtube.com/watch?v=PlVid000001',
        'slug' => 'episode-one-cctv',
        'title' => ['ar' => 'الحلقة الأولى: أساسيات الكاميرات', 'en' => 'Episode 1: CCTV Basics'],
        'description' => ['ar' => 'شرح عملي للحلقة الأولى', 'en' => 'Practical episode one'],
        'published_at' => now()->subDays(3),
        'duration_seconds' => 300,
        'is_short' => false,
        'is_published' => true,
        'sort_order' => 1,
    ]);

    $video2 = YoutubeVideo::query()->create([
        'channel_id' => $channel->id,
        'youtube_video_id' => 'PlVid000002',
        'youtube_url' => 'https://www.youtube.com/watch?v=PlVid000002',
        'slug' => 'episode-two-dvr',
        'title' => ['ar' => 'الحلقة الثانية: إعداد DVR', 'en' => 'Episode 2: DVR Setup'],
        'description' => ['ar' => 'شرح عملي للحلقة الثانية', 'en' => 'Practical episode two'],
        'published_at' => now()->subDays(2),
        'duration_seconds' => 420,
        'is_short' => false,
        'is_published' => true,
        'sort_order' => 2,
    ]);

    $draftVideo = YoutubeVideo::query()->create([
        'channel_id' => $channel->id,
        'youtube_video_id' => 'PlVid000003',
        'youtube_url' => 'https://www.youtube.com/watch?v=PlVid000003',
        'slug' => 'episode-draft-hidden',
        'title' => ['ar' => 'حلقة مسودة مخفية', 'en' => 'Hidden Draft Episode'],
        'description' => ['ar' => 'مخفي', 'en' => 'Hidden'],
        'published_at' => now()->subDay(),
        'duration_seconds' => 180,
        'is_short' => false,
        'is_published' => false,
        'sort_order' => 3,
    ]);

    return [$channel, $video1, $video2, $draftVideo];
}

it('renders bilingual saved playlists, respects episode ordering, hides drafts, updates sitemap, and never deletes videos when a playlist is deleted', function (): void {
    $this->seed(DatabaseSeeder::class);
    [, $video1, $video2, $draftVideo] = createSampleChannelAndVideos();

    $playlist = YoutubePlaylist::query()->create([
        'slug' => 'cctv-masterclass',
        'title' => ['ar' => 'دورة كاميرات المراقبة', 'en' => 'CCTV Masterclass'],
        'description' => ['ar' => 'سلسلة شاملة من الصفر', 'en' => 'Complete zero-to-hero series'],
        'is_published' => true,
        'is_featured' => true,
        'sort_order' => 1,
    ]);

    // Attach video2 first (sort_order=1), video1 second (sort_order=2), and hidden draft third.
    YoutubePlaylistResource::syncPlaylistVideos($playlist, [
        ['video_id' => $video2->id],
        ['video_id' => $video1->id],
        ['video_id' => $draftVideo->id],
    ]);

    // Public playlists index (AR & EN)
    $this->get('/videos/playlists')
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('دورة كاميرات المراقبة')
        ->assertSee('12:00'); // 300s + 420s = 720s = 12:00 (draft 180s excluded!)

    $this->get('/en/videos/playlists')
        ->assertOk()
        ->assertSee('dir="ltr"', false)
        ->assertSee('CCTV Masterclass');

    // Public single playlist page shows episode 1 (video2) by default, hides draft, and switches via ?v=
    $this->get('/videos/playlists/cctv-masterclass')
        ->assertOk()
        ->assertSee('دورة كاميرات المراقبة')
        ->assertSee('الحلقة الثانية: إعداد DVR')
        ->assertSee('الحلقة الأولى: أساسيات الكاميرات')
        ->assertDontSee('حلقة مسودة مخفية')
        ->assertSee('ItemList', false);

    $this->get('/videos/playlists/cctv-masterclass?v=episode-one-cctv')
        ->assertOk()
        ->assertSee('data-video-embed-url="https://www.youtube-nocookie.com/embed/PlVid000001"', false);

    // Sitemap includes /videos/playlists and /videos/playlists/cctv-masterclass
    $sitemapXml = $this->get('/sitemap.xml')->assertOk()->getContent();
    expect($sitemapXml)
        ->toContain('/videos/playlists</loc>')
        ->toContain('/en/videos/playlists</loc>')
        ->toContain('/videos/playlists/cctv-masterclass</loc>')
        ->toContain('/en/videos/playlists/cctv-masterclass</loc>');

    // Unpublished playlist returns 404 and disappears from sitemap
    $playlist->update(['is_published' => false]);
    $this->get('/videos/playlists/cctv-masterclass')->assertNotFound();
    expect($this->get('/sitemap.xml')->assertOk()->getContent())
        ->not->toContain('/videos/playlists/cctv-masterclass');

    // Deleting a playlist NEVER deletes the underlying videos!
    $playlist->delete();
    expect(YoutubePlaylist::query()->count())->toBe(0)
        ->and(YoutubeVideo::query()->whereKey($video1->id)->exists())->toBeTrue()
        ->and(YoutubeVideo::query()->whereKey($video2->id)->exists())->toBeTrue();
});

it('registers playlists in SiteLinkCatalog and renders single_playlist & selected_playlists in both Page Builder and Flexible Section', function (): void {
    $this->seed(DatabaseSeeder::class);
    [, $video1, $video2] = createSampleChannelAndVideos();

    $playlist = YoutubePlaylist::query()->create([
        'slug' => 'security-series',
        'title' => ['ar' => 'سلسلة الأنظمة الأمنية', 'en' => 'Security Systems Series'],
        'is_published' => true,
        'sort_order' => 1,
    ]);
    $playlist->videos()->sync([
        $video1->id => ['sort_order' => 1],
        $video2->id => ['sort_order' => 2],
    ]);

    expect(SiteLinkCatalog::detectType('/videos/playlists'))->toBe('youtube_playlist')
        ->and(SiteLinkCatalog::detectType('/videos/playlists/security-series'))->toBe('youtube_playlist')
        ->and(SiteLinkCatalog::optionsForType('youtube_playlist', 'ar'))
        ->toHaveKey('/videos/playlists')
        ->toHaveKey('/videos/playlists/security-series');

    $page = Page::query()->create([
        'slug' => 'playlist-showcase',
        'title' => ['ar' => 'عرض السلاسل', 'en' => 'Playlist Showcase'],
        'is_published' => true,
        'is_homepage' => false,
        'is_system' => false,
        'sort_order' => 90,
        'sections' => [
            'ar' => [
                [
                    'type' => PageBlockType::YoutubeVideos->value,
                    'data' => [
                        'heading' => 'سلسلة مختارة',
                        'display_mode' => 'single_playlist',
                        'playlist_id' => $playlist->id,
                        'layout_style' => 'grid',
                        'columns' => 2,
                        'limit' => 6,
                        'show_view_all' => true,
                    ],
                ],
                [
                    'type' => PageBlockType::FlexibleSection->value,
                    'data' => [
                        'section_title' => 'قسم قوائم التشغيل المرن',
                        'widgets' => [
                            [
                                'type' => 'video_library',
                                'data' => [
                                    'width' => '12',
                                    'heading' => 'كل سلاسلنا',
                                    'display_mode' => 'selected_playlists',
                                    'playlist_ids' => [$playlist->id],
                                    'columns' => 3,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'en' => [],
        ],
    ]);

    $this->get('/playlist-showcase')
        ->assertOk()
        ->assertSee('سلسلة الأنظمة الأمنية')
        ->assertSee('الحلقة الأولى: أساسيات الكاميرات')
        ->assertSee('/videos/playlists/security-series', false);

    $page->delete();
});

it('enforces default-deny video_playlists.* permissions strictly', function (): void {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel('admin');

    $playlist = YoutubePlaylist::query()->create([
        'slug' => 'perm-test-playlist',
        'title' => ['ar' => 'قائمة صلاحيات', 'en' => 'Permissions Playlist'],
        'is_published' => true,
    ]);

    $noPerm = User::factory()->withoutPermissions()->create();
    expect($noPerm->can('viewAny', YoutubePlaylist::class))->toBeFalse()
        ->and($noPerm->can('create', YoutubePlaylist::class))->toBeFalse()
        ->and($noPerm->can('update', $playlist))->toBeFalse()
        ->and($noPerm->can('delete', $playlist))->toBeFalse();

    $viewer = User::factory()->withPermissions([AdminPermission::VideoPlaylistsView])->create();
    expect($viewer->can('viewAny', YoutubePlaylist::class))->toBeTrue()
        ->and($viewer->can('create', YoutubePlaylist::class))->toBeFalse()
        ->and($viewer->can('update', $playlist))->toBeFalse()
        ->and($viewer->can('delete', $playlist))->toBeFalse();

    $editor = User::factory()->withPermissions([
        AdminPermission::VideoPlaylistsView,
        AdminPermission::VideoPlaylistsCreate,
        AdminPermission::VideoPlaylistsUpdate,
        AdminPermission::VideoPlaylistsDelete,
    ])->create();
    expect($editor->can('create', YoutubePlaylist::class))->toBeTrue()
        ->and($editor->can('update', $playlist))->toBeTrue()
        ->and($editor->can('delete', $playlist))->toBeTrue();

    // Mounted Filament resource pages render cleanly in Arabic with zero raw "ui." translation keys
    $this->actingAs($editor);
    app()->setLocale('ar');

    Livewire::test(ListYoutubePlaylists::class)
        ->assertOk()
        ->assertSee('العنوان')
        ->assertSee('عدد الفيديوهات')
        ->assertDontSee('ui.admin_');

    Livewire::test(CreateYoutubePlaylist::class)
        ->assertOk()
        ->assertSee('تفاصيل قائمة التشغيل')
        ->assertSee('الوسائط والصور')
        ->assertDontSee('ui.admin_');

    Livewire::test(EditYoutubePlaylist::class, ['record' => $playlist->getRouteKey()])
        ->assertOk()
        ->assertSee('تفاصيل قائمة التشغيل')
        ->assertDontSee('ui.admin_');
});

it('reorders playlist episodes reliably using non-numeric UUID keys, moveUp/moveDown buttons, and drag-and-drop reorder actions', function (): void {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel('admin');
    [, $video1, $video2] = createSampleChannelAndVideos();

    $playlist = YoutubePlaylist::query()->create([
        'slug' => 'reorder-test-playlist',
        'title' => ['ar' => 'قائمة اختبار الترتيب', 'en' => 'Reorder Test Playlist'],
        'is_published' => true,
    ]);
    YoutubePlaylistResource::syncPlaylistVideos($playlist, [
        ['video_id' => $video1->id],
        ['video_id' => $video2->id],
    ]);

    $editor = User::factory()->withPermissions([
        AdminPermission::VideoPlaylistsView,
        AdminPermission::VideoPlaylistsUpdate,
        AdminPermission::VideoPlaylistsReorder,
    ])->create();
    $this->actingAs($editor);

    $component = Livewire::test(EditYoutubePlaylist::class, ['record' => $playlist->getRouteKey()])
        ->assertOk();

    /** @var array<string, array{video_id: int}> $initialItems */
    $initialItems = $component->get('data.playlist_items');
    $keys = array_keys($initialItems);

    expect($keys)->toHaveCount(2)
        ->and(is_numeric($keys[0]))->toBeFalse('Repeater keys must be non-numeric UUIDs so JS never re-sorts them')
        ->and(is_numeric($keys[1]))->toBeFalse('Repeater keys must be non-numeric UUIDs so JS never re-sorts them')
        ->and((int) $initialItems[$keys[0]]['video_id'])->toBe($video1->id)
        ->and((int) $initialItems[$keys[1]]['video_id'])->toBe($video2->id);

    // Move episode 2 up above episode 1 via Filament Repeater's moveUp button action and save.
    $component->callFormComponentAction('playlist_items', 'moveUp', arguments: ['item' => $keys[1]]);

    /** @var array<string, array{video_id: int|string}> $afterMoveUpState */
    $afterMoveUpState = $component->get('data.playlist_items');
    expect(array_keys($afterMoveUpState))->toBe([$keys[1], $keys[0]], 'Repeater state after moveUp should swap keys');

    $component->call('save')->assertHasNoFormErrors()->assertNotified();

    $reorderedIds = $playlist->refresh()->videos()->pluck('youtube_videos.id')->all();
    expect($reorderedIds)->toBe([$video2->id, $video1->id]);

    // Drag-and-drop reorder back to [video1, video2] via Repeater's reorder action and save.
    $afterMoveItems = $component->get('data.playlist_items');
    $afterMoveKeys = array_keys($afterMoveItems);

    $component
        ->callFormComponentAction('playlist_items', 'reorder', arguments: ['items' => [$afterMoveKeys[1], $afterMoveKeys[0]]])
        ->call('save')
        ->assertHasNoFormErrors();

    $restoredIds = $playlist->refresh()->videos()->pluck('youtube_videos.id')->all();
    expect($restoredIds)->toBe([$video1->id, $video2->id]);
});

it('discovers newly uploaded channel videos daily via API or RSS without auto-publishing, respects dismissed items, and alerts admins in the panel', function (): void {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel('admin');
    [$channel] = createSampleChannelAndVideos();

    $settings = app(VideoSettings::class);
    $settings->youtube_api_key = 'AIzaSyTestDiscoveryKey123456';
    $settings->auto_sync_enabled = true;
    $settings->auto_sync_include_shorts = true;
    $settings->save();

    Http::fake([
        'https://www.googleapis.com/youtube/v3/playlistItems*' => Http::response([
            'items' => [
                ['contentDetails' => ['videoId' => 'PlVid000001']], // Already exists in youtube_videos
                ['contentDetails' => ['videoId' => 'NewVid00001']], // Brand new regular video
                ['contentDetails' => ['videoId' => 'NewShort001']], // Brand new Short
            ],
        ]),
        'https://www.googleapis.com/youtube/v3/videos*' => Http::response([
            'items' => [
                [
                    'id' => 'PlVid000001',
                    'snippet' => ['title' => 'Existing Video', 'description' => '', 'publishedAt' => '2026-12-10T10:00:00Z'],
                    'contentDetails' => ['duration' => 'PT5M'],
                ],
                [
                    'id' => 'NewVid00001',
                    'snippet' => [
                        'title' => 'فيديو جديد عن الشبكات',
                        'description' => 'شرح جديد كلياً',
                        'publishedAt' => '2026-12-14T08:00:00Z',
                        'thumbnails' => ['high' => ['url' => 'https://i.ytimg.com/vi/NewVid00001/hqdefault.jpg']],
                    ],
                    'contentDetails' => ['duration' => 'PT6M15S'],
                ],
                [
                    'id' => 'NewShort001',
                    'snippet' => [
                        'title' => 'نصيحة سريعة #shorts',
                        'description' => 'نصيحة في 30 ثانية',
                        'publishedAt' => '2026-12-14T09:00:00Z',
                    ],
                    'contentDetails' => ['duration' => 'PT30S'],
                ],
            ],
        ]),
        'https://i.ytimg.com/*' => Http::response('', 404),
    ]);

    // 1. Run scheduled artisan command
    $this->artisan('videos:discover-new')->assertSuccessful();

    // Must queue 2 new discoveries as PENDING and NEVER auto-publish to youtube_videos!
    expect(YoutubeDiscoveredVideo::query()->pending()->count())->toBe(2)
        ->and(YoutubeVideo::query()->where('youtube_video_id', 'NewVid00001')->exists())->toBeFalse()
        ->and(app(YoutubeDiscoveryService::class)->pendingCount())->toBe(2);

    // 2. Banner renders ONLY for admins with videos.import permission
    $noPerm = User::factory()->withoutPermissions()->create();
    $this->actingAs($noPerm);
    expect(trim(view('filament.video-discovery-banner')->render()))->toBe('');

    $importerAdmin = User::factory()->withPermissions([AdminPermission::VideosImport])->create();
    $this->actingAs($importerAdmin);
    expect(view('filament.video-discovery-banner')->render())
        ->toContain('tiqnia-yt-discovery-banner')
        ->and(ImportYoutubeVideos::getNavigationBadge())->toBe('2');

    // 3. Dismiss the Short and import the regular video via Livewire page actions
    $newVideoDiscovery = YoutubeDiscoveredVideo::query()->where('youtube_video_id', 'NewVid00001')->firstOrFail();
    $shortDiscovery = YoutubeDiscoveredVideo::query()->where('youtube_video_id', 'NewShort001')->firstOrFail();

    Livewire::test(ImportYoutubeVideos::class)
        ->assertOk()
        ->assertSee('فيديو جديد عن الشبكات')
        ->call('dismissSingleDiscovery', $shortDiscovery->id)
        ->call('importSingleDiscovery', $newVideoDiscovery->id, true);

    expect($shortDiscovery->refresh()->status)->toBe(YoutubeDiscoveryStatus::Dismissed)
        ->and($newVideoDiscovery->refresh()->status)->toBe(YoutubeDiscoveryStatus::Imported)
        ->and(YoutubeVideo::query()->where('youtube_video_id', 'NewVid00001')->where('is_published', true)->exists())->toBeTrue()
        ->and(app(YoutubeDiscoveryService::class)->pendingCount())->toBe(0);

    // 4. Re-running daily check must NEVER resurface the dismissed Short or imported video!
    $this->artisan('videos:discover-new')->assertSuccessful();
    expect(YoutubeDiscoveredVideo::query()->pending()->count())->toBe(0);

    // 5. Disabling auto_sync_enabled skips scheduled run cleanly (unless --force)
    $settings->auto_sync_enabled = false;
    $settings->save();
    $skipped = app(YoutubeDiscoveryService::class)->discoverAllChannels(false);
    expect($skipped['skippedDisabled'])->toBeTrue();
});
