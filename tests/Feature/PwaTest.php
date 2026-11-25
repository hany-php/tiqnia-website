<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Filament\Pages\ManagePwaSettings;
use App\Models\User;
use App\Services\PwaManifestBuilder;
use App\Services\SiteShellData;
use App\Settings\PwaSettings;
use App\Settings\ThemeSettings;
use Database\Seeders\DatabaseSeeder;
use Livewire\Livewire;

it('serves bilingual dynamic web app manifests with stable id, valid icons, shortcuts, and theme colors', function (): void {
    $this->seed(DatabaseSeeder::class);

    $arResponse = $this->get('/manifest.webmanifest');
    $arResponse->assertOk()
        ->assertHeader('Content-Type', 'application/manifest+json; charset=utf-8');

    $arManifest = json_decode($arResponse->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
    expect($arManifest['id'])->toBe('/')
        ->and($arManifest['scope'])->toBe('/')
        ->and($arManifest['start_url'])->toBe('/?source=pwa')
        ->and($arManifest['lang'])->toBe('ar')
        ->and($arManifest['dir'])->toBe('rtl')
        ->and($arManifest['display'])->toBe('standalone')
        ->and($arManifest['theme_color'])->toBe('#3D4199')
        ->and($arManifest['background_color'])->toBe('#F8FAFC')
        ->and(count($arManifest['icons']))->toBe(4)
        ->and(count($arManifest['shortcuts']))->toBe(3);

    $enResponse = $this->get('/en/manifest.webmanifest');
    $enResponse->assertOk()
        ->assertHeader('Content-Type', 'application/manifest+json; charset=utf-8');

    $enManifest = json_decode($enResponse->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
    expect($enManifest['id'])->toBe('/')
        ->and($enManifest['scope'])->toBe('/')
        ->and($enManifest['start_url'])->toBe('/en?source=pwa')
        ->and($enManifest['lang'])->toBe('en')
        ->and($enManifest['dir'])->toBe('ltr');
});

it('sanitizes invalid PWA colors and display modes back to safe allowlisted defaults', function (): void {
    $this->seed(DatabaseSeeder::class);

    $theme = app(ThemeSettings::class);
    $theme->primary_color = '#123456';
    $theme->surface_color = '#EEEEEE';
    $theme->save();

    $pwa = app(PwaSettings::class);
    $pwa->theme_color = 'javascript:alert(1)';
    $pwa->background_color = 'not-a-hex';
    $pwa->display = 'fullscreen-injected';
    $pwa->save();

    $manifest = app(PwaManifestBuilder::class)->build('ar');

    expect($manifest['theme_color'])->toBe('#123456')
        ->and($manifest['background_color'])->toBe('#EEEEEE')
        ->and($manifest['display'])->toBe('standalone');
});

it('renders PWA metadata on public pages and Filament admin panel and disables cleanly when toggled off', function (): void {
    $this->seed(DatabaseSeeder::class);

    $this->get('/')
        ->assertOk()
        ->assertSee('rel="manifest" href="/manifest.webmanifest"', false)
        ->assertSee('data-pwa-enabled="true"', false)
        ->assertSee('data-testid="footer-pwa-install"', false)
        ->assertSee('data-testid="mobile-pwa-install"', false)
        ->assertHeader('Content-Security-Policy');

    $this->get('/en')
        ->assertOk()
        ->assertSee('rel="manifest" href="/en/manifest.webmanifest"', false);

    $this->get('/admin/login')
        ->assertOk()
        ->assertSee('rel="manifest" href="/manifest.webmanifest"', false)
        ->assertSee('/sw.js', false);

    $pwa = app(PwaSettings::class);
    $pwa->enabled = false;
    $pwa->save();
    SiteShellData::flushCache();

    $this->get('/manifest.webmanifest')->assertNotFound();
    $this->get('/en/manifest.webmanifest')->assertNotFound();

    $this->get('/')
        ->assertOk()
        ->assertSee('data-pwa-enabled="false"', false)
        ->assertDontSee('rel="manifest"', false)
        ->assertDontSee('data-testid="footer-pwa-install"', false);

    $this->get('/admin/login')
        ->assertOk()
        ->assertDontSee('rel="manifest"', false);
});

it('serves bilingual noindex offline fallback pages and enforces Filament ManagePwaSettings permissions', function (): void {
    $this->seed(DatabaseSeeder::class);

    $this->get('/offline')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee(__('ui.pwa_offline_title', locale: 'ar'));

    $this->get('/en/offline')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee(__('ui.pwa_offline_title', locale: 'en'));

    $unauthorized = User::factory()->withoutPermissions()->create();
    $this->actingAs($unauthorized);
    expect(ManagePwaSettings::canAccess())->toBeFalse();
    $this->get('/admin/manage-pwa-settings')->assertForbidden();

    $pwaManager = User::factory()->withPermissions([AdminPermission::SettingsPwaManage])->create();
    $this->actingAs($pwaManager);
    expect(ManagePwaSettings::canAccess())->toBeTrue();

    Livewire::test(ManagePwaSettings::class)
        ->assertOk()
        ->fillForm([
            'enabled' => true,
            'enable_install_button' => false,
            'enable_admin_pwa' => true,
            'display' => 'minimal-ui',
            'app_name' => ['ar' => 'تطبيق تقنية', 'en' => 'Tiqnia App'],
            'short_name' => ['ar' => 'تقنية برو', 'en' => 'TiqniaPro'],
            'description' => ['ar' => 'وصف تجريبي', 'en' => 'Sample description'],
            'theme_color' => '#1C84C3',
            'background_color' => '#FFFFFF',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $manifest = json_decode(
        $this->get('/manifest.webmanifest')->assertOk()->getContent() ?: '{}',
        true,
        512,
        JSON_THROW_ON_ERROR,
    );

    expect($manifest['name'])->toBe('تطبيق تقنية')
        ->and($manifest['short_name'])->toBe('تقنية برو')
        ->and($manifest['display'])->toBe('minimal-ui')
        ->and($manifest['theme_color'])->toBe('#1C84C3')
        ->and($manifest['background_color'])->toBe('#FFFFFF');

    $this->get('/')
        ->assertOk()
        ->assertDontSee('data-testid="footer-pwa-install"', false);
});
