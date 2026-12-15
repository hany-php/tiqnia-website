<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Filament\Blocks\PageBuilderBlocks;
use App\Filament\Resources\PageResource\Pages\CreatePage;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\PageResource\Pages\ListPages;
use App\Filament\Resources\PageResource\Pages\PageStudio;
use App\Filament\Support\SectionExcelActions;
use App\Filament\Support\SortableColumns;
use App\Models\Page;
use App\Models\User;
use App\Services\SectionExcelService;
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
use Filament\Notifications\Notification;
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

    public static function isSuperAdmin(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->is_super_admin;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('PageTabs')
                    ->activeTab(static fn (): int => request()->query('tab') === 'builder' ? 2 : 1)
                    ->tabs([
                        Tab::make(__('ui.admin_tab_page_settings'))
                            ->icon(Heroicon::OutlinedCog6Tooth)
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
                                            ->disabled(static fn (?Page $record): bool => (bool) $record?->is_homepage)
                                            ->dehydrated()
                                            ->default(true),
                                        Toggle::make('is_homepage')
                                            ->label(__('ui.admin_is_homepage'))
                                            ->helperText(__('ui.admin_is_homepage_help'))
                                            ->disabled(static fn (?Page $record): bool => (bool) $record?->is_homepage)
                                            ->dehydrated()
                                            ->default(false),
                                        Toggle::make('is_system')
                                            ->label(__('ui.admin_is_system'))
                                            ->helperText(__('ui.admin_is_system_help'))
                                            ->visible(static fn (): bool => self::isSuperAdmin())
                                            ->dehydrated(static fn (): bool => self::isSuperAdmin())
                                            ->default(false),
                                        DateTimePicker::make('published_at')
                                            ->label(__('ui.admin_published_at'))
                                            ->nullable(),
                                        SortableColumns::formInput(),
                                    ]),
                            ]),
                        Tab::make(__('ui.admin_tab_page_builder'))
                            ->icon(Heroicon::OutlinedSquaresPlus)
                            ->schema([
                                Builder::make('sections')
                                    ->label(__('ui.admin_page_sections'))
                                    ->blocks(PageBuilderBlocks::all())
                                    ->blockPickerColumns(2)
                                    ->addActionLabel(__('ui.admin_add_page_section'))
                                    ->collapsed()
                                    ->collapsible()
                                    ->cloneable()
                                    ->reorderableWithButtons()
                                    ->default([]),
                            ]),
                        Tab::make(__('ui.admin_tab_page_seo'))
                            ->icon(Heroicon::OutlinedMagnifyingGlass)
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
                IconColumn::make('is_homepage')
                    ->label(__('ui.admin_is_homepage'))
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedHome)
                    ->falseIcon(Heroicon::OutlinedHome)
                    ->trueColor('success')
                    ->falseColor('gray')
                    ->tooltip(static fn (Page $record): string => $record->is_homepage
                        ? __('ui.admin_is_homepage')
                        : __('ui.admin_set_as_homepage'))
                    ->action(static function (Page $record): void {
                        $user = auth()->user();

                        if ($record->is_homepage || ! ($user instanceof User && $user->can('update', $record))) {
                            return;
                        }

                        $record->setAsHomepage();

                        Notification::make()
                            ->title(__('ui.admin_homepage_updated'))
                            ->success()
                            ->send();
                    }),
                ToggleColumn::make('is_published')
                    ->label(__('ui.admin_is_published'))
                    ->disabled(static fn (Page $record): bool => $record->is_homepage),
                IconColumn::make('is_system')
                    ->label(__('ui.admin_is_system'))
                    ->boolean()
                    ->tooltip(static fn (): ?string => self::isSuperAdmin()
                        ? __('ui.admin_toggle_is_system_tooltip')
                        : null)
                    ->action(static function (Page $record): void {
                        if (! self::isSuperAdmin()) {
                            return;
                        }

                        $record->forceFill(['is_system' => ! $record->is_system])->save();

                        Notification::make()
                            ->title($record->is_system
                                ? __('ui.admin_system_page_enabled')
                                : __('ui.admin_system_page_disabled'))
                            ->success()
                            ->send();
                    }),
                SortableColumns::tableColumn(),
                TextColumn::make('updated_at')
                    ->label(__('ui.admin_updated_at'))
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('studio')
                    ->label(__('ui.admin_page_studio_nav'))
                    ->icon(Heroicon::OutlinedPaintBrush)
                    ->color('primary')
                    ->url(static fn (Page $record): string => self::getUrl('studio', ['record' => $record]))
                    ->extraAttributes(['target' => '_blank', 'rel' => 'opener']),
                Action::make('preview')
                    ->label(__('ui.admin_preview_page'))
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(static fn (Page $record): string => $record->publicUrl(app()->getLocale()).'?preview=1')
                    ->extraAttributes(['target' => '_blank', 'rel' => 'opener']),
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(static fn (Page $record): bool => $record->is_system || $record->is_homepage),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    SectionExcelActions::bulkExportAction(
                        SectionExcelService::SECTION_PAGES,
                        AdminPermission::PagesView,
                    ),
                    DeleteBulkAction::make()
                        ->action(static function (Collection $records): void {
                            foreach ($records as $record) {
                                if ($record instanceof Page && ! $record->is_system && ! $record->is_homepage) {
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
            'studio' => PageStudio::route('/{record}/studio'),
        ];
    }
}
