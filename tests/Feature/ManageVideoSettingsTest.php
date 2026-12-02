<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Filament\Pages\ManageVideoSettings;
use App\Models\User;
use App\Settings\VideoSettings;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

it('blocks unauthorized users and restricts ManageVideoSettings to settings.videos.manage permission', function (): void {
    $this->seed(DatabaseSeeder::class);

    $this->get('/admin/manage-video-settings')->assertRedirect('/admin/login');

    $staffWithoutPerm = User::factory()->withPermissions([AdminPermission::VideosView])->create();
    $this->actingAs($staffWithoutPerm);
    expect(ManageVideoSettings::canAccess())->toBeFalse();
    $this->get('/admin/manage-video-settings')->assertForbidden();

    $videoSettingsAdmin = User::factory()->withPermissions([AdminPermission::SettingsVideosManage])->create();
    $this->actingAs($videoSettingsAdmin);
    expect(ManageVideoSettings::canAccess())->toBeTrue();

    Livewire::test(ManageVideoSettings::class)
        ->assertOk()
        ->assertSee(__('ui.admin_video_api_mode_rss'));
});

it('stores the YouTube API key encrypted, preserves it when blank, tests connection, and allows clearing it', function (): void {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel('admin');

    $admin = User::query()->where('is_super_admin', true)->firstOrFail();
    $this->actingAs($admin);

    Livewire::test(ManageVideoSettings::class)
        ->fillForm([
            'youtube_api_key' => 'AIzaSuperSecretKey999',
            'per_page' => 24,
            'show_shorts' => false,
            'show_subscriber_count' => true,
            'index_seo_title' => [
                'ar' => 'فيديوهات تقنية',
                'en' => 'Tiqnia Videos',
            ],
            'index_seo_description' => [
                'ar' => 'وصف عربي للفيديوهات',
                'en' => 'English videos description',
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $settings = app(VideoSettings::class);
    expect($settings->youtube_api_key)->toBe('AIzaSuperSecretKey999')
        ->and($settings->per_page)->toBe(24)
        ->and($settings->show_shorts)->toBeFalse()
        ->and($settings->show_subscriber_count)->toBeTrue();

    $rawDbPayload = (string) DB::table('settings')
        ->where('group', 'videos')
        ->where('name', 'youtube_api_key')
        ->value('payload');
    expect($rawDbPayload)->not->toContain('AIzaSuperSecretKey999');

    // Re-saving without re-entering the key preserves the existing key and never leaks it in the snapshot.
    Livewire::test(ManageVideoSettings::class)
        ->assertDontSee('AIzaSuperSecretKey999')
        ->fillForm([
            'youtube_api_key' => '',
            'per_page' => 18,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $settings = app(VideoSettings::class);
    expect($settings->youtube_api_key)->toBe('AIzaSuperSecretKey999')
        ->and($settings->per_page)->toBe(18);

    Http::fake([
        'https://www.googleapis.com/youtube/v3/channels*' => Http::response(['items' => [['id' => 'UC_x5XG1OV2P6uZZ5FSM9Ttw']]], 200),
    ]);

    Livewire::test(ManageVideoSettings::class)
        ->callAction('testYoutubeConnection')
        ->assertNotified(__('ui.admin_youtube_test_ok'))
        ->callAction('clearYoutubeApiKey')
        ->assertNotified(__('ui.admin_video_api_key_cleared'));

    expect(app(VideoSettings::class)->youtube_api_key)->toBe('');
});
