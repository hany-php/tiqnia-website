<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Enums\NavigationLocation;
use App\Filament\Resources\NavigationItemResource\Pages\CreateNavigationItem;
use App\Filament\Resources\NavigationItemResource\Pages\EditNavigationItem;
use App\Filament\Resources\NavigationItemResource\Pages\ListNavigationItems;
use App\Filament\Support\SectionExcelActions;
use App\Filament\Support\SortableColumns;
use App\Models\NavigationItem;
use App\Models\User;
use App\Services\SafeUrlValidator;
use App\Services\SectionExcelService;
use App\Services\SiteLinkCatalog;
use App\Services\SiteShellData;
use BackedEnum;
use Closure;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

class NavigationItemResource extends Resource
{
    use Translatable;

    protected static ?string $model = NavigationItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3BottomLeft;

    protected static ?int $navigationSort = 10;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Content;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_nav_items_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_nav_item_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_nav_items_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        Select::make('location')
                            ->label(__('ui.admin_nav_location'))
                            ->options(NavigationLocation::options())
                            ->default(NavigationLocation::Header->value)
                            ->live()
                            ->required(),
                        Select::make('parent_id')
                            ->label(__('ui.admin_nav_parent'))
                            ->helperText(__('ui.admin_nav_parent_help'))
                            ->options(static fn (?NavigationItem $record): array => NavigationItem::query()
                                ->where('location', NavigationLocation::Header->value)
                                ->whereNull('parent_id')
                                ->when($record !== null, static fn ($q) => $q->whereKeyNot($record->getKey()))
                                ->ordered()
                                ->get()
                                ->mapWithKeys(static fn (NavigationItem $item): array => [
                                    $item->id => (string) $item->getTranslation('label', app()->getLocale(), true),
                                ])
                                ->all())
                            ->searchable()
                            ->nullable()
                            ->visible(static fn (Get $get): bool => $get('location') === NavigationLocation::Header->value),
                        Select::make('link_type')
                            ->label(__('ui.admin_nav_link_type'))
                            ->options(static fn (): array => SiteLinkCatalog::typeOptions())
                            ->dehydrated(false)
                            ->live()
                            ->afterStateHydrated(static function (Select $component, ?NavigationItem $record): void {
                                $component->state($record !== null ? SiteLinkCatalog::detectType($record->url) : 'core');
                            })
                            ->afterStateUpdated(static function (?string $state, Set $set): void {
                                $set('link_target', null);

                                if ($state === 'empty') {
                                    $set('url', '#');
                                }
                            }),
                        Select::make('link_target')
                            ->label(__('ui.admin_nav_link_target'))
                            ->options(static fn (Get $get): array => SiteLinkCatalog::optionsForType((string) ($get('link_type') ?? 'core')))
                            ->searchable()
                            ->dehydrated(false)
                            ->live()
                            ->visible(static fn (Get $get): bool => ! in_array((string) ($get('link_type') ?? 'core'), ['external', 'anchor', 'empty'], true))
                            ->afterStateHydrated(static function (Select $component, ?NavigationItem $record): void {
                                if ($record !== null) {
                                    $component->state($record->url);
                                }
                            })
                            ->afterStateUpdated(static function (?string $state, Get $get, Set $set): void {
                                if ($state === null || trim($state) === '') {
                                    return;
                                }

                                $set('url', $state);

                                if (trim((string) ($get('label') ?? '')) === '') {
                                    $options = SiteLinkCatalog::optionsForType((string) ($get('link_type') ?? 'core'));
                                    if (isset($options[$state])) {
                                        $set('label', $options[$state]);
                                    }
                                }
                            }),
                        TextInput::make('label')
                            ->label(__('ui.admin_nav_label'))
                            ->required()
                            ->maxLength(80),
                        TextInput::make('url')
                            ->label(__('ui.admin_nav_url'))
                            ->placeholder('/shop')
                            ->required()
                            ->readOnly(static fn (Get $get): bool => $get('link_type') === 'empty')
                            ->maxLength(255)
                            ->rule(static function (): Closure {
                                return static function (string $attribute, mixed $value, Closure $fail): void {
                                    if (! app(SafeUrlValidator::class)->isSafeNavigationUrl(is_string($value) ? $value : null)) {
                                        $fail(__('ui.validation_invalid_navigation_url'));
                                    }
                                };
                            }),
                        SortableColumns::formInput(),
                        Toggle::make('is_visible')
                            ->label(__('ui.admin_is_visible'))
                            ->default(true),
                        Toggle::make('is_cta')
                            ->label(__('ui.admin_is_cta'))
                            ->default(false),
                        Toggle::make('open_in_new_tab')
                            ->label(__('ui.admin_open_in_new_tab'))
                            ->default(false),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return SortableColumns::configureTable($table)
            ->columns([
                TextColumn::make('location')
                    ->label(__('ui.admin_nav_location'))
                    ->badge()
                    ->formatStateUsing(static fn (mixed $state): string => $state instanceof NavigationLocation ? $state->label() : (string) $state)
                    ->sortable(),
                TextColumn::make('label')
                    ->label(__('ui.admin_nav_label'))
                    ->searchable(),
                TextColumn::make('parent.label')
                    ->label(__('ui.admin_nav_parent'))
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('url')
                    ->label(__('ui.admin_nav_url'))
                    ->searchable(),
                ToggleColumn::make('is_visible')
                    ->label(__('ui.admin_is_visible')),
                IconColumn::make('is_cta')
                    ->label(__('ui.admin_is_cta'))
                    ->boolean(),
                SortableColumns::tableColumn(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    SectionExcelActions::bulkExportAction(
                        SectionExcelService::SECTION_NAVIGATION_ITEMS,
                        AdminPermission::NavigationView,
                    ),
                    BulkAction::make('showSelected')
                        ->label(__('ui.admin_nav_bulk_show'))
                        ->icon(Heroicon::OutlinedEye)
                        ->color('success')
                        ->visible(static fn (): bool => auth()->user() instanceof User && auth()->user()->hasPermission(AdminPermission::NavigationUpdate))
                        ->action(static function (Collection $records): void {
                            $user = auth()->user();
                            abort_unless($user instanceof User && $user->hasPermission(AdminPermission::NavigationUpdate), 403);

                            foreach ($records as $record) {
                                if ($record instanceof NavigationItem) {
                                    $record->forceFill(['is_visible' => true])->save();
                                }
                            }

                            SiteShellData::flushCache();
                            Notification::make()->title(__('ui.admin_bulk_updated'))->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('hideSelected')
                        ->label(__('ui.admin_nav_bulk_hide'))
                        ->icon(Heroicon::OutlinedEyeSlash)
                        ->color('gray')
                        ->visible(static fn (): bool => auth()->user() instanceof User && auth()->user()->hasPermission(AdminPermission::NavigationUpdate))
                        ->action(static function (Collection $records): void {
                            $user = auth()->user();
                            abort_unless($user instanceof User && $user->hasPermission(AdminPermission::NavigationUpdate), 403);

                            foreach ($records as $record) {
                                if ($record instanceof NavigationItem) {
                                    $record->forceFill(['is_visible' => false])->save();
                                }
                            }

                            SiteShellData::flushCache();
                            Notification::make()->title(__('ui.admin_bulk_updated'))->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNavigationItems::route('/'),
            'create' => CreateNavigationItem::route('/create'),
            'edit' => EditNavigationItem::route('/{record}/edit'),
        ];
    }
}
