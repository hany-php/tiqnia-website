<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Enums\CouponDiscountType;
use App\Filament\Resources\CouponResource\Pages\CreateCoupon;
use App\Filament\Resources\CouponResource\Pages\EditCoupon;
use App\Filament\Resources\CouponResource\Pages\ListCoupons;
use App\Models\Coupon;
use App\Models\Product;
use App\Services\CouponService;
use App\Settings\StoreSettings;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

class CouponResource extends Resource
{
    use Translatable;

    protected static ?string $model = Coupon::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?int $navigationSort = 24;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Catalog;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_coupons_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_coupon_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_coupons_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        TextInput::make('code')
                            ->label(__('ui.admin_coupon_code'))
                            ->helperText(static fn (): string => __('ui.admin_coupon_code_helper').' '.__('ui.admin_coupon_code_prefix_hint', [
                                'prefix' => ($prefix = app(StoreSettings::class)->resolvedCouponPrefix()) !== ''
                                    ? $prefix
                                    : __('ui.admin_coupon_prefix_none'),
                            ]))
                            ->default(static fn (): string => app(CouponService::class)->generateUniqueCode())
                            ->suffixAction(
                                Action::make('generateCouponCode')
                                    ->icon(Heroicon::OutlinedSparkles)
                                    ->tooltip(__('ui.admin_coupon_generate_code'))
                                    ->action(static function (Set $set): void {
                                        $set('code', app(CouponService::class)->generateUniqueCode());
                                    }),
                            )
                            ->required()
                            ->minLength(3)
                            ->maxLength(40)
                            ->regex('/^[A-Za-z0-9_-]{3,40}$/')
                            ->dehydrateStateUsing(static fn (?string $state): string => mb_strtoupper(trim((string) $state)))
                            ->unique(ignoreRecord: true),
                        TextInput::make('name')
                            ->label(__('ui.admin_coupon_name'))
                            ->required()
                            ->maxLength(120),
                        Select::make('discount_type')
                            ->label(__('ui.admin_coupon_discount_type'))
                            ->options(CouponDiscountType::options())
                            ->required()
                            ->live()
                            ->default(CouponDiscountType::Percent->value),
                        TextInput::make('discount_value')
                            ->label(fn ($get): string => $get('discount_type') === CouponDiscountType::Fixed->value
                                ? __('ui.admin_coupon_discount_value_fixed')
                                : __('ui.admin_coupon_discount_value_percent'))
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->maxValue(fn ($get): int => $get('discount_type') === CouponDiscountType::Fixed->value ? 1000000 : 100)
                            ->formatStateUsing(static function ($state, $get): float|int {
                                if ($get('discount_type') === CouponDiscountType::Fixed->value) {
                                    return ((int) $state) / 100;
                                }

                                return (int) $state;
                            })
                            ->dehydrateStateUsing(static function ($state, $get): int {
                                if ($get('discount_type') === CouponDiscountType::Fixed->value) {
                                    return (int) round(((float) $state) * 100);
                                }

                                return (int) $state;
                            }),
                        TextInput::make('max_discount')
                            ->label(__('ui.admin_coupon_max_discount'))
                            ->helperText(__('ui.admin_coupon_max_discount_helper'))
                            ->prefix(__('ui.admin_currency_egp'))
                            ->numeric()
                            ->minValue(1)
                            ->nullable()
                            ->visible(fn ($get): bool => $get('discount_type') === CouponDiscountType::Percent->value)
                            ->formatStateUsing(static fn ($state): ?float => $state === null ? null : ((int) $state) / 100)
                            ->dehydrateStateUsing(static fn ($state): ?int => $state === null || $state === '' ? null : (int) round(((float) $state) * 100)),
                        TextInput::make('min_order_subtotal')
                            ->label(__('ui.admin_coupon_min_subtotal'))
                            ->prefix(__('ui.admin_currency_egp'))
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required()
                            ->formatStateUsing(static fn ($state): float => ((int) $state) / 100)
                            ->dehydrateStateUsing(static fn ($state): int => (int) round(((float) $state) * 100)),
                        TextInput::make('max_uses')
                            ->label(__('ui.admin_coupon_max_uses'))
                            ->helperText(__('ui.admin_coupon_unlimited_helper'))
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->nullable(),
                        TextInput::make('max_uses_per_customer')
                            ->label(__('ui.admin_coupon_max_uses_customer'))
                            ->helperText(__('ui.admin_coupon_unlimited_helper'))
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->nullable(),
                        DateTimePicker::make('starts_at')
                            ->label(__('ui.admin_coupon_starts_at'))
                            ->nullable(),
                        DateTimePicker::make('expires_at')
                            ->label(__('ui.admin_coupon_expires_at'))
                            ->nullable(),
                        Toggle::make('is_active')
                            ->label(__('ui.admin_is_active'))
                            ->default(true),
                        TextInput::make('used_count')
                            ->label(__('ui.admin_coupon_used_count'))
                            ->disabled()
                            ->dehydrated(false)
                            ->default(0),
                    ]),
                Section::make(__('ui.admin_coupon_scope_section'))
                    ->columns(1)
                    ->schema([
                        Toggle::make('applies_to_all_products')
                            ->label(__('ui.admin_coupon_applies_all'))
                            ->helperText(__('ui.admin_coupon_applies_all_helper'))
                            ->default(true)
                            ->live(),
                        Select::make('products')
                            ->label(__('ui.admin_coupon_products'))
                            ->helperText(__('ui.admin_coupon_products_helper'))
                            ->relationship('products', 'slug')
                            ->getOptionLabelFromRecordUsing(
                                static fn (Product $product): string => (string) $product->getTranslation('name', app()->getLocale(), true),
                            )
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->visible(fn ($get): bool => ! (bool) $get('applies_to_all_products'))
                            ->required(fn ($get): bool => ! (bool) $get('applies_to_all_products')),
                    ]),
            ]);
    }

    /**
     * @return Builder<Coupon>
     */
    public static function getEloquentQuery(): Builder
    {
        return Coupon::query()->withCount('products');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label(__('ui.admin_coupon_code'))
                    ->searchable()
                    ->copyable()
                    ->weight('bold'),
                TextColumn::make('name')
                    ->label(__('ui.admin_coupon_name'))
                    ->searchable(),
                TextColumn::make('discount_type')
                    ->label(__('ui.admin_coupon_discount_type'))
                    ->badge(),
                TextColumn::make('applies_to_all_products')
                    ->label(__('ui.admin_coupon_scope_col'))
                    ->badge()
                    ->color(static fn (bool $state): string => $state ? 'success' : 'info')
                    ->formatStateUsing(static fn (bool $state, Coupon $record): string => $state
                        ? __('ui.admin_coupon_scope_all_badge')
                        : __('ui.admin_coupon_scope_products_badge', [
                            'count' => (int) ($record->getAttribute('products_count') ?? $record->products()->count()),
                        ])),
                TextColumn::make('discount_value')
                    ->label(__('ui.admin_coupon_value_col'))
                    ->formatStateUsing(static function ($state, Coupon $record): string {
                        if ($record->discount_type === CouponDiscountType::Percent) {
                            return ((int) $state).'%';
                        }

                        return Money::format((int) $state, app()->getLocale());
                    }),
                TextColumn::make('used_count')
                    ->label(__('ui.admin_coupon_usage_col'))
                    ->formatStateUsing(static fn ($state, Coupon $record): string => $record->max_uses !== null
                        ? ((int) $state).' / '.$record->max_uses
                        : (string) ((int) $state))
                    ->sortable(),
                TextColumn::make('expires_at')
                    ->label(__('ui.admin_coupon_expires_at'))
                    ->dateTime('Y-m-d H:i')
                    ->placeholder('—')
                    ->sortable(),
                ToggleColumn::make('is_active')
                    ->label(__('ui.admin_is_active'))
                    ->disabled(static fn (?Coupon $record): bool => $record === null || ! auth()->user()?->can('update', $record))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('discount_type')
                    ->label(__('ui.admin_coupon_discount_type'))
                    ->options(CouponDiscountType::options()),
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
            'index' => ListCoupons::route('/'),
            'create' => CreateCoupon::route('/create'),
            'edit' => EditCoupon::route('/{record}/edit'),
        ];
    }
}
