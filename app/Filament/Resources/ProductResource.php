<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Filament\Pages\ImportStoreInventory;
use App\Filament\Resources\ProductResource\Pages\CreateProduct;
use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Filament\Resources\ProductResource\Pages\ListProducts;
use App\Filament\Support\SortableColumns;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\StoreInventoryExcelService;
use App\Settings\StoreSettings;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

// Target path in repo: app/Filament/Resources/ProductResource.php
// Pattern copied from App\Filament\Resources\ProjectResource (Tabs form,
// SpatieMediaLibraryFileUpload, SortableColumns, viewPublic action).
//
// MONEY: the database stores piasters, but the form shows EGP. The two
// price fields convert with formatStateUsing (piasters -> EGP on load)
// and dehydrateStateUsing (EGP -> piasters on save). Verify both hooks
// against Filament 5.11 at build time — see README "could NOT verify".
// cost_price is admin-only; it never leaves this resource.

class ProductResource extends Resource
{
    use Translatable;

    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    // TODO (verify at build time): confirm against the existing resources'
    // navigationSort values. Only ProjectResource (15) was verified.
    protected static ?int $navigationSort = 20;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Catalog;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_products_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_product_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_products_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('ProductTabs')
                    ->tabs([
                        Tab::make(__('ui.admin_tab_product_details'))
                            ->schema([
                                Section::make()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('name')
                                            ->label(__('ui.admin_item_title'))
                                            ->required()
                                            ->maxLength(200),
                                        TextInput::make('slug')
                                            ->label(__('ui.admin_page_slug'))
                                            ->required()
                                            ->regex('/^[a-z0-9-]+$/')
                                            ->unique(ignoreRecord: true)
                                            ->maxLength(100),
                                        Select::make('product_category_id')
                                            ->label(__('ui.admin_product_category'))
                                            ->options(static fn (): array => ProductCategory::query()
                                                ->ordered()
                                                ->get()
                                                ->mapWithKeys(static fn (ProductCategory $category): array => [
                                                    $category->id => $category->getTranslation('name', app()->getLocale()),
                                                ])
                                                ->all())
                                            ->searchable()
                                            ->required(),
                                        TextInput::make('barcode')
                                            ->label(__('ui.admin_product_barcode'))
                                            ->maxLength(100),
                                        Textarea::make('description')
                                            ->label(__('ui.admin_product_description'))
                                            ->rows(3)
                                            ->maxLength(1000)
                                            ->columnSpanFull(),
                                        Toggle::make('is_published')
                                            ->label(__('ui.admin_is_published'))
                                            ->default(true),
                                        Toggle::make('is_featured')
                                            ->label(__('ui.admin_product_is_featured'))
                                            ->default(false),
                                        SortableColumns::formInput(),
                                    ]),
                                Section::make(__('ui.admin_tab_product_pricing'))
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('sale_price')
                                            ->label(__('ui.admin_product_sale_price'))
                                            ->prefix(__('ui.admin_currency_egp'))
                                            ->required()
                                            ->numeric()
                                            ->minValue(0)
                                            ->formatStateUsing(static fn ($state): ?float => $state === null ? null : ((int) $state) / 100)
                                            ->dehydrateStateUsing(static fn ($state): int => (int) round(((float) $state) * 100)),
                                        TextInput::make('cost_price')
                                            ->label(__('ui.admin_product_cost_price'))
                                            ->helperText(__('ui.admin_product_cost_price_helper'))
                                            ->prefix(__('ui.admin_currency_egp'))
                                            ->numeric()
                                            ->minValue(0)
                                            ->nullable()
                                            ->formatStateUsing(static fn ($state): ?float => $state === null ? null : ((int) $state) / 100)
                                            ->dehydrateStateUsing(static fn ($state): ?int => $state === null || $state === '' ? null : (int) round(((float) $state) * 100)),
                                        TextInput::make('stock_quantity')
                                            ->label(__('ui.admin_product_stock'))
                                            ->required()
                                            ->numeric()
                                            ->integer()
                                            ->default(0),
                                        TextInput::make('min_stock')
                                            ->label(__('ui.admin_product_min_stock'))
                                            ->helperText(__('ui.admin_product_min_stock_helper'))
                                            ->numeric()
                                            ->integer()
                                            ->minValue(0)
                                            ->nullable(),
                                        Toggle::make('track_serial')
                                            ->label(__('ui.admin_product_track_serial'))
                                            ->default(false),
                                        Textarea::make('internal_note')
                                            ->label(__('ui.admin_product_internal_note'))
                                            ->rows(2)
                                            ->maxLength(500)
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                        Tab::make(__('ui.admin_tab_product_media'))
                            ->schema([
                                Section::make()
                                    ->schema([
                                        SpatieMediaLibraryFileUpload::make('images')
                                            ->label(__('ui.admin_product_images'))
                                            ->collection('images')
                                            ->disk('public')
                                            ->visibility('public')
                                            ->multiple()
                                            ->reorderable()
                                            ->maxFiles(8)
                                            ->image()
                                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                                            ->maxSize(5120),
                                    ]),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return SortableColumns::configureTable($table)
            ->columns([
                SpatieMediaLibraryImageColumn::make('images')
                    ->label(__('ui.admin_block_image'))
                    ->collection('images')
                    ->conversion('thumb'),
                TextColumn::make('name')
                    ->label(__('ui.admin_item_title'))
                    ->searchable(),
                TextColumn::make('barcode')
                    ->label(__('ui.admin_product_barcode'))
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('category.name')
                    ->label(__('ui.admin_product_category'))
                    ->badge(),
                TextColumn::make('sale_price')
                    ->label(__('ui.admin_product_sale_price'))
                    ->formatStateUsing(static fn ($state): string => Money::format((int) $state, app()->getLocale()))
                    ->sortable(),
                TextColumn::make('stock_quantity')
                    ->label(__('ui.admin_product_stock'))
                    ->badge()
                    ->color(static function ($state, Product $record): string {
                        $quantity = (int) $state;

                        if ($quantity <= 0) {
                            return 'danger';
                        }

                        if ($quantity <= $record->effectiveMinStock(app(StoreSettings::class)->low_stock_threshold)) {
                            return 'warning';
                        }

                        return 'success';
                    })
                    ->sortable(),
                IconColumn::make('is_featured')
                    ->label(__('ui.admin_product_is_featured'))
                    ->boolean(),
                ToggleColumn::make('is_published')
                    ->label(__('ui.admin_is_published'))
                    ->disabled(static fn (Product $record): bool => ! (auth()->user()?->can('update', $record) ?? false)),
                SortableColumns::tableColumn(),
            ])
            ->filters([
                SelectFilter::make('product_category_id')
                    ->label(__('ui.admin_product_category'))
                    ->options(static fn (): array => ProductCategory::query()
                        ->ordered()
                        ->get()
                        ->mapWithKeys(static fn (ProductCategory $category): array => [
                            $category->id => $category->getTranslation('name', app()->getLocale()),
                        ])
                        ->all()),
                TernaryFilter::make('is_published')
                    ->label(__('ui.admin_is_published')),
            ])
            ->recordActions([
                Action::make('viewPublic')
                    ->label(__('ui.admin_preview_item'))
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(static fn (Product $record): string => $record->publicUrl(app()->getLocale()))
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->headerActions([
                Action::make('exportInventory')
                    ->label(__('ui.admin_store_export_inventory'))
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->visible(static fn (): bool => auth()->user() instanceof User && auth()->user()->hasPermission(AdminPermission::ProductsExport))
                    ->action(static function (StoreInventoryExcelService $service) {
                        $user = auth()->user();
                        abort_unless($user instanceof User && $user->hasPermission(AdminPermission::ProductsExport), 403);

                        return $service->export();
                    }),
                Action::make('importInventory')
                    ->label(__('ui.admin_store_import_inventory'))
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->visible(static fn (): bool => auth()->user() instanceof User && auth()->user()->hasPermission(AdminPermission::ProductsImport))
                    ->url(static fn (): string => ImportStoreInventory::getUrl()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }
}
