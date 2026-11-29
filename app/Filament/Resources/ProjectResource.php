<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Filament\Resources\ProjectResource\Pages\CreateProject;
use App\Filament\Resources\ProjectResource\Pages\EditProject;
use App\Filament\Resources\ProjectResource\Pages\ListProjects;
use App\Filament\Support\SectionExcelActions;
use App\Filament\Support\SortableColumns;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Service;
use App\Services\MaterialSymbolCatalog;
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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

class ProjectResource extends Resource
{
    use Translatable;

    protected static ?string $model = Project::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?int $navigationSort = 15;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Catalog;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_projects_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_project_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_projects_label');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['media', 'category.media', 'service']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('ProjectTabs')
                    ->tabs([
                        Tab::make(__('ui.admin_tab_project_details'))
                            ->schema([
                                Section::make()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('title')
                                            ->label(__('ui.admin_item_title'))
                                            ->required()
                                            ->maxLength(160),
                                        TextInput::make('slug')
                                            ->label(__('ui.admin_page_slug'))
                                            ->required()
                                            ->regex('/^[a-z0-9-]+$/')
                                            ->unique(ignoreRecord: true)
                                            ->maxLength(100),
                                        Select::make('project_category_id')
                                            ->label(__('ui.admin_project_category'))
                                            ->options(static fn (): array => ProjectCategory::query()
                                                ->ordered()
                                                ->get()
                                                ->mapWithKeys(static fn (ProjectCategory $category): array => [
                                                    $category->id => $category->getTranslation('name', app()->getLocale()),
                                                ])
                                                ->all())
                                            ->searchable()
                                            ->required(),
                                        Select::make('service_id')
                                            ->label(__('ui.admin_related_service'))
                                            ->options(static fn (): array => Service::query()
                                                ->ordered()
                                                ->get()
                                                ->mapWithKeys(static fn (Service $service): array => [
                                                    $service->id => $service->getTranslation('title', app()->getLocale()),
                                                ])
                                                ->all())
                                            ->searchable()
                                            ->nullable(),
                                        TextInput::make('location')
                                            ->label(__('ui.admin_project_location'))
                                            ->maxLength(120),
                                        TextInput::make('completed_year')
                                            ->label(__('ui.admin_completed_year'))
                                            ->numeric()
                                            ->integer()
                                            ->minValue(2015)
                                            ->maxValue(2035),
                                        Toggle::make('is_published')
                                            ->label(__('ui.admin_is_published'))
                                            ->default(true),
                                        Toggle::make('is_featured')
                                            ->label(__('ui.admin_is_featured'))
                                            ->default(false),
                                        Toggle::make('is_sample')
                                            ->label(__('ui.admin_is_sample'))
                                            ->default(false),
                                        SortableColumns::formInput(),
                                    ]),
                                Section::make()
                                    ->schema([
                                        Textarea::make('summary')
                                            ->label(__('ui.admin_project_summary'))
                                            ->required()
                                            ->rows(3)
                                            ->maxLength(400),
                                        Textarea::make('challenge')
                                            ->label(__('ui.admin_project_challenge'))
                                            ->rows(4),
                                        Textarea::make('solution')
                                            ->label(__('ui.admin_project_solution'))
                                            ->rows(4),
                                        Textarea::make('results')
                                            ->label(__('ui.admin_project_results'))
                                            ->rows(4),
                                    ]),
                            ]),
                        Tab::make(__('ui.admin_tab_project_media'))
                            ->schema([
                                Section::make(__('ui.admin_cover_image'))
                                    ->columns(2)
                                    ->schema([
                                        SpatieMediaLibraryFileUpload::make('cover')
                                            ->label(__('ui.admin_cover_image'))
                                            ->collection('cover')
                                            ->conversion('thumb')
                                            ->disk('public')
                                            ->visibility('public')
                                            ->image()
                                            ->imagePreviewHeight('180')
                                            ->openable()
                                            ->downloadable()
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
                                Section::make(__('ui.admin_gallery_images'))
                                    ->schema([
                                        SpatieMediaLibraryFileUpload::make('gallery')
                                            ->label(__('ui.admin_gallery_images'))
                                            ->collection('gallery')
                                            ->conversion('thumb')
                                            ->disk('public')
                                            ->visibility('public')
                                            ->multiple()
                                            ->reorderable()
                                            ->appendFiles()
                                            ->maxFiles(8)
                                            ->image()
                                            ->imagePreviewHeight('160')
                                            ->panelLayout('grid')
                                            ->openable()
                                            ->downloadable()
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
                    ->view('filament.tables.columns.store-visual-cell'),
                TextColumn::make('title')
                    ->label(__('ui.admin_item_title'))
                    ->searchable(),
                TextColumn::make('category.name')
                    ->label(__('ui.admin_project_category'))
                    ->badge(),
                ToggleColumn::make('is_published')
                    ->label(__('ui.admin_is_published')),
                ToggleColumn::make('is_featured')
                    ->label(__('ui.admin_is_featured')),
                IconColumn::make('is_sample')
                    ->label(__('ui.admin_is_sample'))
                    ->boolean(),
                SortableColumns::tableColumn(),
            ])
            ->filters([
                SelectFilter::make('project_category_id')
                    ->label(__('ui.admin_project_category'))
                    ->options(static fn (): array => ProjectCategory::query()
                        ->ordered()
                        ->get()
                        ->mapWithKeys(static fn (ProjectCategory $category): array => [
                            $category->id => $category->getTranslation('name', app()->getLocale()),
                        ])
                        ->all()),
                TernaryFilter::make('is_sample')
                    ->label(__('ui.admin_is_sample')),
            ])
            ->recordActions([
                Action::make('viewPublic')
                    ->label(__('ui.admin_preview_item'))
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(static fn (Project $record): string => $record->publicUrl(app()->getLocale()))
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    SectionExcelActions::bulkExportAction(
                        SectionExcelService::SECTION_PROJECTS,
                        AdminPermission::ProjectsView,
                    ),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProjects::route('/'),
            'create' => CreateProject::route('/create'),
            'edit' => EditProject::route('/{record}/edit'),
        ];
    }
}
