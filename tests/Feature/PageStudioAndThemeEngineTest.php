<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Enums\PageBlockType;
use App\Filament\Resources\PageResource\Pages\PageStudio;
use App\Models\Page;
use App\Models\User;
use App\Services\ThemeCssGenerator;
use App\Settings\ThemeSettings;
use Database\Seeders\DatabaseSeeder;
use Livewire\Livewire;

it('generates sanitized Odoo-style theme CSS tokens and curated presets', function (): void {
    $generator = app(ThemeCssGenerator::class);

    $css = $generator->generateFromRaw(
        primaryColor: '#0F4C81',
        secondaryColor: '#0284C7',
        accentColor: '#F59E0B',
        surfaceColor: '#F8FAFC',
        textColor: '#0F172A',
        fontFamily: 'cairo',
        borderRadiusStyle: 'rounded',
        pageLayout: 'boxed',
        bodyFontSize: 99,
        bodyLineHeight: 'invalid',
        headingFontFamily: 'ibm_plex_sans_arabic',
        headingScale: 'large',
        buttonRadius: '9999',
        inputBorderWidth: 5,
        inputRadius: '16',
        successColor: 'bad-color',
        errorColor: '#DC2626',
    );

    expect($css)
        ->toContain('--color-primary: #0F4C81;')
        ->toContain('--tiqnia-container-max: 1320px;')
        ->toContain('--tiqnia-body-size: 20px;')
        ->toContain('--tiqnia-body-leading: 1.6;')
        ->toContain('--radius-button: 9999px;')
        ->toContain('--tiqnia-input-border-width: 2px;')
        ->toContain('--color-success: #065F46;')
        ->toContain('--color-error: #DC2626;');
});

it('supports visual PageStudio editing, undo/redo, live draft preview, and theme presets', function (): void {
    $this->seed(DatabaseSeeder::class);

    $page = Page::query()->where('slug', 'about')->firstOrFail();
    $initialCount = count($page->getTranslation('sections', 'ar'));

    $viewer = User::factory()->withPermissions([AdminPermission::PagesView->value])->create();
    $this->actingAs($viewer)
        ->get(route('admin.pages.studio-preview', ['page' => $page->id]))
        ->assertForbidden();

    $admin = User::factory()->create(['is_super_admin' => true]);
    $this->actingAs($admin);

    $component = Livewire::test(PageStudio::class, ['record' => $page->getRouteKey()])
        ->assertOk()
        ->call('addBlock', PageBlockType::StoreProducts->value)
        ->assertSet('activeTab', 'customize')
        ->assertSet('selectedIndex', $initialCount);

    // Live draft preview reflects the unsaved added block before saving
    $this->get($component->instance()->previewUrl())
        ->assertOk()
        ->assertSee('data-studio-section="'.$initialCount.'"', false)
        ->assertSee('data-block-type="store_products"', false);

    // Undo removes the unsaved block, Redo restores it
    $component->call('undo')
        ->assertCount('sections', $initialCount)
        ->call('redo')
        ->assertCount('sections', $initialCount + 1)
        ->call('save');

    expect(count($page->fresh()->getTranslation('sections', 'ar')))->toBe($initialCount + 1);

    // Apply and save theme preset inside studio
    $component->call('applyThemePreset', 'emerald_pro')
        ->call('saveTheme');

    /** @var ThemeSettings $theme */
    $theme = app(ThemeSettings::class);
    expect($theme->primary_color)->toBe('#065F46');
});
