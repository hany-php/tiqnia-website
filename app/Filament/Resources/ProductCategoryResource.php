<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Filament\Pages\ImportStoreInventory;
use App\Filament\Resources\ProductCategoryResource\Pages\CreateProductCategory;
use App\Filament\Resources\ProductCategoryResource\Pages\EditProductCategory;
use App\Filament\Resources\ProductCategoryResource\Pages\ListProductCategories;
use App\Filament\Support\SectionExcelActions;
use App\Filament\Support\SortableColumns;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\ProductCategoryExcelService;
use App\Services\ProductPlaceholderResolver;
use App\Services\SectionExcelService;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

class ProductCategoryResource extends Resource
{
    use Translatable;

    protected static ?string $model = ProductCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 21;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Catalog;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_product_categories_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_product_category_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_product_categories_label');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('media');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('ui.admin_item_title'))
                            ->required()
                            ->maxLength(160),
                        TextInput::make('slug')
                            ->label(__('ui.admin_page_slug'))
                            ->required()
                            ->regex('/^[a-z0-9-]+$/')
                            ->unique(ignoreRecord: true)
                            ->maxLength(100),
                        Toggle::make('is_active')
                            ->label(__('ui.admin_is_active'))
                            ->default(true),
                        SortableColumns::formInput(),
                    ]),
                Section::make(__('ui.admin_category_visual_section'))
                    ->description(__('ui.admin_category_visual_section_desc'))
                    ->columns(2)
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('cover')
                            ->label(__('ui.admin_category_cover_image'))
                            ->helperText(__('ui.admin_category_cover_image_helper'))
                            ->collection('cover')
                            ->disk('public')
                            ->visibility('public')
                            ->image()
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                            ->maxSize(5120),
                        Select::make('placeholder_icon')
                            ->label(__('ui.admin_placeholder_icon_label'))
                            ->helperText(__('ui.admin_category_placeholder_icon_helper'))
                            ->options(static fn (): array => ProductPlaceholderResolver::richOptions())
                            ->getSearchResultsUsing(static fn (string $search): array => ProductPlaceholderResolver::searchRichOptions($search))
                            ->getOptionLabelUsing(static fn ($value): ?string => is_string($value) ? ProductPlaceholderResolver::richLabelFor($value) : null)
                            ->allowHtml()
                            ->placeholder(__('ui.admin_placeholder_icon_auto'))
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
            ]);
    }

    public static function table(Table $table): Table
    {
        return SortableColumns::configureTable($table)
            ->columns([
                ViewColumn::make('visual_preview')
                    ->label(__('ui.admin_block_image'))
                    ->view('filament.tables.columns.store-visual-cell'),
                TextColumn::make('name')
                    ->label(__('ui.admin_item_title'))
                    ->searchable(),
                TextColumn::make('slug')
                    ->label(__('ui.admin_page_slug')),
                TextColumn::make('placeholder_icon')
                    ->label(__('ui.admin_placeholder_icon_short'))
                    ->badge()
                    ->color(static fn (?string $state): string => $state !== null && $state !== '' ? 'info' : 'gray')
                    ->formatStateUsing(static fn (?string $state): string => ProductPlaceholderResolver::labelFor($state) ?? __('ui.admin_placeholder_icon_auto_short')),
                TextColumn::make('products_count')
                    ->label(__('ui.admin_product_count'))
                    ->counts('products'),
                ToggleColumn::make('is_active')
                    ->label(__('ui.admin_is_active'))
                    ->disabled(static fn (ProductCategory $record): bool => ! (auth()->user()?->can('update', $record) ?? false)),
                SortableColumns::tableColumn(),
            ])
            ->filters([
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
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    SectionExcelActions::bulkExportAction(
                        SectionExcelService::SECTION_PRODUCT_CATEGORIES,
                        AdminPermission::ProductCategoriesExport,
                    ),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->headerActions([
                Action::make('exportCategories')
                    ->label(__('ui.admin_store_export_categories'))
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->visible(static fn (): bool => auth()->user() instanceof User && auth()->user()->hasPermission(AdminPermission::ProductCategoriesExport))
                    ->action(static function (ProductCategoryExcelService $service) {
                        $user = auth()->user();
                        abort_unless($user instanceof User && $user->hasPermission(AdminPermission::ProductCategoriesExport), 403);

                        return $service->export();
                    }),
                Action::make('importCategories')
                    ->label(__('ui.admin_store_import_categories'))
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->visible(static fn (): bool => auth()->user() instanceof User && auth()->user()->hasPermission(AdminPermission::ProductCategoriesImport))
                    ->url(static fn (): string => ImportStoreInventory::getUrl()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProductCategories::route('/'),
            'create' => CreateProductCategory::route('/create'),
            'edit' => EditProductCategory::route('/{record}/edit'),
        ];
    }
}
