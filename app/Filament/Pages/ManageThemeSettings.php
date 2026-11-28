<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Enums\BorderRadiusStyle;
use App\Enums\ThemeFont;
use App\Models\User;
use App\Services\SiteShellData;
use App\Services\ThemeCssGenerator;
use App\Settings\ThemeSettings;
use BackedEnum;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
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
        $presetOptions = collect(ThemeCssGenerator::presets())
            ->mapWithKeys(static fn (array $preset, string $key): array => [$key => $preset['label']])
            ->all();
        $presetOptions['custom'] = __('ui.admin_theme_preset_custom');

        return $schema
            ->components([
                Section::make(__('ui.admin_theme_colors_section'))
                    ->columns(2)
                    ->schema([
                        Select::make('color_preset')
                            ->label(__('ui.admin_theme_color_preset'))
                            ->options($presetOptions)
                            ->live()
                            ->afterStateUpdated(static function (?string $state, Set $set): void {
                                $presets = ThemeCssGenerator::presets();
                                if ($state !== null && isset($presets[$state])) {
                                    $set('primary_color', $presets[$state]['primary']);
                                    $set('secondary_color', $presets[$state]['secondary']);
                                    $set('accent_color', $presets[$state]['accent']);
                                    $set('surface_color', $presets[$state]['surface']);
                                    $set('text_color', $presets[$state]['text']);
                                }
                            })
                            ->columnSpanFull(),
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
                        ColorPicker::make('success_color')
                            ->label(__('ui.admin_theme_success_color'))
                            ->required()
                            ->regex('/^#[0-9A-Fa-f]{6}$/'),
                        ColorPicker::make('error_color')
                            ->label(__('ui.admin_theme_error_color'))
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
                        Select::make('heading_font_family')
                            ->label(__('ui.admin_theme_heading_font'))
                            ->options(['inherit' => __('ui.admin_theme_inherit_font')] + ThemeFont::options())
                            ->required(),
                        Select::make('body_font_size')
                            ->label(__('ui.admin_theme_body_font_size'))
                            ->options([
                                14 => '14px',
                                15 => '15px',
                                16 => '16px',
                                17 => '17px',
                                18 => '18px',
                            ])
                            ->required(),
                        Select::make('body_line_height')
                            ->label(__('ui.admin_theme_body_line_height'))
                            ->options([
                                '1.4' => '1.4',
                                '1.5' => '1.5',
                                '1.6' => '1.6',
                                '1.75' => '1.75',
                                '1.9' => '1.9',
                            ])
                            ->required(),
                        Select::make('heading_scale')
                            ->label(__('ui.admin_theme_heading_scale'))
                            ->options([
                                'compact' => __('ui.admin_flex_padding_compact'),
                                'normal' => __('ui.admin_flex_padding_normal'),
                                'large' => __('ui.admin_flex_padding_spacious'),
                            ])
                            ->required(),
                        Select::make('page_layout')
                            ->label(__('ui.admin_theme_page_layout'))
                            ->options([
                                'full' => __('ui.admin_theme_layout_full'),
                                'boxed' => __('ui.admin_theme_layout_boxed'),
                            ])
                            ->required(),
                        Toggle::make('enable_dark_mode_toggle')
                            ->label(__('ui.admin_enable_dark_mode_toggle'))
                            ->columnSpanFull(),
                    ]),
                Section::make(__('ui.admin_theme_components_section'))
                    ->columns(2)
                    ->schema([
                        Select::make('border_radius_style')
                            ->label(__('ui.admin_border_radius_style'))
                            ->options(BorderRadiusStyle::options())
                            ->required(),
                        Select::make('button_radius')
                            ->label(__('ui.admin_theme_button_radius'))
                            ->options([
                                '0' => '0px',
                                '6' => '6px',
                                '12' => '12px',
                                '9999' => __('ui.admin_theme_pill_radius'),
                            ])
                            ->required(),
                        Select::make('button_style')
                            ->label(__('ui.admin_widget_button_style'))
                            ->options([
                                'filled' => __('ui.admin_widget_btn_primary'),
                                'outline' => __('ui.admin_widget_btn_outline'),
                                'soft' => __('ui.admin_theme_btn_soft'),
                            ])
                            ->required(),
                        Select::make('link_style')
                            ->label(__('ui.admin_theme_link_style'))
                            ->options([
                                'hover_underline' => __('ui.admin_theme_link_hover'),
                                'always_underline' => __('ui.admin_theme_link_always'),
                                'none' => __('ui.admin_theme_link_none'),
                            ])
                            ->required(),
                        Select::make('input_radius')
                            ->label(__('ui.admin_theme_input_radius'))
                            ->options([
                                '0' => '0px',
                                '6' => '6px',
                                '10' => '10px',
                                '16' => '16px',
                            ])
                            ->required(),
                        Select::make('input_border_width')
                            ->label(__('ui.admin_theme_input_border_width'))
                            ->options([
                                1 => '1px',
                                2 => '2px',
                            ])
                            ->required(),
                    ]),
            ]);
    }

    protected function afterSave(): void
    {
        SiteShellData::flushCache();
    }
}
