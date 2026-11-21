<?php

declare(strict_types=1);

use App\Enums\BorderRadiusStyle;
use App\Enums\NavigationLocation;
use App\Enums\ThemeFont;
use App\Filament\Pages\ManageGeneralSettings;
use App\Filament\Pages\ManageThemeSettings;
use App\Filament\Resources\NavigationItemResource;
use App\Filament\Resources\NavigationItemResource\Pages\CreateNavigationItem;
use App\Filament\Resources\NavigationItemResource\Pages\ListNavigationItems;
use App\Models\NavigationItem;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\NavigationItemSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

it('redirects explicit /ar default locale prefix cleanly to root /', function (): void {
    $this->get('/ar')->assertRedirect('/');
});

it('blocks unauthenticated visitors from settings pages and navigation resource routes', function (): void {
    $this->get('/admin/manage-general-settings')->assertRedirect('/admin/login');
    $this->get('/admin/manage-theme-settings')->assertRedirect('/admin/login');
    $this->get(NavigationItemResource::getUrl('index'))->assertRedirect('/admin/login');
});

it('enforces default-deny NavigationItemPolicy authorization', function (): void {
    $this->seed(NavigationItemSeeder::class);
    $item = NavigationItem::query()->firstOrFail();

    $unsavedUser = User::factory()->make();
    expect(Gate::forUser($unsavedUser)->allows('viewAny', NavigationItem::class))->toBeFalse()
        ->and(Gate::forUser($unsavedUser)->allows('create', NavigationItem::class))->toBeFalse()
        ->and(Gate::forUser($unsavedUser)->allows('update', $item))->toBeFalse()
        ->and(Gate::forUser($unsavedUser)->allows('delete', $item))->toBeFalse();

    $admin = User::factory()->create();
    expect(Gate::forUser($admin)->allows('viewAny', NavigationItem::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('create', NavigationItem::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('update', $item))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('delete', $item))->toBeTrue();
});

it('allows admin to update GeneralSettings via Filament, validates map & social URLs, and reflects active social links cleanly', function (): void {
    $this->seed(DatabaseSeeder::class);
    $admin = User::query()->firstOrFail();
    Filament::setCurrentPanel('admin');

    // Invalid Google Maps embed URL must fail validation
    Livewire::actingAs($admin)
        ->test(ManageGeneralSettings::class)
        ->fillForm([
            'map_embed_url' => 'https://evil.example/maps/embed?pb=1',
        ])
        ->call('save')
        ->assertHasFormErrors(['map_embed_url']);

    // Invalid social link protocol must fail validation
    Livewire::actingAs($admin)
        ->test(ManageGeneralSettings::class)
        ->fillForm([
            'social_links' => [
                [
                    'platform' => 'facebook',
                    'url' => 'javascript:alert(1)',
                    'is_active' => true,
                ],
            ],
        ])
        ->call('save')
        ->assertHasFormErrors(['social_links.0.url']);

    // Valid general settings update must persist and reflect on public AR & EN pages
    Livewire::actingAs($admin)
        ->test(ManageGeneralSettings::class)
        ->fillForm([
            'company_name' => [
                'ar' => 'تقنية المتطورة',
                'en' => 'Tiqnia Advanced',
            ],
            'tagline' => [
                'ar' => 'هندسة الشبكات والبرمجيات',
                'en' => 'Network & Software Engineering',
            ],
            'phone' => '01099988877',
            'whatsapp_number' => '201099988877',
            'whatsapp_default_message' => [
                'ar' => 'استفسار',
                'en' => 'Inquiry',
            ],
            'address' => [
                'ar' => 'طهطا - سوهاج',
                'en' => 'Tahta, Sohag',
            ],
            'working_hours' => [
                'ar' => 'يومياً من 10 صباحاً',
                'en' => 'Daily from 10 AM',
            ],
            'map_embed_url' => 'https://www.google.com/maps/embed?pb=!1m18!1m12',
            'show_whatsapp_fab' => true,
            'show_mobile_action_bar' => true,
            'social_links' => [
                [
                    'platform' => 'facebook',
                    'url' => 'https://www.facebook.com/tiqnia.test',
                    'is_active' => true,
                ],
                [
                    'platform' => 'instagram',
                    'url' => 'https://www.instagram.com/tiqnia.hidden',
                    'is_active' => false,
                ],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->get('/')
        ->assertOk()
        ->assertSee('تقنية المتطورة')
        ->assertSee('01099988877')
        ->assertSee('https://www.google.com/maps/embed?pb=!1m18!1m12', false)
        ->assertSee('https://www.facebook.com/tiqnia.test', false)
        ->assertDontSee('https://www.instagram.com/tiqnia.hidden', false);

    $this->get('/en')
        ->assertOk()
        ->assertSee('Tiqnia Advanced')
        ->assertSee('https://www.facebook.com/tiqnia.test', false)
        ->assertDontSee('https://www.instagram.com/tiqnia.hidden', false);
});

it('allows admin to customize ThemeSettings via Filament, rejects invalid hex colors, and outputs CSS variables & optional dark toggle', function (): void {
    $this->seed(DatabaseSeeder::class);
    $admin = User::query()->firstOrFail();
    Filament::setCurrentPanel('admin');

    // Invalid hex color must fail server-side validation
    Livewire::actingAs($admin)
        ->test(ManageThemeSettings::class)
        ->fillForm([
            'primary_color' => 'red; body { display: none; }',
        ])
        ->call('save')
        ->assertHasFormErrors(['primary_color']);

    Livewire::actingAs($admin)
        ->test(ManageThemeSettings::class)
        ->fillForm([
            'primary_color' => '#0F766E',
            'secondary_color' => '#0284C7',
            'accent_color' => '#E11D48',
            'surface_color' => '#FFFFFF',
            'text_color' => '#111827',
            'font_family' => ThemeFont::Cairo->value,
            'border_radius_style' => BorderRadiusStyle::Sharp->value,
            'enable_dark_mode_toggle' => true,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->get('/')
        ->assertOk()
        ->assertSee('--color-primary: #0F766E;', false)
        ->assertSee("'Cairo Variable'", false)
        ->assertSee('--radius-card: 0.375rem;', false)
        ->assertSee('<meta name="color-scheme" content="light dark">', false)
        ->assertSee('data-testid="theme-toggle"', false);
});

it('allows admin to manage NavigationItems in Filament, blocks unsafe URLs, and toggles visibility on public views', function (): void {
    $this->seed(DatabaseSeeder::class);
    $admin = User::query()->firstOrFail();
    Filament::setCurrentPanel('admin');

    Livewire::actingAs($admin)
        ->test(ListNavigationItems::class)
        ->assertOk();

    // Unsafe javascript: URL must be rejected
    Livewire::actingAs($admin)
        ->test(CreateNavigationItem::class)
        ->fillForm([
            'location' => NavigationLocation::Header->value,
            'label' => 'XSS Test',
            'url' => 'javascript:alert(1)',
            'sort_order' => 99,
            'is_visible' => true,
            'is_cta' => false,
            'open_in_new_tab' => false,
        ])
        ->call('create')
        ->assertHasFormErrors(['url']);

    // Create valid bilingual nav item
    $item = NavigationItem::query()->create([
        'location' => NavigationLocation::Header,
        'label' => ['ar' => 'المدونة التقنية', 'en' => 'Tech Blog'],
        'url' => '/#portfolio',
        'open_in_new_tab' => false,
        'is_cta' => false,
        'is_visible' => true,
        'sort_order' => 45,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('المدونة التقنية');

    $this->get('/en')
        ->assertOk()
        ->assertSee('Tech Blog');

    // Hiding the navigation item must flush cache and remove it from public pages
    $item->update(['is_visible' => false]);

    $this->get('/')
        ->assertOk()
        ->assertDontSee('المدونة التقنية');

    $this->get('/en')
        ->assertOk()
        ->assertDontSee('Tech Blog');
});
