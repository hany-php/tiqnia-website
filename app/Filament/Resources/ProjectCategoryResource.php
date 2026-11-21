<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Filament\Resources\ProjectCategoryResource\Pages\CreateProjectCategory;
use App\Filament\Resources\ProjectCategoryResource\Pages\EditProjectCategory;
use App\Filament\Resources\ProjectCategoryResource\Pages\ListProjectCategories;
use App\Filament\Support\SortableColumns;
use App\Models\ProjectCategory;
use BackedEnum;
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
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->label(__('ui.admin_category_name'))
                    ->searchable(),
                TextColumn::make('slug')
                    ->label(__('ui.admin_page_slug'))
                    ->badge()
                    ->searchable(),
                TextColumn::make('projects_count')
                    ->label(__('ui.admin_projects_label'))
                    ->counts('projects'),
                ToggleColumn::make('is_active')
                    ->label(__('ui.admin_is_active')),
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
