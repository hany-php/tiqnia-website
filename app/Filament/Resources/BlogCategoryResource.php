<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Filament\Resources\BlogCategoryResource\Pages\CreateBlogCategory;
use App\Filament\Resources\BlogCategoryResource\Pages\EditBlogCategory;
use App\Filament\Resources\BlogCategoryResource\Pages\ListBlogCategories;
use App\Filament\Support\SortableColumns;
use App\Models\BlogCategory;
use App\Models\User;
use App\Services\MaterialSymbolCatalog;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

class BlogCategoryResource extends Resource
{
    use Translatable;

    protected static ?string $model = BlogCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolderOpen;

    protected static ?int $navigationSort = 10;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Blog;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_blog_categories_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_blog_category_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_blog_categories_label');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount('posts');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('BlogCategoryTabs')
                    ->tabs([
                        Tab::make(__('ui.admin_blog_category_details_tab'))
                            ->schema([
                                Section::make()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('name')
                                            ->label(__('ui.admin_title'))
                                            ->required()
                                            ->maxLength(120)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(static function (?string $state, Set $set, Get $get): void {
                                                if (trim((string) $get('slug')) === '' && is_string($state) && trim($state) !== '') {
                                                    $candidate = Str::slug($state);
                                                    if ($candidate !== '') {
                                                        $set('slug', $candidate);
                                                    }
                                                }
                                            }),
                                        TextInput::make('slug')
                                            ->label(__('ui.admin_slug'))
                                            ->required()
                                            ->maxLength(120)
                                            ->regex('/^[a-z0-9-]+$/')
                                            ->unique(ignoreRecord: true),
                                        Select::make('icon')
                                            ->label(__('ui.admin_item_icon'))
                                            ->options(static fn (): array => MaterialSymbolCatalog::trustBadgeDefaultOptions())
                                            ->getSearchResultsUsing(static fn (string $search): array => MaterialSymbolCatalog::searchSymbolOptions($search))
                                            ->getOptionLabelUsing(static fn ($value): ?string => is_string($value) ? MaterialSymbolCatalog::labelHtmlForSymbol($value) : null)
                                            ->allowHtml()
                                            ->searchable()
                                            ->nullable(),
                                        TextInput::make('sort_order')
                                            ->label(__('ui.admin_sort_order'))
                                            ->numeric()
                                            ->minValue(0)
                                            ->default(0),
                                        Textarea::make('description')
                                            ->label(__('ui.admin_description'))
                                            ->rows(3)
                                            ->maxLength(1000)
                                            ->columnSpanFull(),
                                        Toggle::make('is_active')
                                            ->label(__('ui.admin_blog_category_active'))
                                            ->default(true),
                                    ]),
                            ]),
                        Tab::make(__('ui.admin_tab_seo'))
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
            ->columns([
                TextColumn::make('name')
                    ->label(__('ui.admin_title'))
                    ->searchable()
                    ->weight('semibold'),
                TextColumn::make('slug')
                    ->label(__('ui.admin_slug'))
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('posts_count')
                    ->label(__('ui.admin_blog_posts_count'))
                    ->badge()
                    ->color('info')
                    ->sortable(),
                ToggleColumn::make('is_active')
                    ->label(__('ui.admin_blog_category_active')),
                SortableColumns::tableColumn(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order', static function (): bool {
                $user = auth()->user();

                return $user instanceof User && $user->hasPermission(AdminPermission::BlogCategoriesReorder);
            })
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
            'index' => ListBlogCategories::route('/'),
            'create' => CreateBlogCategory::route('/create'),
            'edit' => EditBlogCategory::route('/{record}/edit'),
        ];
    }
}
