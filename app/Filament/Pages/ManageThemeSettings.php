<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Enums\BorderRadiusStyle;
use App\Enums\ThemeFont;
use App\Models\User;
use App\Services\SiteShellData;
use App\Settings\ThemeSettings;
use BackedEnum;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

class ManageThemeSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static ?int $navigationSort = 11;

    protected static string $settings = ThemeSettings::class;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasPermission(AdminPermission::SettingsThemeManage);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Settings;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_theme_settings_nav');
    }

    public function getTitle(): string|Htmlable
    {
        return __('ui.admin_theme_settings_title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('ui.admin_theme_colors_section'))
                    ->columns(2)
                    ->schema([
                        ColorPicker::make('primary_color')
                            ->label(__('ui.admin_primary_color'))
                            ->required()
                            ->regex('/^#[0-9A-Fa-f]{6}$/'),
                        ColorPicker::make('secondary_color')
                            ->label(__('ui.admin_secondary_color'))
                            ->required()
                            ->regex('/^#[0-9A-Fa-f]{6}$/'),
                        ColorPicker::make('accent_color')
                            ->label(__('ui.admin_accent_color'))
                            ->required()
                            ->regex('/^#[0-9A-Fa-f]{6}$/'),
                        ColorPicker::make('surface_color')
                            ->label(__('ui.admin_surface_color'))
                            ->required()
                            ->regex('/^#[0-9A-Fa-f]{6}$/'),
                        ColorPicker::make('text_color')
                            ->label(__('ui.admin_text_color'))
                            ->required()
                            ->regex('/^#[0-9A-Fa-f]{6}$/'),
                    ]),
                Section::make(__('ui.admin_theme_typography_section'))
                    ->columns(2)
                    ->schema([
                        Select::make('font_family')
                            ->label(__('ui.admin_font_family'))
                            ->options(ThemeFont::options())
                            ->required(),
                        Select::make('border_radius_style')
                            ->label(__('ui.admin_border_radius_style'))
                            ->options(BorderRadiusStyle::options())
                            ->required(),
                        Toggle::make('enable_dark_mode_toggle')
                            ->label(__('ui.admin_enable_dark_mode_toggle'))
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    protected function afterSave(): void
    {
        SiteShellData::flushCache();
    }
}
