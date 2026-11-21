<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\NavigationLocation;
use App\Filament\Resources\NavigationItemResource\Pages\CreateNavigationItem;
use App\Filament\Resources\NavigationItemResource\Pages\EditNavigationItem;
use App\Filament\Resources\NavigationItemResource\Pages\ListNavigationItems;
use App\Models\NavigationItem;
use App\Services\SafeUrlValidator;
use BackedEnum;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

class NavigationItemResource extends Resource
{
    use Translatable;

    protected static ?string $model = NavigationItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3BottomLeft;

    protected static ?int $navigationSort = 20;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('ui.admin_nav_group_settings');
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
                            ->required(),
                        TextInput::make('label')
                            ->label(__('ui.admin_nav_label'))
                            ->required()
                            ->maxLength(80),
                        TextInput::make('url')
                            ->label(__('ui.admin_nav_url'))
                            ->placeholder('/#services')
                            ->required()
                            ->maxLength(255)
                            ->rule(static function (): Closure {
                                return static function (string $attribute, mixed $value, Closure $fail): void {
                                    if (! app(SafeUrlValidator::class)->isSafeNavigationUrl(is_string($value) ? $value : null)) {
                                        $fail(__('ui.validation_invalid_navigation_url'));
                                    }
                                };
                            }),
                        TextInput::make('sort_order')
                            ->label(__('ui.admin_sort_order'))
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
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
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('location')
                    ->label(__('ui.admin_nav_location'))
                    ->badge()
                    ->formatStateUsing(static fn (mixed $state): string => $state instanceof NavigationLocation ? $state->label() : (string) $state)
                    ->sortable(),
                TextColumn::make('label')
                    ->label(__('ui.admin_nav_label'))
                    ->searchable(),
                TextColumn::make('url')
                    ->label(__('ui.admin_nav_url')),
                ToggleColumn::make('is_visible')
                    ->label(__('ui.admin_is_visible')),
                IconColumn::make('is_cta')
                    ->label(__('ui.admin_is_cta'))
                    ->boolean(),
                TextColumn::make('sort_order')
                    ->label(__('ui.admin_sort_order'))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('location')
                    ->label(__('ui.admin_nav_location'))
                    ->options(NavigationLocation::options()),
            ])
            ->recordActions([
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
            'index' => ListNavigationItems::route('/'),
            'create' => CreateNavigationItem::route('/create'),
            'edit' => EditNavigationItem::route('/{record}/edit'),
        ];
    }
}
