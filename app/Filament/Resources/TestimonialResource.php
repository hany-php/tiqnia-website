<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Filament\Resources\TestimonialResource\Pages\CreateTestimonial;
use App\Filament\Resources\TestimonialResource\Pages\EditTestimonial;
use App\Filament\Resources\TestimonialResource\Pages\ListTestimonials;
use App\Filament\Support\SectionExcelActions;
use App\Filament\Support\SortableColumns;
use App\Models\Testimonial;
use App\Services\SectionExcelService;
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
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

class TestimonialResource extends Resource
{
    use Translatable;

    protected static ?string $model = Testimonial::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 25;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Engagement;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_testimonials_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_testimonial_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_testimonials_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        TextInput::make('author_name')
                            ->label(__('ui.admin_testimonial_author'))
                            ->required()
                            ->maxLength(120),
                        TextInput::make('author_role')
                            ->label(__('ui.admin_testimonial_role'))
                            ->maxLength(120),
                        Select::make('rating')
                            ->label(__('ui.admin_rating'))
                            ->options([
                                5 => '5 ★',
                                4 => '4 ★',
                                3 => '3 ★',
                                2 => '2 ★',
                                1 => '1 ★',
                            ])
                            ->default(5)
                            ->required(),
                        SortableColumns::formInput(),
                        Toggle::make('is_published')
                            ->label(__('ui.admin_is_published'))
                            ->default(true),
                        Toggle::make('is_featured')
                            ->label(__('ui.admin_is_featured'))
                            ->default(true),
                        Textarea::make('quote')
                            ->label(__('ui.admin_testimonial_quote'))
                            ->rows(4)
                            ->required()
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return SortableColumns::configureTable($table)
            ->columns([
                TextColumn::make('author_name')
                    ->label(__('ui.admin_testimonial_author'))
                    ->searchable(),
                TextColumn::make('author_role')
                    ->label(__('ui.admin_testimonial_role')),
                TextColumn::make('rating')
                    ->label(__('ui.admin_rating'))
                    ->badge(),
                ToggleColumn::make('is_published')
                    ->label(__('ui.admin_is_published')),
                ToggleColumn::make('is_featured')
                    ->label(__('ui.admin_is_featured')),
                SortableColumns::tableColumn(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    SectionExcelActions::bulkExportAction(
                        SectionExcelService::SECTION_TESTIMONIALS,
                        AdminPermission::TestimonialsView,
                    ),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTestimonials::route('/'),
            'create' => CreateTestimonial::route('/create'),
            'edit' => EditTestimonial::route('/{record}/edit'),
        ];
    }
}
