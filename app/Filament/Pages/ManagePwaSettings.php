<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Models\User;
use App\Services\PwaManifestBuilder;
use App\Services\SiteShellData;
use App\Settings\PwaSettings;
use BackedEnum;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

class ManagePwaSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static ?int $navigationSort = 14;

    protected static string $settings = PwaSettings::class;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasPermission(AdminPermission::SettingsPwaManage);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Settings;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_pwa_settings_nav');
    }

    public function getTitle(): string|Htmlable
    {
        return __('ui.admin_pwa_settings_title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('ui.admin_pwa_section_status'))
                    ->columns(2)
                    ->schema([
                        Toggle::make('enabled')
                            ->label(__('ui.admin_pwa_enabled'))
                            ->helperText(__('ui.admin_pwa_enabled_helper')),
                        Toggle::make('enable_install_button')
                            ->label(__('ui.admin_pwa_enable_install_button'))
                            ->helperText(__('ui.admin_pwa_enable_install_button_helper')),
                        Toggle::make('enable_admin_pwa')
                            ->label(__('ui.admin_pwa_enable_admin_pwa'))
                            ->helperText(__('ui.admin_pwa_enable_admin_pwa_helper')),
                        Select::make('display')
                            ->label(__('ui.admin_pwa_display_mode'))
                            ->options([
                                'standalone' => __('ui.admin_pwa_display_standalone'),
                                'minimal-ui' => __('ui.admin_pwa_display_minimal_ui'),
                                'browser' => __('ui.admin_pwa_display_browser'),
                            ])
                            ->in(PwaManifestBuilder::ALLOWED_DISPLAY_MODES)
                            ->required(),
                    ]),
                Section::make(__('ui.admin_pwa_section_identity'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('app_name.ar')
                            ->label(__('ui.admin_pwa_app_name_ar'))
                            ->required()
                            ->maxLength(80),
                        TextInput::make('app_name.en')
                            ->label(__('ui.admin_pwa_app_name_en'))
                            ->required()
                            ->maxLength(80),
                        TextInput::make('short_name.ar')
                            ->label(__('ui.admin_pwa_short_name_ar'))
                            ->helperText(__('ui.admin_pwa_short_name_helper'))
                            ->required()
                            ->maxLength(30),
                        TextInput::make('short_name.en')
                            ->label(__('ui.admin_pwa_short_name_en'))
                            ->helperText(__('ui.admin_pwa_short_name_helper'))
                            ->required()
                            ->maxLength(30),
                        TextInput::make('description.ar')
                            ->label(__('ui.admin_pwa_description_ar'))
                            ->required()
                            ->maxLength(200),
                        TextInput::make('description.en')
                            ->label(__('ui.admin_pwa_description_en'))
                            ->required()
                            ->maxLength(200),
                        ColorPicker::make('theme_color')
                            ->label(__('ui.admin_pwa_theme_color'))
                            ->helperText(__('ui.admin_pwa_theme_color_helper'))
                            ->nullable()
                            ->regex('/^#[0-9A-Fa-f]{6}$/'),
                        ColorPicker::make('background_color')
                            ->label(__('ui.admin_pwa_background_color'))
                            ->helperText(__('ui.admin_pwa_background_color_helper'))
                            ->nullable()
                            ->regex('/^#[0-9A-Fa-f]{6}$/'),
                    ]),
            ]);
    }

    protected function afterSave(): void
    {
        SiteShellData::flushCache();
    }
}
