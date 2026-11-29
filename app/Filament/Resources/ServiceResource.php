<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Filament\Resources\ServiceResource\Pages\CreateService;
use App\Filament\Resources\ServiceResource\Pages\EditService;
use App\Filament\Resources\ServiceResource\Pages\ListServices;
use App\Filament\Support\SectionExcelActions;
use App\Filament\Support\SortableColumns;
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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

class ServiceResource extends Resource
{
    use Translatable;

    protected static ?string $model = Service::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static ?int $navigationSort = 10;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Catalog;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_services_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_service_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_services_label');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('media');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('ServiceTabs')
                    ->tabs([
                        Tab::make(__('ui.admin_tab_service_details'))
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
                                        TextInput::make('cta_label')
                                            ->label(__('ui.admin_service_cta_label'))
                                            ->maxLength(80),
                                        Toggle::make('is_published')
                                            ->label(__('ui.admin_is_published'))
                                            ->default(true),
                                        SortableColumns::formInput(),
                                    ]),
                                Section::make()
                                    ->schema([
                                        Textarea::make('short_description')
                                            ->label(__('ui.admin_service_short_description'))
                                            ->required()
                                            ->rows(3)
                                            ->maxLength(400),
                                        Textarea::make('full_description')
                                            ->label(__('ui.admin_service_full_description'))
                                            ->required()
                                            ->rows(5),
                                        Textarea::make('features')
                                            ->label(__('ui.admin_service_features'))
                                            ->rows(4),
                                        Textarea::make('benefits')
                                            ->label(__('ui.admin_service_benefits'))
                                            ->rows(4),
                                        Textarea::make('process_steps')
                                            ->label(__('ui.admin_service_process_steps'))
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
                                        Select::make('icon')
                                            ->label(__('ui.admin_placeholder_icon_label'))
                                            ->helperText(__('ui.admin_category_placeholder_icon_helper'))
                                            ->options(static fn (): array => MaterialSymbolCatalog::portfolioDefaultOptions())
                                            ->getSearchResultsUsing(static fn (string $search): array => MaterialSymbolCatalog::searchSymbolOptions($search))
                                            ->getOptionLabelUsing(static fn ($value): ?string => is_string($value) ? MaterialSymbolCatalog::labelHtmlForSymbol($value) : null)
                                            ->allowHtml()
                                            ->placeholder(__('ui.admin_placeholder_icon_auto'))
                                            ->searchable()
                                            ->nullable()
                                            ->formatStateUsing(static fn (?string $state): ?string => $state !== null && trim($state) !== '' ? $state : null)
                                            ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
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
                        Tab::make(__('ui.admin_tab_page_seo'))
                            ->schema([
                                Section::make()
                                    ->schema([
                                        TextInput::make('seo_title')
                                            ->label(__('ui.admin_seo_title'))
                                            ->maxLength(160),
                                        Textarea::make('seo_description')
                                            ->label(__('ui.admin_seo_description'))
                                            ->rows(3)
                                            ->maxLength(320),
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
                TextColumn::make('slug')
                    ->label(__('ui.admin_page_slug'))
                    ->badge()
                    ->searchable(),
                ToggleColumn::make('is_published')
                    ->label(__('ui.admin_is_published')),
                SortableColumns::tableColumn(),
            ])
            ->recordActions([
                Action::make('viewPublic')
                    ->label(__('ui.admin_preview_item'))
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(static fn (Service $record): string => $record->publicUrl(app()->getLocale()))
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    SectionExcelActions::bulkExportAction(
                        SectionExcelService::SECTION_SERVICES,
                        AdminPermission::ServicesView,
                    ),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServices::route('/'),
            'create' => CreateService::route('/create'),
            'edit' => EditService::route('/{record}/edit'),
        ];
    }
}
