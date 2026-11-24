<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Filament\Blocks\PageBuilderBlocks;
use App\Filament\Resources\PageResource\Pages\CreatePage;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\PageResource\Pages\ListPages;
use App\Filament\Support\SortableColumns;
use App\Models\Page;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\DateTimePicker;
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
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

class PageResource extends Resource
{
    use Translatable;

    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Content;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_pages_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_page_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_pages_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('PageTabs')
                    ->tabs([
                        Tab::make(__('ui.admin_tab_page_content'))
                            ->schema([
                                Section::make()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('title')
                                            ->label(__('ui.admin_page_title'))
                                            ->required()
                                            ->maxLength(160),
                                        TextInput::make('slug')
                                            ->label(__('ui.admin_page_slug'))
                                            ->required()
                                            ->regex('/^[a-z0-9-]+$/')
                                            ->unique(ignoreRecord: true)
                                            ->disabled(static fn (?Page $record): bool => (bool) $record?->is_system)
                                            ->dehydrated()
                                            ->maxLength(100),
                                        Toggle::make('is_published')
                                            ->label(__('ui.admin_is_published'))
                                            ->default(true),
                                        DateTimePicker::make('published_at')
                                            ->label(__('ui.admin_published_at'))
                                            ->nullable(),
                                        SortableColumns::formInput(),
                                    ]),
                                Section::make(__('ui.admin_page_sections'))
                                    ->schema([
                                        Builder::make('sections')
                                            ->label(__('ui.admin_page_sections'))
                                            ->blocks(PageBuilderBlocks::all())
                                            ->collapsible()
                                            ->cloneable()
                                            ->reorderableWithButtons()
                                            ->default([]),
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
                TextColumn::make('title')
                    ->label(__('ui.admin_page_title'))
                    ->searchable(),
                TextColumn::make('slug')
                    ->label(__('ui.admin_page_slug'))
                    ->badge()
                    ->searchable(),
                ToggleColumn::make('is_published')
                    ->label(__('ui.admin_is_published')),
                IconColumn::make('is_system')
                    ->label(__('ui.admin_is_system'))
                    ->boolean(),
                SortableColumns::tableColumn(),
                TextColumn::make('updated_at')
                    ->label(__('ui.admin_updated_at'))
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('preview')
                    ->label(__('ui.admin_preview_page'))
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(static fn (Page $record): string => $record->publicUrl(app()->getLocale()).'?preview=1')
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(static fn (Page $record): bool => $record->is_system),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->action(static function (Collection $records): void {
                            foreach ($records as $record) {
                                if ($record instanceof Page && ! $record->is_system) {
                                    $record->delete();
                                }
                            }
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
