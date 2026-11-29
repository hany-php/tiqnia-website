<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Filament\Resources\ProjectCategoryResource\Pages\CreateProjectCategory;
use App\Filament\Resources\ProjectCategoryResource\Pages\EditProjectCategory;
use App\Filament\Resources\ProjectCategoryResource\Pages\ListProjectCategories;
use App\Filament\Support\SectionExcelActions;
use App\Filament\Support\SortableColumns;
use App\Models\ProjectCategory;
use App\Services\MaterialSymbolCatalog;
use App\Services\SectionExcelService;
use BackedEnum;
use Closure;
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

class ProjectCategoryResource extends Resource
{
    use Translatable;

    protected static ?string $model = ProjectCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 18;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Catalog;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_project_categories_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_project_category_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_project_categories_label');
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
                            ->label(__('ui.admin_category_name'))
                            ->required()
                            ->maxLength(100),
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
                            ->conversion('thumb')
                            ->disk('public')
                            ->visibility('public')
                            ->image()
                            ->imagePreviewHeight('160')
                            ->openable()
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                            ->maxSize(5120),
                        Select::make('placeholder_icon')
                            ->label(__('ui.admin_placeholder_icon_label'))
                            ->helperText(__('ui.admin_category_placeholder_icon_helper'))
                            ->options(static fn (): array => MaterialSymbolCatalog::portfolioDefaultOptions())
                            ->getSearchResultsUsing(static fn (string $search): array => MaterialSymbolCatalog::searchSymbolOptions($search))
                            ->getOptionLabelUsing(static fn ($value): ?string => is_string($value) ? MaterialSymbolCatalog::labelHtmlForSymbol($value) : null)
                            ->allowHtml()
                            ->placeholder(__('ui.admin_placeholder_icon_auto'))
                            ->searchable()
                            ->nullable()
                            ->rule(static function (): Closure {
                                return static function (string $attribute, mixed $value, Closure $fail): void {
                                    if ($value === null || trim((string) $value) === '') {
                                        return;
                                    }

                                    if (! MaterialSymbolCatalog::exists((string) $value)) {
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
                    ->label(__('ui.admin_category_name'))
                    ->searchable(),
                TextColumn::make('slug')
                    ->label(__('ui.admin_page_slug'))
                    ->badge()
                    ->searchable(),
                TextColumn::make('placeholder_icon')
                    ->label(__('ui.admin_placeholder_icon_short'))
                    ->badge()
                    ->color(static fn (?string $state): string => $state !== null && $state !== '' ? 'info' : 'gray')
                    ->formatStateUsing(static fn (?string $state): string => $state !== null && $state !== '' ? MaterialSymbolCatalog::humanize($state) : __('ui.admin_placeholder_icon_auto_short')),
                TextColumn::make('projects_count')
                    ->label(__('ui.admin_projects_label'))
                    ->counts('projects'),
                ToggleColumn::make('is_active')
                    ->label(__('ui.admin_is_active')),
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
                        SectionExcelService::SECTION_PROJECT_CATEGORIES,
                        AdminPermission::ProjectCategoriesView,
                    ),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProjectCategories::route('/'),
            'create' => CreateProjectCategory::route('/create'),
            'edit' => EditProjectCategory::route('/{record}/edit'),
        ];
    }
}
