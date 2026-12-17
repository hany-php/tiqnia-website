<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Filament\Resources\ShippingZoneResource\Pages\CreateShippingZone;
use App\Filament\Resources\ShippingZoneResource\Pages\EditShippingZone;
use App\Filament\Resources\ShippingZoneResource\Pages\ListShippingZones;
use App\Filament\Support\SortableColumns;
use App\Models\ShippingZone;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

class ShippingZoneResource extends Resource
{
    use Translatable;

    protected static ?string $model = ShippingZone::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?int $navigationSort = 23;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Catalog;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_shipping_zones_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_shipping_zone_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_shipping_zones_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('ui.admin_shipping_zone_name'))
                            ->required()
                            ->maxLength(120),
                        TextInput::make('slug')
                            ->label(__('ui.admin_page_slug'))
                            ->required()
                            ->regex('/^[a-z0-9-]+$/')
                            ->unique(ignoreRecord: true)
                            ->maxLength(100),
                        TextInput::make('fee')
                            ->label(__('ui.admin_shipping_zone_fee'))
                            ->helperText(__('ui.admin_shipping_zone_fee_helper'))
                            ->prefix(__('ui.admin_currency_egp'))
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required()
                            ->formatStateUsing(static fn ($state): float => ((int) $state) / 100)
                            ->dehydrateStateUsing(static fn ($state): int => (int) round(((float) $state) * 100)),
                        TextInput::make('free_shipping_threshold')
                            ->label(__('ui.admin_shipping_zone_free_threshold'))
                            ->helperText(__('ui.admin_shipping_zone_free_threshold_helper'))
                            ->prefix(__('ui.admin_currency_egp'))
                            ->numeric()
                            ->minValue(0)
                            ->nullable()
                            ->formatStateUsing(static fn ($state): ?float => $state === null ? null : ((int) $state) / 100)
                            ->dehydrateStateUsing(static fn ($state): ?int => $state === null || $state === '' ? null : (int) round(((float) $state) * 100)),
                        TextInput::make('estimated_delivery')
                            ->label(__('ui.admin_shipping_zone_eta'))
                            ->helperText(__('ui.admin_shipping_zone_eta_helper'))
                            ->maxLength(120),
                        Toggle::make('is_active')
                            ->label(__('ui.admin_is_active'))
                            ->default(true),
                        SortableColumns::formInput(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return SortableColumns::configureTable($table)
            ->columns([
                TextColumn::make('name')
                    ->label(__('ui.admin_shipping_zone_name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->label(__('ui.admin_page_slug'))
                    ->searchable(),
                TextColumn::make('fee')
                    ->label(__('ui.admin_shipping_zone_fee'))
                    ->formatStateUsing(static fn ($state): string => (int) $state === 0
                        ? __('ui.store_delivery_free')
                        : Money::format((int) $state, app()->getLocale()))
                    ->sortable(),
                TextColumn::make('free_shipping_threshold')
                    ->label(__('ui.admin_shipping_zone_free_threshold'))
                    ->formatStateUsing(static fn ($state): string => $state === null
                        ? '—'
                        : Money::format((int) $state, app()->getLocale()))
                    ->placeholder('—'),
                TextColumn::make('estimated_delivery')
                    ->label(__('ui.admin_shipping_zone_eta'))
                    ->placeholder('—')
                    ->toggleable(),
                ToggleColumn::make('is_active')
                    ->label(__('ui.admin_is_active'))
                    ->disabled(static fn (?ShippingZone $record): bool => $record === null || ! auth()->user()?->can('update', $record))
                    ->sortable(),
                SortableColumns::tableColumn(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label(__('ui.admin_is_active')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShippingZones::route('/'),
            'create' => CreateShippingZone::route('/create'),
            'edit' => EditShippingZone::route('/{record}/edit'),
        ];
    }
}
