<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Filament\Blocks\PageBuilderBlocks;
use App\Filament\Resources\ServiceResource\Pages\CreateService;
use App\Filament\Resources\ServiceResource\Pages\EditService;
use App\Filament\Resources\ServiceResource\Pages\ListServices;
use App\Filament\Support\SortableColumns;
use App\Models\Service;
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
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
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
                                        Select::make('icon')
                                            ->label(__('ui.admin_item_icon'))
                                            ->options(PageBuilderBlocks::iconOptions())
                                            ->default('devices')
                                            ->required(),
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
                                        SpatieMediaLibraryFileUpload::make('cover')
                                            ->label(__('ui.admin_cover_image'))
                                            ->collection('cover')
                                            ->disk('public')
                                            ->visibility('public')
                                            ->image()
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
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                SpatieMediaLibraryImageColumn::make('cover')
                    ->label(__('ui.admin_block_image'))
                    ->collection('cover')
                    ->conversion('thumb')
                    ->circular(),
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
