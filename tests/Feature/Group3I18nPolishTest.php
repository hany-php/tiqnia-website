<?php

declare(strict_types=1);

use App\Models\ProductCategory;
use App\Services\SiteShellData;
use App\Settings\GeneralSettings;
use Database\Seeders\DatabaseSeeder;

it('humanizes raw English product category slugs and Arabic fallback names cleanly', function (): void {
    expect(ProductCategory::humanizeEnglishName('cctv-cameras', 'cctv-cameras'))->toBe('CCTV Cameras')
        ->and(ProductCategory::humanizeEnglishName('mice-keyboards', 'mice-keyboards'))->toBe('Mice & Keyboards')
        ->and(ProductCategory::humanizeEnglishName('dvr', 'dvr'))->toBe('DVR & Recorders')
        ->and(ProductCategory::humanizeEnglishName('desktop-hard-disks', 'desktop-hard-disks'))->toBe('Desktop Hard Disks')
        ->and(ProductCategory::humanizeEnglishName('ram-desktop', 'ram-desktop'))->toBe('Desktop RAM')
        ->and(ProductCategory::humanizeEnglishName('kashyr', 'كاشير'))->toBe('Cashier & POS Systems')
        ->and(ProductCategory::humanizeEnglishName('usb-hubs', 'usb-hubs'))->toBe('USB Hubs');
});

it('renders proper spaces in stats_band word suffixes and working hours, and shows public email in footer when configured', function (): void {
    $this->seed(DatabaseSeeder::class);

    $this->get('/')
        ->assertOk()
        ->assertSee('6 أيام')
        ->assertSee('24 ساعة')
        ->assertSee('5+')
        ->assertSee('100%')
        ->assertSee('ساعات العمل: ', false);

    $this->get('/en')
        ->assertOk()
        ->assertSee('6 Days')
        ->assertSee('Working Hours: ', false);

    $settings = app(GeneralSettings::class);
    $settings->public_email = 'info@tiqnia.test';
    $settings->save();
    SiteShellData::flushCache();

    $this->get('/en')
        ->assertOk()
        ->assertSee('mailto:info@tiqnia.test', false)
        ->assertSee('info@tiqnia.test');
});

it('renders /en/privacy in English with LTR direction', function (): void {
    $this->seed(DatabaseSeeder::class);

    $this->get('/en/privacy')
        ->assertOk()
        ->assertSee('dir="ltr"', false)
        ->assertSee('Privacy Policy')
        ->assertSee('Key Data Protection Commitments');
});
