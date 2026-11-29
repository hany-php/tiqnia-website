<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Filament\Resources\FaqResource\Pages\CreateFaq;
use App\Filament\Resources\FaqResource\Pages\EditFaq;
use App\Filament\Resources\FaqResource\Pages\ListFaqs;
use App\Filament\Support\SectionExcelActions;
use App\Filament\Support\SortableColumns;
use App\Models\Faq;
use App\Models\Service;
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

class FaqResource extends Resource
{
    use Translatable;

    protected static ?string $model = Faq::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static ?int $navigationSort = 30;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Engagement;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_faqs_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_faq_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_faqs_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        Select::make('service_id')
                            ->label(__('ui.admin_related_service'))
                            ->options(static fn (): array => Service::query()
                                ->ordered()
                                ->get()
                                ->mapWithKeys(static fn (Service $service): array => [
                                    $service->id => $service->getTranslation('title', app()->getLocale()),
                                ])
                                ->all())
                            ->searchable()
                            ->nullable(),
                        SortableColumns::formInput(),
                        Toggle::make('is_published')
                            ->label(__('ui.admin_is_published'))
                            ->default(true)
                            ->columnSpanFull(),
                        TextInput::make('question')
                            ->label(__('ui.admin_faq_question'))
                            ->required()
                            ->maxLength(220)
                            ->columnSpanFull(),
                        Textarea::make('answer')
                            ->label(__('ui.admin_faq_answer'))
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
                TextColumn::make('question')
                    ->label(__('ui.admin_faq_question'))
                    ->searchable()
                    ->limit(60),
                TextColumn::make('service.title')
                    ->label(__('ui.admin_related_service'))
                    ->badge(),
                ToggleColumn::make('is_published')
                    ->label(__('ui.admin_is_published')),
                SortableColumns::tableColumn(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    SectionExcelActions::bulkExportAction(
                        SectionExcelService::SECTION_FAQS,
                        AdminPermission::FaqsView,
                    ),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFaqs::route('/'),
            'create' => CreateFaq::route('/create'),
            'edit' => EditFaq::route('/{record}/edit'),
        ];
    }
}
