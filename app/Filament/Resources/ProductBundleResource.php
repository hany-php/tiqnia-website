<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Filament\Resources\ProductBundleResource\Pages\CreateProductBundle;
use App\Filament\Resources\ProductBundleResource\Pages\EditProductBundle;
use App\Filament\Resources\ProductBundleResource\Pages\ListProductBundles;
use App\Filament\Support\SortableColumns;
use App\Models\Product;
use App\Models\ProductBundle;
use App\Services\SmartSlugGenerator;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

class ProductBundleResource extends Resource
{
    use Translatable;

    protected static ?string $model = ProductBundle::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquaresPlus;

    protected static ?int $navigationSort = 22;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Catalog;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_bundles_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_bundle_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_bundles_label');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['media', 'items.product.media']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('ui.admin_bundle_details_section'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('ui.admin_item_title'))
                            ->required()
                            ->maxLength(200)
                            ->live(onBlur: true)
                            ->afterStateUpdated(static function (string $operation, ?string $state, Set $set, Get $get, ?ProductBundle $record): void {
                                $name = trim((string) $state);
                                if ($name === '' || trim((string) $get('slug')) !== '') {
                                    return;
                                }

                                if ($operation === 'create') {
                                    $set('slug', SmartSlugGenerator::generateUnique(
                                        ProductBundle::class,
                                        $name,
                                        null,
                                        $record?->id,
                                    ));
                                }
                            }),
                        TextInput::make('slug')
                            ->label(__('ui.admin_page_slug'))
                            ->helperText(__('ui.admin_slug_auto_helper'))
                            ->required()
                            ->regex('/^[a-z0-9-]+$/')
                            ->unique(ignoreRecord: true)
                            ->maxLength(120)
                            ->suffixAction(
                                Action::make('generateSlug')
                                    ->icon(Heroicon::OutlinedSparkles)
                                    ->tooltip(__('ui.admin_slug_generate_action'))
                                    ->action(static function (Set $set, Get $get, ?ProductBundle $record): void {
                                        $name = trim((string) $get('name'));
                                        if ($name !== '') {
                                            $set('slug', SmartSlugGenerator::generateUnique(
                                                ProductBundle::class,
                                                $name,
                                                null,
                                                $record?->id,
                                            ));
                                        }
                                    }),
                            ),
                        Textarea::make('description')
                            ->label(__('ui.admin_description'))
                            ->rows(3)
                            ->maxLength(1000)
                            ->columnSpanFull(),
                        TextInput::make('bundle_price')
                            ->label(__('ui.admin_bundle_price'))
                            ->prefix(__('ui.admin_currency_egp'))
                            ->required()
                            ->numeric()
                            ->minValue(0.01)
                            ->formatStateUsing(static fn ($state): ?float => $state === null ? null : ((int) $state) / 100)
                            ->dehydrateStateUsing(static fn ($state): int => (int) round(((float) $state) * 100)),
                        SortableColumns::formInput(),
                        Toggle::make('is_published')
                            ->label(__('ui.admin_is_published'))
                            ->default(true),
                        Toggle::make('is_featured')
                            ->label(__('ui.admin_product_is_featured'))
                            ->default(false),
                        SpatieMediaLibraryFileUpload::make('cover')
                            ->label(__('ui.admin_bundle_cover'))
                            ->collection('cover')
                            ->disk('public')
                            ->visibility('public')
                            ->image()
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                            ->maxSize(5120)
                            ->columnSpanFull(),
                    ]),
                Section::make(__('ui.admin_bundle_items_section'))
                    ->description(__('ui.admin_bundle_items_helper'))
                    ->schema([
                        Repeater::make('items')
                            ->relationship('items')
                            ->label(__('ui.admin_bundle_items_label'))
                            ->schema([
                                Select::make('product_id')
                                    ->label(__('ui.admin_order_item_product'))
                                    ->options(static fn (): array => Product::query()
                                        ->ordered()
                                        ->get()
                                        ->mapWithKeys(static fn (Product $product): array => [
                                            $product->id => $product->getTranslation('name', app()->getLocale(), true)
                                                .' ('.Money::format($product->sale_price, app()->getLocale()).' · #'.$product->stock_quantity.')',
                                        ])
                                        ->all())
                                    ->searchable()
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                    ->required(),
                                TextInput::make('quantity')
                                    ->label(__('ui.store_quantity'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(50)
                                    ->default(1)
                                    ->required(),
                            ])
                            ->columns(2)
                            ->minItems(1)
                            ->defaultItems(1)
                            ->addActionLabel(__('ui.admin_bundle_item_add')),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return SortableColumns::configureTable($table)
            ->columns([
                TextColumn::make('name')
                    ->label(__('ui.admin_item_title'))
                    ->searchable()
                    ->limit(40),
                TextColumn::make('bundle_price')
                    ->label(__('ui.admin_bundle_price'))
                    ->formatStateUsing(static fn (int $state): string => Money::format($state, app()->getLocale()))
                    ->sortable(),
                TextColumn::make('items_count')
                    ->label(__('ui.admin_bundle_items_count'))
                    ->counts('items')
                    ->badge(),
                TextColumn::make('effective_stock')
                    ->label(__('ui.admin_bundle_effective_stock'))
                    ->tooltip(__('ui.bundle_effective_stock_hint'))
                    ->getStateUsing(static fn (ProductBundle $record): int => $record->effectiveStock())
                    ->badge()
                    ->color(static fn (int $state): string => $state > 0 ? 'success' : 'danger'),
                ToggleColumn::make('is_featured')
                    ->label(__('ui.admin_product_is_featured'))
                    ->disabled(static fn (ProductBundle $record): bool => ! (auth()->user()?->can('update', $record) ?? false)),
                ToggleColumn::make('is_published')
                    ->label(__('ui.admin_is_published'))
                    ->disabled(static fn (ProductBundle $record): bool => ! (auth()->user()?->can('update', $record) ?? false)),
                SortableColumns::tableColumn(),
            ])
            ->filters([
                TernaryFilter::make('is_published')
                    ->label(__('ui.admin_is_published')),
            ])
            ->recordActions([
                Action::make('viewPublic')
                    ->label(__('ui.admin_preview_item'))
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(static fn (ProductBundle $record): string => $record->publicUrl(app()->getLocale()))
                    ->openUrlInNewTab(),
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
            'index' => ListProductBundles::route('/'),
            'create' => CreateProductBundle::route('/create'),
            'edit' => EditProductBundle::route('/{record}/edit'),
        ];
    }
}
