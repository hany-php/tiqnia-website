<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Filament\Pages\ImportStoreInventory;
use App\Filament\Resources\ProductCategoryResource\Pages\CreateProductCategory;
use App\Filament\Resources\ProductCategoryResource\Pages\EditProductCategory;
use App\Filament\Resources\ProductCategoryResource\Pages\ListProductCategories;
use App\Filament\Support\SortableColumns;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\ProductCategoryExcelService;
use BackedEnum;
use Filament\Actions\Action;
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
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

// Target path in repo: app/Filament/Resources/ProductCategoryResource.php
// Pattern copied from App\Filament\Resources\ProjectCategoryResource
// (same shape: name/slug/sort/is_active). The Excel import matches the
// POS category name against these categories (Arabic name).

class ProductCategoryResource extends Resource
{
    use Translatable;

    protected static ?string $model = ProductCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    // TODO (verify at build time): confirm against the existing resources'
    // navigationSort values. Only ProjectResource (15) was verified.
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
            ]);
    }

    public static function table(Table $table): Table
    {
        return SortableColumns::configureTable($table)
            ->columns([
                TextColumn::make('name')
                    ->label(__('ui.admin_item_title'))
                    ->searchable(),
                TextColumn::make('slug')
                    ->label(__('ui.admin_page_slug')),
                TextColumn::make('products_count')
                    ->label(__('ui.admin_product_count'))
                    ->counts('products'),
                ToggleColumn::make('is_active')
                    ->label(__('ui.admin_is_active'))
                    ->disabled(static fn (ProductCategory $record): bool => ! (auth()->user()?->can('update', $record) ?? false)),
                SortableColumns::tableColumn(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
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
