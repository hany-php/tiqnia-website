<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Models\User;
use App\Services\MaterialSymbolCatalog;
use App\Services\SiteShellData;
use App\Settings\StoreSettings;
use BackedEnum;
use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

class ManageStoreSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?int $navigationSort = 13;

    protected static string $settings = StoreSettings::class;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasPermission(AdminPermission::SettingsStoreManage);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Settings;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_store_settings_nav');
    }

    public function getTitle(): string|Htmlable
    {
        return __('ui.admin_store_settings_title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('StoreSettingsTabs')
                    ->tabs([
                        Tab::make(__('ui.admin_store_tab_operations'))
                            ->icon(Heroicon::OutlinedTruck)
                            ->schema([
                                Section::make(__('ui.admin_store_section_delivery_stock'))
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('tahta_delivery_fee')
                                            ->label(__('ui.admin_store_delivery_fee'))
                                            ->helperText(__('ui.admin_store_delivery_fee_helper'))
                                            ->prefix(__('ui.admin_currency_egp'))
                                            ->numeric()
                                            ->minValue(0)
                                            ->required()
                                            ->formatStateUsing(static fn ($state): float => ((int) $state) / 100)
                                            ->dehydrateStateUsing(static fn ($state): int => (int) round(((float) $state) * 100)),
                                        TextInput::make('low_stock_threshold')
                                            ->label(__('ui.admin_store_low_stock_threshold'))
                                            ->helperText(__('ui.admin_store_low_stock_threshold_helper'))
                                            ->numeric()
                                            ->integer()
                                            ->minValue(0)
                                            ->maxValue(100)
                                            ->required(),
                                        TagsInput::make('shipping_carriers')
                                            ->label(__('ui.admin_store_shipping_carriers'))
                                            ->helperText(__('ui.admin_store_shipping_carriers_helper'))
                                            ->splitKeys(['Enter', ','])
                                            ->nestedRecursiveRules(['string', 'max:80'])
                                            ->columnSpanFull(),
                                        TextInput::make('return_window_days')
                                            ->label(__('ui.admin_store_return_window_days'))
                                            ->helperText(__('ui.admin_store_return_window_days_helper'))
                                            ->numeric()
                                            ->integer()
                                            ->minValue(1)
                                            ->maxValue(90)
                                            ->required(),
                                        TextInput::make('review_request_days')
                                            ->label(__('ui.admin_store_review_request_days'))
                                            ->helperText(__('ui.admin_store_review_request_days_helper'))
                                            ->numeric()
                                            ->integer()
                                            ->minValue(1)
                                            ->maxValue(60)
                                            ->required(),
                                        Toggle::make('status_emails_enabled')
                                            ->label(__('ui.admin_store_status_emails_enabled')),
                                        Toggle::make('review_request_enabled')
                                            ->label(__('ui.admin_store_review_request_enabled')),
                                        TextInput::make('coupon_code_prefix')
                                            ->label(__('ui.admin_store_coupon_prefix'))
                                            ->helperText(__('ui.admin_store_coupon_prefix_helper'))
                                            ->maxLength(12)
                                            ->regex('/^[A-Za-z0-9_-]*$/')
                                            ->dehydrateStateUsing(static fn (?string $state): string => strtoupper(trim((string) $state))),
                                        Toggle::make('enable_cart')
                                            ->label(__('ui.admin_store_enable_cart'))
                                            ->helperText(__('ui.admin_store_enable_cart_helper')),
                                        Toggle::make('enable_whatsapp_inquiry')
                                            ->label(__('ui.admin_store_enable_whatsapp'))
                                            ->helperText(__('ui.admin_store_enable_whatsapp_helper')),
                                        Toggle::make('enable_customer_accounts')
                                            ->label(__('ui.admin_store_enable_customer_accounts'))
                                            ->helperText(__('ui.admin_store_enable_customer_accounts_helper')),
                                        Toggle::make('allow_guest_checkout')
                                            ->label(__('ui.admin_store_allow_guest_checkout'))
                                            ->helperText(__('ui.admin_store_allow_guest_checkout_helper')),
                                    ]),
                            ]),

                        Tab::make(__('ui.admin_store_tab_hero_categories'))
                            ->icon(Heroicon::OutlinedSparkles)
                            ->schema([
                                Section::make(__('ui.admin_store_section_hero'))
                                    ->columns(2)
                                    ->schema([
                                        Toggle::make('show_hero_banner')
                                            ->label(__('ui.admin_store_show_hero_banner'))
                                            ->columnSpanFull(),
                                        TextInput::make('hero_badge.ar')
                                            ->label(__('ui.admin_store_hero_badge_ar'))
                                            ->maxLength(120),
                                        TextInput::make('hero_badge.en')
                                            ->label(__('ui.admin_store_hero_badge_en'))
                                            ->maxLength(120),
                                        TextInput::make('hero_title.ar')
                                            ->label(__('ui.admin_store_hero_title_ar'))
                                            ->required()
                                            ->maxLength(120),
                                        TextInput::make('hero_title.en')
                                            ->label(__('ui.admin_store_hero_title_en'))
                                            ->required()
                                            ->maxLength(120),
                                        Textarea::make('hero_subtitle.ar')
                                            ->label(__('ui.admin_store_hero_subtitle_ar'))
                                            ->rows(2)
                                            ->maxLength(300),
                                        Textarea::make('hero_subtitle.en')
                                            ->label(__('ui.admin_store_hero_subtitle_en'))
                                            ->rows(2)
                                            ->maxLength(300),
                                        Toggle::make('show_hero_search')
                                            ->label(__('ui.admin_store_show_hero_search')),
                                        Toggle::make('show_trust_badges')
                                            ->label(__('ui.admin_store_show_trust_badges')),
                                        Toggle::make('show_category_strip')
                                            ->label(__('ui.admin_store_show_category_strip')),
                                        Toggle::make('hide_empty_categories')
                                            ->label(__('ui.admin_store_hide_empty_categories')),
                                    ]),
                                Section::make(__('ui.admin_store_section_trust_badges'))
                                    ->description(__('ui.admin_store_section_trust_badges_desc'))
                                    ->schema([
                                        Repeater::make('trust_badges')
                                            ->label(__('ui.admin_store_trust_badges_label'))
                                            ->reorderable()
                                            ->reorderableWithButtons()
                                            ->reorderableWithDragAndDrop()
                                            ->collapsible()
                                            ->cloneable()
                                            ->itemLabel(static fn (array $state): ?string => is_string($state['label_ar'] ?? null) && $state['label_ar'] !== ''
                                                ? $state['label_ar']
                                                : (is_string($state['label_en'] ?? null) ? $state['label_en'] : null))
                                            ->columns(3)
                                            ->schema([
                                                Select::make('icon')
                                                    ->label(__('ui.admin_item_icon'))
                                                    ->options(static fn (): array => MaterialSymbolCatalog::trustBadgeDefaultOptions())
                                                    ->getSearchResultsUsing(static fn (string $search): array => MaterialSymbolCatalog::searchSymbolOptions($search))
                                                    ->getOptionLabelUsing(static fn ($value): ?string => is_string($value) ? MaterialSymbolCatalog::labelHtmlForSymbol($value) : null)
                                                    ->allowHtml()
                                                    ->searchable()
                                                    ->required()
                                                    ->rule(static function (): Closure {
                                                        return static function (string $attribute, mixed $value, Closure $fail): void {
                                                            if (! is_string($value) || ! MaterialSymbolCatalog::exists($value)) {
                                                                $fail(__('ui.admin_placeholder_icon_invalid'));
                                                            }
                                                        };
                                                    }),
                                                TextInput::make('label_ar')
                                                    ->label(__('ui.admin_store_badge_ar'))
                                                    ->required()
                                                    ->maxLength(80),
                                                TextInput::make('label_en')
                                                    ->label(__('ui.admin_store_badge_en'))
                                                    ->required()
                                                    ->maxLength(80),
                                            ]),
                                    ]),
                            ]),

                        Tab::make(__('ui.admin_store_tab_filters'))
                            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                            ->schema([
                                Section::make(__('ui.admin_store_section_filter_layout'))
                                    ->columns(2)
                                    ->schema([
                                        Toggle::make('show_filters_sidebar')
                                            ->label(__('ui.admin_store_show_filters_sidebar'))
                                            ->helperText(__('ui.admin_store_show_filters_sidebar_helper')),
                                        Select::make('sidebar_position')
                                            ->label(__('ui.admin_store_sidebar_position'))
                                            ->options([
                                                'start' => __('ui.admin_store_sidebar_start'),
                                                'end' => __('ui.admin_store_sidebar_end'),
                                            ])
                                            ->required(),
                                    ]),
                                Section::make(__('ui.admin_store_section_filter_blocks'))
                                    ->description(__('ui.admin_store_section_filter_blocks_desc'))
                                    ->schema([
                                        Repeater::make('filter_blocks')
                                            ->label(__('ui.admin_store_filter_blocks_label'))
                                            ->reorderable()
                                            ->reorderableWithButtons()
                                            ->reorderableWithDragAndDrop()
                                            ->collapsible()
                                            ->itemLabel(static function (array $state): ?string {
                                                $type = is_string($state['type'] ?? null) ? $state['type'] : '';
                                                $custom = is_string($state['title_ar'] ?? null) && trim($state['title_ar']) !== ''
                                                    ? trim($state['title_ar'])
                                                    : null;

                                                if ($custom !== null) {
                                                    return $custom;
                                                }

                                                return match ($type) {
                                                    'model' => __('ui.store_filter_model'),
                                                    'brand' => __('ui.store_filter_brand'),
                                                    'category' => __('ui.store_filter_category'),
                                                    'price' => __('ui.store_filter_price'),
                                                    'availability' => __('ui.store_filter_availability'),
                                                    default => null,
                                                };
                                            })
                                            ->columns(5)
                                            ->schema([
                                                Select::make('type')
                                                    ->label(__('ui.admin_store_filter_block_type'))
                                                    ->options([
                                                        'model' => __('ui.store_filter_model'),
                                                        'brand' => __('ui.store_filter_brand'),
                                                        'category' => __('ui.store_filter_category'),
                                                        'price' => __('ui.store_filter_price'),
                                                        'availability' => __('ui.store_filter_availability'),
                                                    ])
                                                    ->required(),
                                                Toggle::make('enabled')
                                                    ->label(__('ui.admin_is_visible'))
                                                    ->default(true),
                                                Toggle::make('default_open')
                                                    ->label(__('ui.admin_store_filter_default_open'))
                                                    ->default(true),
                                                TextInput::make('title_ar')
                                                    ->label(__('ui.admin_store_filter_custom_title_ar'))
                                                    ->placeholder(__('ui.admin_placeholder_icon_auto_short'))
                                                    ->maxLength(80),
                                                TextInput::make('title_en')
                                                    ->label(__('ui.admin_store_filter_custom_title_en'))
                                                    ->placeholder(__('ui.admin_placeholder_icon_auto_short'))
                                                    ->maxLength(80),
                                            ]),
                                    ]),
                                Section::make(__('ui.admin_store_section_price_presets'))
                                    ->description(__('ui.admin_store_section_price_presets_desc'))
                                    ->schema([
                                        Repeater::make('price_presets')
                                            ->label(__('ui.admin_store_price_presets_label'))
                                            ->reorderable()
                                            ->reorderableWithButtons()
                                            ->reorderableWithDragAndDrop()
                                            ->collapsible()
                                            ->itemLabel(static fn (array $state): ?string => is_string($state['label_ar'] ?? null) && $state['label_ar'] !== ''
                                                ? $state['label_ar']
                                                : (is_string($state['label_en'] ?? null) ? $state['label_en'] : null))
                                            ->columns(4)
                                            ->schema([
                                                TextInput::make('label_ar')
                                                    ->label(__('ui.admin_store_badge_ar'))
                                                    ->required()
                                                    ->maxLength(60),
                                                TextInput::make('label_en')
                                                    ->label(__('ui.admin_store_badge_en'))
                                                    ->required()
                                                    ->maxLength(60),
                                                TextInput::make('min_egp')
                                                    ->label(__('ui.store_filter_price_min'))
                                                    ->numeric()
                                                    ->integer()
                                                    ->minValue(0)
                                                    ->nullable(),
                                                TextInput::make('max_egp')
                                                    ->label(__('ui.store_filter_price_max'))
                                                    ->numeric()
                                                    ->integer()
                                                    ->minValue(0)
                                                    ->nullable(),
                                            ]),
                                    ]),
                            ]),

                        Tab::make(__('ui.admin_store_tab_catalog_cards'))
                            ->icon(Heroicon::OutlinedSquares2x2)
                            ->schema([
                                Section::make(__('ui.admin_store_section_grid_style'))
                                    ->columns(2)
                                    ->schema([
                                        Select::make('products_per_page')
                                            ->label(__('ui.admin_store_products_per_page'))
                                            ->options([
                                                12 => '12',
                                                24 => '24',
                                                36 => '36',
                                                48 => '48',
                                            ])
                                            ->required(),
                                        Select::make('desktop_columns')
                                            ->label(__('ui.admin_store_desktop_columns'))
                                            ->options([
                                                2 => __('ui.admin_store_cols_2'),
                                                3 => __('ui.admin_store_cols_3'),
                                                4 => __('ui.admin_store_cols_4'),
                                            ])
                                            ->required(),
                                        Select::make('default_sort')
                                            ->label(__('ui.admin_store_default_sort'))
                                            ->options([
                                                'default' => __('ui.store_sort_default'),
                                                'price_asc' => __('ui.store_sort_price_asc'),
                                                'price_desc' => __('ui.store_sort_price_desc'),
                                                'newest' => __('ui.store_sort_newest'),
                                                'name_asc' => __('ui.store_sort_name_asc'),
                                            ])
                                            ->required(),
                                        Select::make('card_style')
                                            ->label(__('ui.admin_store_card_style'))
                                            ->options([
                                                'elevated' => __('ui.admin_store_card_style_elevated'),
                                                'bordered' => __('ui.admin_store_card_style_bordered'),
                                                'compact' => __('ui.admin_store_card_style_compact'),
                                            ])
                                            ->required(),
                                        Select::make('placeholder_style')
                                            ->label(__('ui.admin_store_placeholder_style'))
                                            ->options([
                                                'illustrated' => __('ui.admin_store_placeholder_illustrated'),
                                                'minimal_icon' => __('ui.admin_store_placeholder_minimal'),
                                            ])
                                            ->required(),
                                    ]),
                                Section::make(__('ui.admin_store_section_card_elements'))
                                    ->columns(2)
                                    ->schema([
                                        Toggle::make('show_card_brand_badge')
                                            ->label(__('ui.admin_store_show_card_brand')),
                                        Toggle::make('show_card_sku')
                                            ->label(__('ui.admin_store_show_card_sku')),
                                        Toggle::make('show_card_stock_badge')
                                            ->label(__('ui.admin_store_show_card_stock')),
                                        Toggle::make('show_related_products')
                                            ->label(__('ui.admin_store_show_related_products')),
                                    ]),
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
