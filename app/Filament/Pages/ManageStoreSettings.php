<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Models\User;
use App\Services\SiteShellData;
use App\Settings\StoreSettings;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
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
                Section::make()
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
                    ]),
            ]);
    }

    protected function afterSave(): void
    {
        SiteShellData::flushCache();
    }
}
