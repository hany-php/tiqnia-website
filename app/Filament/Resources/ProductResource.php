<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Filament\Pages\ImportStoreInventory;
use App\Filament\Resources\ProductResource\Pages\CreateProduct;
use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Filament\Resources\ProductResource\Pages\ListProducts;
use App\Filament\Support\SectionExcelActions;
use App\Filament\Support\SortableColumns;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\ProductPlaceholderResolver;
use App\Services\SectionExcelService;
use App\Services\SiteShellData;
use App\Services\SmartSlugGenerator;
use App\Services\StoreInventoryExcelService;
use App\Support\Money;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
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

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['media', 'category.media']);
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
                                            ->maxLength(200)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(static function (string $operation, ?string $state, ?string $old, Set $set, Get $get, ?Product $record): void {
                                                $name = trim((string) $state);
                                                if ($name === '') {
                                                    return;
                                                }

                                                $currentSlug = trim((string) $get('slug'));
                                                $oldGenerated = trim((string) $old) !== ''
                                                    ? SmartSlugGenerator::generate((string) $old)
                                                    : '';

                                                // On create: auto-fill unless the user already typed a custom manual slug.
                                                // On edit: preserve existing public URL slug unless it is empty.
                                                if ($currentSlug === '' || ($operation === 'create' && $oldGenerated !== '' && str_starts_with($currentSlug, $oldGenerated))) {
                                                    $set('slug', SmartSlugGenerator::generateUnique(
                                                        Product::class,
                                                        $name,
                                                        null,
                                                        $record?->id,
                                                    ));
                                                }

                                                // Auto-fill SEO Title (<= 70 chars) if empty or still matching previous auto-fill
                                                $currentSeoTitle = trim((string) $get('seo_title'));
                                                $oldSeoTitle = trim((string) $old) !== '' ? Str::limit(trim((string) $old), 70, '') : '';
                                                if ($currentSeoTitle === '' || ($oldSeoTitle !== '' && $currentSeoTitle === $oldSeoTitle)) {
                                                    $set('seo_title', Str::limit($name, 70, ''));
                                                }

                                                // Auto-fill SEO Description from name if both description & seo_description are empty
                                                if (trim((string) $get('seo_description')) === '' && trim((string) $get('description')) === '') {
                                                    $set('seo_description', Str::limit($name, 160, ''));
                                                }
                                            }),
                                        TextInput::make('slug')
                                            ->label(__('ui.admin_page_slug'))
                                            ->helperText(__('ui.admin_slug_auto_helper'))
                                            ->required()
                                            ->regex('/^[a-z0-9-]+$/')
                                            ->unique(ignoreRecord: true)
                                            ->maxLength(100)
                                            ->suffixAction(
                                                Action::make('generateSlug')
                                                    ->icon(Heroicon::OutlinedSparkles)
                                                    ->tooltip(__('ui.admin_slug_generate_action'))
                                                    ->action(static function (Set $set, Get $get, ?Product $record): void {
                                                        $name = trim((string) $get('name'));
                                                        if ($name === '') {
                                                            return;
                                                        }

                                                        $set('slug', SmartSlugGenerator::generateUnique(
                                                            Product::class,
                                                            $name,
                                                            null,
                                                            $record?->id,
                                                        ));
                                                    }),
                                            ),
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
                                            ->maxLength(100)
                                            ->unique(ignoreRecord: true),
                                        TextInput::make('sku')
                                            ->label(__('ui.admin_product_sku'))
                                            ->maxLength(100),
                                        TextInput::make('brand')
                                            ->label(__('ui.admin_product_brand'))
                                            ->maxLength(120),
                                        TextInput::make('model')
                                            ->label(__('ui.admin_product_model'))
                                            ->maxLength(160),
                                        Textarea::make('short_description')
                                            ->label(__('ui.admin_product_short_description'))
                                            ->rows(2)
                                            ->maxLength(500)
                                            ->columnSpanFull(),
                                        Textarea::make('description')
                                            ->label(__('ui.admin_product_description'))
                                            ->rows(3)
                                            ->maxLength(1000)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(static function (?string $state, ?string $old, Set $set, Get $get): void {
                                                $plain = trim((string) (preg_replace('/\s+/u', ' ', strip_tags((string) $state)) ?? ''));
                                                if ($plain === '') {
                                                    return;
                                                }

                                                $currentSeoDesc = trim((string) $get('seo_description'));
                                                $oldPlain = trim((string) (preg_replace('/\s+/u', ' ', strip_tags((string) $old)) ?? ''));
                                                $oldSeoDesc = $oldPlain !== '' ? Str::limit($oldPlain, 160, '') : '';
                                                $nameFallback = Str::limit(trim((string) $get('name')), 160, '');

                                                if (
                                                    $currentSeoDesc === ''
                                                    || ($oldSeoDesc !== '' && $currentSeoDesc === $oldSeoDesc)
                                                    || ($nameFallback !== '' && $currentSeoDesc === $nameFallback)
                                                ) {
                                                    $set('seo_description', Str::limit($plain, 160, ''));
                                                }
                                            })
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
                                        TextInput::make('compare_at_price')
                                            ->label(__('ui.admin_product_compare_at_price'))
                                            ->helperText(__('ui.admin_product_compare_at_price_helper'))
                                            ->prefix(__('ui.admin_currency_egp'))
                                            ->numeric()
                                            ->minValue(0)
                                            ->nullable()
                                            ->formatStateUsing(static fn ($state): ?float => $state === null ? null : ((int) $state) / 100)
                                            ->dehydrateStateUsing(static fn ($state): ?int => $state === null || $state === '' ? null : (int) round(((float) $state) * 100)),
                                        DateTimePicker::make('sale_ends_at')
                                            ->label(__('ui.admin_product_sale_ends_at'))
                                            ->helperText(__('ui.admin_product_sale_ends_at_helper'))
                                            ->seconds(false)
                                            ->nullable(),
                                        TextInput::make('warranty_months')
                                            ->label(__('ui.admin_product_warranty_months'))
                                            ->helperText(__('ui.admin_product_warranty_months_helper'))
                                            ->numeric()
                                            ->integer()
                                            ->minValue(0)
                                            ->maxValue(120)
                                            ->nullable(),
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
                                Section::make(__('ui.admin_product_specs_section'))
                                    ->description(__('ui.admin_product_specs_helper'))
                                    ->collapsed()
                                    ->schema([
                                        Repeater::make('specs')
                                            ->label(__('ui.admin_product_specs_label'))
                                            ->schema([
                                                TextInput::make('label')
                                                    ->label(__('ui.admin_product_spec_name'))
                                                    ->required()
                                                    ->maxLength(120),
                                                TextInput::make('value')
                                                    ->label(__('ui.admin_product_spec_value'))
                                                    ->required()
                                                    ->maxLength(300),
                                            ])
                                            ->columns(2)
                                            ->maxItems(40)
                                            ->defaultItems(0)
                                            ->reorderable()
                                            ->addActionLabel(__('ui.admin_product_spec_add')),
                                    ]),
                                Section::make(__('ui.admin_seo_section'))
                                    ->columns(1)
                                    ->collapsed()
                                    ->schema([
                                        TextInput::make('seo_title')
                                            ->label(__('ui.admin_seo_title'))
                                            ->maxLength(70)
                                            ->suffixAction(
                                                Action::make('generateSeoTitle')
                                                    ->icon(Heroicon::OutlinedSparkles)
                                                    ->tooltip(__('ui.admin_seo_title_generate_action'))
                                                    ->action(static function (Set $set, Get $get): void {
                                                        $name = trim((string) $get('name'));
                                                        if ($name !== '') {
                                                            $set('seo_title', Str::limit($name, 70, ''));
                                                        }
                                                    }),
                                            ),
                                        Textarea::make('seo_description')
                                            ->label(__('ui.admin_seo_description'))
                                            ->rows(2)
                                            ->maxLength(160)
                                            ->hintAction(
                                                Action::make('generateSeoDescription')
                                                    ->icon(Heroicon::OutlinedSparkles)
                                                    ->label(__('ui.admin_seo_description_generate_action'))
                                                    ->action(static function (Set $set, Get $get): void {
                                                        $source = trim((string) $get('description')) !== ''
                                                            ? (string) $get('description')
                                                            : (string) $get('name');
                                                        $plain = trim((string) (preg_replace('/\s+/u', ' ', strip_tags($source)) ?? ''));
                                                        if ($plain !== '') {
                                                            $set('seo_description', Str::limit($plain, 160, ''));
                                                        }
                                                    }),
                                            ),
                                    ]),
                            ]),
                        Tab::make(__('ui.admin_tab_product_media'))
                            ->schema([
                                Section::make(__('ui.admin_product_cover_section'))
                                    ->description(__('ui.admin_product_cover_section_desc'))
                                    ->columns(2)
                                    ->schema([
                                        SpatieMediaLibraryFileUpload::make('cover')
                                            ->label(__('ui.admin_product_cover_image'))
                                            ->helperText(__('ui.admin_product_cover_image_helper'))
                                            ->collection('cover')
                                            ->disk('public')
                                            ->visibility('public')
                                            ->image()
                                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                                            ->maxSize(5120),
                                        Select::make('placeholder_icon')
                                            ->label(__('ui.admin_placeholder_icon_label'))
                                            ->helperText(__('ui.admin_product_placeholder_icon_helper'))
                                            ->options(static fn (): array => ProductPlaceholderResolver::richOptions())
                                            ->getSearchResultsUsing(static fn (string $search): array => ProductPlaceholderResolver::searchRichOptions($search))
                                            ->getOptionLabelUsing(static fn ($value): ?string => is_string($value) ? ProductPlaceholderResolver::richLabelFor($value) : null)
                                            ->allowHtml()
                                            ->placeholder(__('ui.admin_placeholder_icon_auto_product'))
                                            ->searchable()
                                            ->nullable()
                                            ->rule(static function (): Closure {
                                                return static function (string $attribute, mixed $value, Closure $fail): void {
                                                    if ($value === null || trim((string) $value) === '') {
                                                        return;
                                                    }

                                                    if (! ProductPlaceholderResolver::isValidArchetype((string) $value)) {
                                                        $fail(__('ui.admin_placeholder_icon_invalid'));
                                                    }
                                                };
                                            }),
                                    ]),
                                Section::make(__('ui.admin_product_gallery_section'))
                                    ->description(__('ui.admin_product_gallery_section_desc'))
                                    ->schema([
                                        SpatieMediaLibraryFileUpload::make('images')
                                            ->label(__('ui.admin_product_gallery_images'))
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
                ViewColumn::make('visual_preview')
                    ->label(__('ui.admin_block_image'))
                    ->view('filament.tables.columns.store-visual-cell')
                    ->toggleable(),
                TextColumn::make('name')
                    ->label(__('ui.admin_item_title'))
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('barcode')
                    ->label(__('ui.admin_product_barcode'))
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('category.name')
                    ->label(__('ui.admin_product_category'))
                    ->badge()
                    ->toggleable(),
                TextInputColumn::make('sale_price')
                    ->label(__('ui.admin_product_sale_price').' ('.__('ui.admin_currency_egp').')')
                    ->alignCenter()
                    ->type('number')
                    ->step('0.01')
                    ->extraCellAttributes(['class' => 'tiqnia-compact-price-col'])
                    ->extraInputAttributes(['dir' => 'ltr'])
                    ->rules(['required', 'numeric', 'min:0'])
                    ->getStateUsing(static fn (Product $record): string => number_format($record->sale_price / 100, 2, '.', ''))
                    ->updateStateUsing(static function (Product $record, mixed $state): float {
                        abort_unless(auth()->user()?->can('update', $record) ?? false, 403);
                        $piasters = (int) round(((float) $state) * 100);
                        $record->forceFill(['sale_price' => max(0, $piasters)])->save();
                        SiteShellData::flushCache();

                        return $record->sale_price / 100;
                    })
                    ->disabled(static fn (Product $record): bool => ! (auth()->user()?->can('update', $record) ?? false))
                    ->sortable()
                    ->toggleable(),
                TextInputColumn::make('cost_price')
                    ->label(__('ui.admin_product_cost_price').' ('.__('ui.admin_currency_egp').')')
                    ->alignCenter()
                    ->type('number')
                    ->step('0.01')
                    ->extraCellAttributes(['class' => 'tiqnia-compact-price-col'])
                    ->extraInputAttributes(['dir' => 'ltr'])
                    ->rules(['nullable', 'numeric', 'min:0'])
                    ->getStateUsing(static fn (Product $record): ?string => $record->cost_price === null ? null : number_format($record->cost_price / 100, 2, '.', ''))
                    ->updateStateUsing(static function (Product $record, mixed $state): ?float {
                        abort_unless(auth()->user()?->can('update', $record) ?? false, 403);
                        $piasters = ($state === null || $state === '') ? null : max(0, (int) round(((float) $state) * 100));
                        $record->forceFill(['cost_price' => $piasters])->save();

                        return $record->cost_price === null ? null : $record->cost_price / 100;
                    })
                    ->disabled(static fn (Product $record): bool => ! (auth()->user()?->can('update', $record) ?? false))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextInputColumn::make('stock_quantity')
                    ->label(__('ui.admin_product_stock'))
                    ->alignCenter()
                    ->type('number')
                    ->step('1')
                    ->extraCellAttributes(['class' => 'tiqnia-compact-num-col'])
                    ->extraInputAttributes(['dir' => 'ltr'])
                    ->rules(['required', 'integer', 'min:0'])
                    ->updateStateUsing(static function (Product $record, mixed $state): int {
                        abort_unless(auth()->user()?->can('update', $record) ?? false, 403);
                        $qty = max(0, (int) $state);
                        $record->forceFill(['stock_quantity' => $qty])->save();
                        SiteShellData::flushCache();

                        return $qty;
                    })
                    ->disabled(static fn (Product $record): bool => ! (auth()->user()?->can('update', $record) ?? false))
                    ->sortable()
                    ->toggleable(),
                TextInputColumn::make('min_stock')
                    ->label(__('ui.admin_product_min_stock'))
                    ->alignCenter()
                    ->type('number')
                    ->step('1')
                    ->extraCellAttributes(['class' => 'tiqnia-compact-num-col'])
                    ->extraInputAttributes(['dir' => 'ltr'])
                    ->rules(['nullable', 'integer', 'min:0'])
                    ->updateStateUsing(static function (Product $record, mixed $state): ?int {
                        abort_unless(auth()->user()?->can('update', $record) ?? false, 403);
                        $min = ($state === null || $state === '') ? null : max(0, (int) $state);
                        $record->forceFill(['min_stock' => $min])->save();

                        return $min;
                    })
                    ->disabled(static fn (Product $record): bool => ! (auth()->user()?->can('update', $record) ?? false))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                SortableColumns::tableColumn()
                    ->alignCenter()
                    ->extraCellAttributes(['class' => 'tiqnia-compact-num-col'])
                    ->extraInputAttributes(['dir' => 'ltr'])
                    ->toggleable(),
                ToggleColumn::make('track_serial')
                    ->label(__('ui.admin_product_track_serial'))
                    ->alignCenter()
                    ->extraCellAttributes(['class' => 'tiqnia-compact-toggle-col'])
                    ->disabled(static fn (Product $record): bool => ! (auth()->user()?->can('update', $record) ?? false))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                ToggleColumn::make('is_featured')
                    ->label(__('ui.admin_product_is_featured'))
                    ->alignCenter()
                    ->extraCellAttributes(['class' => 'tiqnia-compact-toggle-col'])
                    ->disabled(static fn (Product $record): bool => ! (auth()->user()?->can('update', $record) ?? false))
                    ->toggleable(),
                ToggleColumn::make('is_published')
                    ->label(__('ui.admin_is_published'))
                    ->alignCenter()
                    ->extraCellAttributes(['class' => 'tiqnia-compact-toggle-col'])
                    ->disabled(static fn (Product $record): bool => ! (auth()->user()?->can('update', $record) ?? false))
                    ->toggleable(),
                TextColumn::make('internal_note')
                    ->label(__('ui.admin_product_internal_note'))
                    ->limit(35)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('slug')
                    ->label(__('ui.admin_page_slug'))
                    ->toggleable(isToggledHiddenByDefault: true),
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
                TernaryFilter::make('on_sale')
                    ->label(__('ui.admin_filter_on_sale'))
                    ->queries(
                        true: static fn (Builder $query): Builder => $query
                            ->whereNotNull('compare_at_price')
                            ->whereColumn('compare_at_price', '>', 'sale_price')
                            ->where('sale_price', '>', 0)
                            ->where(static fn (Builder $sub): Builder => $sub
                                ->whereNull('sale_ends_at')
                                ->orWhere('sale_ends_at', '>', now())),
                        false: static fn (Builder $query): Builder => $query
                            ->where(static fn (Builder $sub): Builder => $sub
                                ->whereNull('compare_at_price')
                                ->orWhereColumn('compare_at_price', '<=', 'sale_price')
                                ->orWhere('sale_ends_at', '<=', now())),
                    ),
                TernaryFilter::make('has_image')
                    ->label(__('ui.admin_filter_has_image'))
                    ->trueLabel(__('ui.admin_filter_with_image'))
                    ->falseLabel(__('ui.admin_filter_without_image'))
                    ->queries(
                        true: static fn (Builder $query): Builder => $query->whereHas('media'),
                        false: static fn (Builder $query): Builder => $query->whereDoesntHave('media'),
                    ),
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
                    SectionExcelActions::bulkExportAction(
                        SectionExcelService::SECTION_PRODUCTS,
                        AdminPermission::ProductsExport,
                    ),
                    BulkAction::make('publishSelected')
                        ->label(__('ui.admin_bulk_publish'))
                        ->icon(Heroicon::OutlinedEye)
                        ->color('success')
                        ->visible(static fn (): bool => auth()->user() instanceof User && auth()->user()->hasPermission(AdminPermission::ProductsUpdate))
                        ->action(static function (Collection $records): void {
                            $user = auth()->user();
                            abort_unless($user instanceof User && $user->hasPermission(AdminPermission::ProductsUpdate), 403);

                            foreach ($records as $record) {
                                if ($record instanceof Product) {
                                    $record->forceFill(['is_published' => true])->save();
                                }
                            }

                            SiteShellData::flushCache();
                            Notification::make()->title(__('ui.admin_bulk_updated'))->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('unpublishSelected')
                        ->label(__('ui.admin_bulk_unpublish'))
                        ->icon(Heroicon::OutlinedEyeSlash)
                        ->color('gray')
                        ->visible(static fn (): bool => auth()->user() instanceof User && auth()->user()->hasPermission(AdminPermission::ProductsUpdate))
                        ->action(static function (Collection $records): void {
                            $user = auth()->user();
                            abort_unless($user instanceof User && $user->hasPermission(AdminPermission::ProductsUpdate), 403);

                            foreach ($records as $record) {
                                if ($record instanceof Product) {
                                    $record->forceFill(['is_published' => false])->save();
                                }
                            }

                            SiteShellData::flushCache();
                            Notification::make()->title(__('ui.admin_bulk_updated'))->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('featureSelected')
                        ->label(__('ui.admin_bulk_feature'))
                        ->icon(Heroicon::OutlinedStar)
                        ->color('warning')
                        ->visible(static fn (): bool => auth()->user() instanceof User && auth()->user()->hasPermission(AdminPermission::ProductsUpdate))
                        ->action(static function (Collection $records): void {
                            $user = auth()->user();
                            abort_unless($user instanceof User && $user->hasPermission(AdminPermission::ProductsUpdate), 403);

                            foreach ($records as $record) {
                                if ($record instanceof Product) {
                                    $record->forceFill(['is_featured' => true])->save();
                                }
                            }

                            SiteShellData::flushCache();
                            Notification::make()->title(__('ui.admin_bulk_updated'))->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('unfeatureSelected')
                        ->label(__('ui.admin_bulk_unfeature'))
                        ->icon(Heroicon::OutlinedXMark)
                        ->color('gray')
                        ->visible(static fn (): bool => auth()->user() instanceof User && auth()->user()->hasPermission(AdminPermission::ProductsUpdate))
                        ->action(static function (Collection $records): void {
                            $user = auth()->user();
                            abort_unless($user instanceof User && $user->hasPermission(AdminPermission::ProductsUpdate), 403);

                            foreach ($records as $record) {
                                if ($record instanceof Product) {
                                    $record->forceFill(['is_featured' => false])->save();
                                }
                            }

                            SiteShellData::flushCache();
                            Notification::make()->title(__('ui.admin_bulk_updated'))->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),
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
