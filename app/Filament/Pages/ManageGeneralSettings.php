<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Models\User;
use App\Services\MapUrlSanitizer;
use App\Services\SafeUrlValidator;
use App\Services\SiteShellData;
use App\Settings\GeneralSettings;
use BackedEnum;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

class ManageGeneralSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 10;

    protected static string $settings = GeneralSettings::class;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasPermission(AdminPermission::SettingsGeneralManage);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Settings;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_general_settings_nav');
    }

    public function getTitle(): string|Htmlable
    {
        return __('ui.admin_general_settings_title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('GeneralSettingsTabs')
                    ->tabs([
                        Tab::make(__('ui.admin_tab_identity'))
                            ->columns(2)
                            ->schema([
                                TextInput::make('company_name.ar')
                                    ->label(__('ui.admin_company_name_ar'))
                                    ->required()
                                    ->maxLength(120),
                                TextInput::make('company_name.en')
                                    ->label(__('ui.admin_company_name_en'))
                                    ->required()
                                    ->maxLength(120),
                                TextInput::make('tagline.ar')
                                    ->label(__('ui.admin_tagline_ar'))
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('tagline.en')
                                    ->label(__('ui.admin_tagline_en'))
                                    ->required()
                                    ->maxLength(255),
                                FileUpload::make('logo_path')
                                    ->label(__('ui.admin_logo'))
                                    ->disk('public')
                                    ->directory('brand')
                                    ->visibility('public')
                                    ->image()
                                    ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                                    ->maxSize(2048),
                                FileUpload::make('favicon_path')
                                    ->label(__('ui.admin_favicon'))
                                    ->disk('public')
                                    ->directory('brand')
                                    ->visibility('public')
                                    ->image()
                                    ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                                    ->maxSize(1024),
                            ]),
                        Tab::make(__('ui.admin_tab_contact'))
                            ->columns(2)
                            ->schema([
                                TextInput::make('phone')
                                    ->label(__('ui.admin_phone'))
                                    ->required()
                                    ->maxLength(30),
                                TextInput::make('whatsapp_number')
                                    ->label(__('ui.admin_whatsapp_number'))
                                    ->required()
                                    ->maxLength(30),
                                TextInput::make('public_email')
                                    ->label(__('ui.admin_public_email'))
                                    ->helperText(__('ui.admin_public_email_help'))
                                    ->email()
                                    ->placeholder('info@tiqniacom.com')
                                    ->maxLength(150)
                                    ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                                    ->columnSpanFull(),
                                TextInput::make('whatsapp_default_message.ar')
                                    ->label(__('ui.admin_whatsapp_message_ar'))
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('whatsapp_default_message.en')
                                    ->label(__('ui.admin_whatsapp_message_en'))
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('address.ar')
                                    ->label(__('ui.admin_address_ar'))
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('address.en')
                                    ->label(__('ui.admin_address_en'))
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('working_hours.ar')
                                    ->label(__('ui.admin_working_hours_ar'))
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('working_hours.en')
                                    ->label(__('ui.admin_working_hours_en'))
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('map_embed_url')
                                    ->label(__('ui.admin_map_embed_url'))
                                    ->placeholder('https://www.google.com/maps/embed?pb=...')
                                    ->nullable()
                                    ->maxLength(1000)
                                    ->columnSpanFull()
                                    ->rule(static function (): Closure {
                                        return static function (string $attribute, mixed $value, Closure $fail): void {
                                            if ($value === null || trim((string) $value) === '') {
                                                return;
                                            }

                                            if (! app(MapUrlSanitizer::class)->isValid((string) $value)) {
                                                $fail(__('ui.validation_invalid_map_embed_url'));
                                            }
                                        };
                                    }),
                            ]),
                        Tab::make(__('ui.admin_tab_social_cta'))
                            ->schema([
                                Toggle::make('show_whatsapp_fab')
                                    ->label(__('ui.admin_show_whatsapp_fab')),
                                Toggle::make('show_mobile_action_bar')
                                    ->label(__('ui.admin_show_mobile_action_bar')),
                                Repeater::make('social_links')
                                    ->label(__('ui.admin_social_links'))
                                    ->schema([
                                        Select::make('platform')
                                            ->label(__('ui.admin_social_platform'))
                                            ->options([
                                                'facebook' => 'Facebook',
                                                'instagram' => 'Instagram',
                                                'linkedin' => 'LinkedIn',
                                                'youtube' => 'YouTube',
                                                'tiktok' => 'TikTok',
                                                'x' => 'X (Twitter)',
                                            ])
                                            ->required(),
                                        TextInput::make('url')
                                            ->label(__('ui.admin_social_url'))
                                            ->url()
                                            ->required()
                                            ->maxLength(500)
                                            ->rule(static function (): Closure {
                                                return static function (string $attribute, mixed $value, Closure $fail): void {
                                                    if (! app(SafeUrlValidator::class)->isSafeExternalUrl(is_string($value) ? $value : null)) {
                                                        $fail(__('ui.validation_invalid_external_url'));
                                                    }
                                                };
                                            }),
                                        Toggle::make('is_active')
                                            ->label(__('ui.admin_is_active'))
                                            ->default(true),
                                    ])
                                    ->columns(3)
                                    ->default([])
                                    ->reorderableWithButtons()
                                    ->collapsible(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    protected function afterSave(): void
    {
        SiteShellData::flushCache();
    }
}
