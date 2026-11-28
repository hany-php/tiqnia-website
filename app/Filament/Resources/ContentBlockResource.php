<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Enums\BlockBackground;
use App\Filament\Blocks\PageBuilderBlocks;
use App\Filament\Resources\ContentBlockResource\Pages\CreateContentBlock;
use App\Filament\Resources\ContentBlockResource\Pages\EditContentBlock;
use App\Filament\Resources\ContentBlockResource\Pages\ListContentBlocks;
use App\Filament\Support\SortableColumns;
use App\Models\ContentBlock;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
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

class ContentBlockResource extends Resource
{
    use Translatable;

    protected static ?string $model = ContentBlock::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 7;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Content;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_content_blocks_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_content_block_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_content_blocks_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('ui.admin_custom_block_general_section'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('ui.admin_custom_block_name'))
                            ->required()
                            ->maxLength(160),
                        TextInput::make('key')
                            ->label(__('ui.admin_custom_block_key'))
                            ->required()
                            ->regex('/^[a-z0-9-]+$/')
                            ->unique(ignoreRecord: true)
                            ->helperText(__('ui.admin_custom_block_key_help'))
                            ->maxLength(100),
                        Select::make('layout')
                            ->label(__('ui.admin_block_layout'))
                            ->options(static fn (): array => ContentBlock::layoutOptions())
                            ->default('text_only')
                            ->required(),
                        Select::make('default_background')
                            ->label(__('ui.admin_block_background'))
                            ->options(BlockBackground::options())
                            ->default(BlockBackground::Default->value)
                            ->required(),
                        Toggle::make('is_active')
                            ->label(__('ui.admin_is_active'))
                            ->helperText(__('ui.admin_custom_block_active_help'))
                            ->default(true),
                        SortableColumns::formInput(),
                    ]),
                Section::make(__('ui.admin_custom_block_content_section'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('eyebrow')
                            ->label(__('ui.admin_block_eyebrow'))
                            ->maxLength(120),
                        TextInput::make('heading')
                            ->label(__('ui.admin_block_heading'))
                            ->maxLength(180),
                        Textarea::make('subheading')
                            ->label(__('ui.admin_block_subheading'))
                            ->rows(2)
                            ->maxLength(360)
                            ->columnSpanFull(),
                        Textarea::make('body')
                            ->label(__('ui.admin_block_body'))
                            ->rows(5)
                            ->columnSpanFull(),
                        FileUpload::make('image')
                            ->label(__('ui.admin_block_image'))
                            ->image()
                            ->disk('public')
                            ->directory('content-blocks')
                            ->visibility('public')
                            ->maxSize(2048)
                            ->columnSpanFull(),
                        TextInput::make('cta_label')
                            ->label(__('ui.admin_primary_cta_label'))
                            ->maxLength(80),
                        TextInput::make('cta_url')
                            ->label(__('ui.admin_primary_cta_url'))
                            ->maxLength(255),
                        TextInput::make('secondary_cta_label')
                            ->label(__('ui.admin_secondary_cta_label'))
                            ->maxLength(80),
                        TextInput::make('secondary_cta_url')
                            ->label(__('ui.admin_secondary_cta_url'))
                            ->maxLength(255),
                    ]),
                Section::make(__('ui.admin_custom_block_items_section'))
                    ->schema([
                        Repeater::make('items')
                            ->label(__('ui.admin_custom_block_items_label'))
                            ->helperText(__('ui.admin_custom_block_items_help'))
                            ->schema([
                                Select::make('icon')
                                    ->label(__('ui.admin_item_icon'))
                                    ->options(PageBuilderBlocks::iconOptions())
                                    ->default('check_circle'),
                                TextInput::make('title')
                                    ->label(__('ui.admin_item_title'))
                                    ->required()
                                    ->maxLength(140),
                                Textarea::make('description')
                                    ->label(__('ui.admin_item_description'))
                                    ->rows(2)
                                    ->maxLength(300),
                            ])
                            ->columns(3)
                            ->reorderableWithButtons()
                            ->collapsible()
                            ->default([]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return SortableColumns::configureTable($table)
            ->columns([
                TextColumn::make('name')
                    ->label(__('ui.admin_custom_block_name'))
                    ->searchable(),
                TextColumn::make('key')
                    ->label(__('ui.admin_custom_block_key'))
                    ->badge()
                    ->searchable(),
                TextColumn::make('layout')
                    ->label(__('ui.admin_block_layout'))
                    ->formatStateUsing(static fn (string $state): string => ContentBlock::layoutOptions()[$state] ?? $state)
                    ->badge(),
                ToggleColumn::make('is_active')
                    ->label(__('ui.admin_is_active')),
                SortableColumns::tableColumn(),
                TextColumn::make('updated_at')
                    ->label(__('ui.admin_updated_at'))
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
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
            'index' => ListContentBlocks::route('/'),
            'create' => CreateContentBlock::route('/create'),
            'edit' => EditContentBlock::route('/{record}/edit'),
        ];
    }
}
