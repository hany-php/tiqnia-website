<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Filament\Pages\ImportYoutubeVideos;
use App\Filament\Resources\YoutubeChannelResource\Pages\CreateYoutubeChannel;
use App\Filament\Resources\YoutubeChannelResource\Pages\ListYoutubeChannels;
use App\Filament\Resources\YoutubeVideoResource;
use App\Filament\Resources\YoutubeVideoResource\Pages\CreateYoutubeVideo;
use App\Filament\Resources\YoutubeVideoResource\Pages\EditYoutubeVideo;
use App\Filament\Resources\YoutubeVideoResource\Pages\ListYoutubeVideos;
use App\Models\User;
use App\Models\YoutubeChannel;
use App\Models\YoutubeVideo;
use App\Services\Youtube\YoutubeVideoImporter;
use App\Settings\VideoSettings;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

function fakePngBytes(): string
{
    $decoded = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true);

    return is_string($decoded) ? $decoded : '';
}

it('enforces default-deny policies and granular permissions across channels, videos, and importer', function (): void {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel('admin');

    $channel = YoutubeChannel::query()->create([
        'youtube_channel_id' => 'UC1234567890123456789012',
        'url' => 'https://www.youtube.com/channel/UC1234567890123456789012',
        'slug' => 'tiqnia-main',
        'title' => ['ar' => 'قناة تقنية', 'en' => 'Tiqnia Channel'],
    ]);

    $video = YoutubeVideo::query()->create([
        'channel_id' => $channel->id,
        'youtube_video_id' => 'abcDEF12345',
        'youtube_url' => 'https://www.youtube.com/watch?v=abcDEF12345',
        'slug' => 'intro-video',
        'title' => ['ar' => 'فيديو تعريفي'],
    ]);

    $noPerm = User::factory()->withoutPermissions()->create();
    $this->actingAs($noPerm);

    expect($noPerm->can('viewAny', YoutubeChannel::class))->toBeFalse()
        ->and($noPerm->can('viewAny', YoutubeVideo::class))->toBeFalse()
        ->and($noPerm->can('create', YoutubeVideo::class))->toBeFalse()
        ->and($noPerm->can('update', $video))->toBeFalse()
        ->and($noPerm->can('delete', $channel))->toBeFalse()
        ->and(ImportYoutubeVideos::canAccess())->toBeFalse();

    $this->get('/admin/youtube-channels')->assertForbidden();
    $this->get('/admin/youtube-videos')->assertForbidden();
    $this->get('/admin/import-youtube-videos')->assertForbidden();

    $viewer = User::factory()->withPermissions([AdminPermission::VideosView])->create();
    $this->actingAs($viewer);

    expect($viewer->can('viewAny', YoutubeChannel::class))->toBeTrue()
        ->and($viewer->can('viewAny', YoutubeVideo::class))->toBeTrue()
        ->and($viewer->can('create', YoutubeVideo::class))->toBeFalse()
        ->and(ImportYoutubeVideos::canAccess())->toBeFalse();

    Livewire::test(ListYoutubeChannels::class)->assertOk();
    Livewire::test(ListYoutubeVideos::class)->assertOk();
});

it('fetches a channel via YouTube API, stores local media, and cascade-deletes channel, videos, and all media files', function (): void {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel('admin');

    $settings = app(VideoSettings::class);
    $settings->youtube_api_key = 'AIzaTestChannelKey';
    $settings->save();

    $admin = User::query()->where('is_super_admin', true)->firstOrFail();
    $this->actingAs($admin);

    $png = fakePngBytes();

    Http::fake([
        'https://www.googleapis.com/youtube/v3/channels*' => Http::response([
            'items' => [[
                'id' => 'UC9999999999999999999999',
                'snippet' => [
                    'title' => 'قناة كاميرات تقنية',
                    'description' => 'شروحات عملية',
                    'customUrl' => '@TiqniaCctv',
                    'thumbnails' => ['high' => ['url' => 'https://yt3.ggpht.com/avatar.png']],
                ],
                'contentDetails' => ['relatedPlaylists' => ['uploads' => 'UU9999999999999999999999']],
                'statistics' => ['subscriberCount' => '1200', 'videoCount' => '5'],
                'brandingSettings' => ['image' => ['bannerExternalUrl' => 'https://yt3.googleusercontent.com/banner.png']],
            ]],
        ], 200),
        'https://yt3.ggpht.com/*' => Http::response($png, 200, ['Content-Type' => 'image/png']),
        'https://yt3.googleusercontent.com/*' => Http::response($png, 200, ['Content-Type' => 'image/png']),
        'https://i.ytimg.com/*' => Http::response($png, 200, ['Content-Type' => 'image/png']),
    ]);

    Livewire::test(CreateYoutubeChannel::class)
        ->fillForm([
            'url' => 'https://www.youtube.com/@TiqniaCctv',
        ])
        ->callFormComponentAction('url', 'fetchChannelInfo')
        ->assertNotified(__('ui.admin_channel_fetched_ok'))
        ->call('create')
        ->assertHasNoFormErrors();

    $channel = YoutubeChannel::query()->where('youtube_channel_id', 'UC9999999999999999999999')->first();
    expect($channel)->not->toBeNull()
        ->and($channel->handle)->toBe('@TiqniaCctv')
        ->and($channel->getFirstMedia('avatar'))->not->toBeNull()
        ->and($channel->getFirstMedia('banner'))->not->toBeNull();

    $video = YoutubeVideo::query()->create([
        'channel_id' => $channel->id,
        'youtube_video_id' => 'cascadeVid1',
        'youtube_url' => 'https://www.youtube.com/watch?v=cascadeVid1',
        'slug' => 'cascade-vid-1',
        'title' => ['ar' => 'فيديو للحذف الشامل'],
    ]);
    app(YoutubeVideoImporter::class)->downloadImage($video, 'https://i.ytimg.com/vi/cascadeVid1/hqdefault.jpg', 'thumbnail', 'cascadeVid1');

    expect(Media::query()->where('model_type', YoutubeVideo::class)->where('model_id', $video->id)->count())->toBe(1);

    // Owner decision #29: deleting a channel deletes the channel, its videos, and all associated media.
    $channel->delete();

    expect(YoutubeChannel::query()->whereKey($channel->id)->exists())->toBeFalse()
        ->and(YoutubeVideo::query()->whereKey($video->id)->exists())->toBeFalse()
        ->and(Media::query()->where('model_type', YoutubeChannel::class)->where('model_id', $channel->id)->count())->toBe(0)
        ->and(Media::query()->where('model_type', YoutubeVideo::class)->where('model_id', $video->id)->count())->toBe(0);
});

it('enforces the 3-layer duplicate video guard with channel name in create, edit, and database', function (): void {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel('admin');

    $admin = User::query()->where('is_super_admin', true)->firstOrFail();
    $this->actingAs($admin);

    $channelA = YoutubeChannel::query()->create([
        'youtube_channel_id' => 'UC1111111111111111111111',
        'url' => 'https://www.youtube.com/channel/UC1111111111111111111111',
        'slug' => 'channel-a',
        'title' => ['ar' => 'قناة الأنظمة الأمنية', 'en' => 'Security Systems Channel'],
    ]);

    $video1 = YoutubeVideo::query()->create([
        'channel_id' => $channelA->id,
        'youtube_video_id' => 'dupVideo001',
        'youtube_url' => 'https://www.youtube.com/watch?v=dupVideo001',
        'slug' => 'dup-video-1',
        'title' => ['ar' => 'شرح DVR', 'en' => 'DVR Tutorial'],
    ]);

    $video2 = YoutubeVideo::query()->create([
        'channel_id' => $channelA->id,
        'youtube_video_id' => 'otherVid002',
        'youtube_url' => 'https://www.youtube.com/watch?v=otherVid002',
        'slug' => 'other-video-2',
        'title' => ['ar' => 'شرح NVR'],
    ]);

    $expectedEditUrl = YoutubeVideoResource::getUrl('edit', ['record' => $video1->id]);

    // Layer 1 + Layer 2 on Create with a different URL format (youtu.be short link) for the same video ID:
    Livewire::test(CreateYoutubeVideo::class)
        ->fillForm([
            'youtube_url' => 'https://youtu.be/dupVideo001?t=15',
            'youtube_video_id' => 'dupVideo001',
            'title' => 'محاولة تكرار',
            'slug' => 'duplicate-attempt',
        ])
        ->assertSee($channelA->localizedTitle(app()->getLocale()))
        ->assertSee($expectedEditUrl, false)
        ->call('create')
        ->assertHasFormErrors(['youtube_url']);

    // Layer 2 on Edit: pasting video1's shorts URL while editing video2 must be rejected with channel name.
    Livewire::test(EditYoutubeVideo::class, ['record' => $video2->getRouteKey()])
        ->fillForm([
            'youtube_url' => 'https://www.youtube.com/shorts/dupVideo001',
        ])
        ->assertSee($channelA->localizedTitle(app()->getLocale()))
        ->call('save')
        ->assertHasFormErrors(['youtube_url']);

    // Editing video1 with its own URL (even in another format) must NOT flag itself as duplicate.
    Livewire::test(EditYoutubeVideo::class, ['record' => $video1->getRouteKey()])
        ->fillForm([
            'youtube_url' => 'https://youtu.be/dupVideo001',
            'title' => 'شرح DVR المحدّث',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($video1->fresh()->youtube_url)->toBe('https://www.youtube.com/watch?v=dupVideo001')
        ->and($video1->fresh()->getTranslation('title', 'ar'))->toBe('شرح DVR المحدّث');

    // Layer 3: Database unique index blocks concurrent/direct duplicate insertion.
    expect(fn () => YoutubeVideo::query()->create([
        'channel_id' => $channelA->id,
        'youtube_video_id' => 'dupVideo001',
        'youtube_url' => 'https://www.youtube.com/watch?v=dupVideo001',
        'slug' => 'db-duplicate',
        'title' => ['ar' => 'تكرار DB'],
    ]))->toThrow(QueryException::class);
});

it('loads channel videos in ImportYoutubeVideos, marks duplicates, imports selected with local thumbnails, and preserves edits on resync', function (): void {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel('admin');

    $settings = app(VideoSettings::class);
    $settings->youtube_api_key = 'AIzaImporterTestKey';
    $settings->save();

    $importerUser = User::factory()->withPermissions([
        AdminPermission::VideosView,
        AdminPermission::VideosImport,
        AdminPermission::VideosUpdate,
    ])->create();
    $this->actingAs($importerUser);

    $existingChannel = YoutubeChannel::query()->create([
        'youtube_channel_id' => 'UC2222222222222222222222',
        'url' => 'https://www.youtube.com/channel/UC2222222222222222222222',
        'slug' => 'existing-channel',
        'title' => ['ar' => 'قناة الصيانة'],
    ]);

    $alreadyAdded = YoutubeVideo::query()->create([
        'channel_id' => $existingChannel->id,
        'youtube_video_id' => 'vidAlready1',
        'youtube_url' => 'https://www.youtube.com/watch?v=vidAlready1',
        'slug' => 'already-added-1',
        'title' => ['ar' => 'عنوان مخصّص من الأدمن'],
        'description' => ['ar' => 'وصف مخصّص'],
    ]);

    $png = fakePngBytes();

    Http::fake(static function (Request $request) use ($png) {
        $url = $request->url();

        if (str_contains($url, '/youtube/v3/channels')) {
            return Http::response([
                'items' => [[
                    'id' => 'UC3333333333333333333333',
                    'snippet' => [
                        'title' => 'قناة الشروحات الجديدة',
                        'description' => 'وصف القناة الجديدة',
                        'customUrl' => '@TiqniaGuides',
                        'thumbnails' => ['high' => ['url' => 'https://yt3.ggpht.com/guide-avatar.png']],
                    ],
                    'contentDetails' => ['relatedPlaylists' => ['uploads' => 'UU3333333333333333333333']],
                    'statistics' => ['subscriberCount' => '900', 'videoCount' => '2'],
                ]],
            ], 200);
        }

        if (str_contains($url, '/youtube/v3/playlistItems')) {
            return Http::response([
                'items' => [
                    ['contentDetails' => ['videoId' => 'vidAlready1']],
                    ['contentDetails' => ['videoId' => 'newVideo002']],
                ],
            ], 200);
        }

        if (str_contains($url, '/youtube/v3/videos')) {
            $idParam = (string) ($request['id'] ?? '');
            if ($idParam === 'vidAlready1') {
                return Http::response([
                    'items' => [[
                        'id' => 'vidAlready1',
                        'snippet' => [
                            'channelId' => 'UC2222222222222222222222',
                            'title' => 'عنوان يوتيوب الأصلي',
                            'description' => 'وصف يوتيوب الأصلي',
                            'publishedAt' => '2026-11-30T10:00:00Z',
                            'thumbnails' => ['high' => ['url' => 'https://i.ytimg.com/vi/vidAlready1/hqdefault.jpg']],
                        ],
                        'contentDetails' => ['duration' => 'PT5M10S'],
                    ]],
                ], 200);
            }

            return Http::response([
                'items' => [
                    [
                        'id' => 'vidAlready1',
                        'snippet' => [
                            'channelId' => 'UC3333333333333333333333',
                            'title' => 'فيديو مضاف مسبقاً',
                            'description' => 'وصف 1',
                            'publishedAt' => '2026-11-28T10:00:00Z',
                            'thumbnails' => ['high' => ['url' => 'https://i.ytimg.com/vi/vidAlready1/hqdefault.jpg']],
                        ],
                        'contentDetails' => ['duration' => 'PT5M00S'],
                    ],
                    [
                        'id' => 'newVideo002',
                        'snippet' => [
                            'channelId' => 'UC3333333333333333333333',
                            'title' => 'تركيب شبكة كاميرات IP',
                            'description' => 'خطوات التركيب كاملة',
                            'publishedAt' => '2026-12-01T14:00:00Z',
                            'thumbnails' => ['high' => ['url' => 'https://i.ytimg.com/vi/newVideo002/hqdefault.jpg']],
                        ],
                        'contentDetails' => ['duration' => 'PT8M15S'],
                    ],
                ],
            ], 200);
        }

        if (str_contains($url, 'ytimg.com') || str_contains($url, 'ggpht.com')) {
            return Http::response($png, 200, ['Content-Type' => 'image/png']);
        }

        return Http::response([], 404);
    });

    Livewire::test(ImportYoutubeVideos::class)
        ->set('channelUrlInput', 'https://www.youtube.com/@TiqniaGuides')
        ->call('loadChannelVideos', true)
        ->assertSee('tiqnia-yt-workspace', false)
        ->assertSee('قناة الصيانة')
        ->assertSee('تركيب شبكة كاميرات IP')
        ->call('selectAllAvailable')
        ->call('importSelected')
        ->assertNotified(__('ui.admin_video_import_done', ['added' => 1, 'skipped' => 0]));

    // Admin CSP allows YouTube preview thumbnails on /admin/import-youtube-videos while public /videos stays strictly self-hosted.
    $adminCsp = (string) $this->get('/admin/import-youtube-videos')
        ->assertOk()
        ->assertSee('tiqnia-yt-page', false)
        ->headers->get('Content-Security-Policy');
    expect($adminCsp)->toContain('https://i.ytimg.com');

    $publicCsp = (string) $this->get('/videos')
        ->assertOk()
        ->headers->get('Content-Security-Policy');
    expect($publicCsp)->not->toContain('https://i.ytimg.com');

    $imported = YoutubeVideo::query()->where('youtube_video_id', 'newVideo002')->first();
    expect($imported)->not->toBeNull()
        ->and($imported->getTranslation('title', 'ar'))->toBe('تركيب شبكة كاميرات IP')
        ->and($imported->duration_seconds)->toBe(495)
        ->and($imported->getFirstMedia('thumbnail'))->not->toBeNull()
        ->and(YoutubeChannel::query()->where('youtube_channel_id', 'UC3333333333333333333333')->exists())->toBeTrue();

    // Re-sync without overwriteText keeps admin's custom title & description while refreshing duration & thumbnail.
    app(YoutubeVideoImporter::class)->resyncVideo($alreadyAdded, overwriteText: false);
    $alreadyAdded->refresh();
    expect($alreadyAdded->getTranslation('title', 'ar'))->toBe('عنوان مخصّص من الأدمن')
        ->and($alreadyAdded->duration_seconds)->toBe(310)
        ->and($alreadyAdded->getFirstMedia('thumbnail'))->not->toBeNull();
});
