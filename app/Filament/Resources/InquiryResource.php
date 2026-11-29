<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Enums\InquiryStatus;
use App\Filament\Resources\InquiryResource\Pages\EditInquiry;
use App\Filament\Resources\InquiryResource\Pages\ListInquiries;
use App\Models\Inquiry;
use App\Models\Service;
use App\Models\User;
use BackedEnum;
use Carbon\CarbonInterface;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class InquiryResource extends Resource
{
    protected static ?string $model = Inquiry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?int $navigationSort = 22;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Engagement;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_inquiries_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_inquiry_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_inquiries_label');
    }

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();

        if (! $user instanceof User || ! $user->hasPermission(AdminPermission::InquiriesView)) {
            return null;
        }

        $count = Inquiry::query()->where('status', InquiryStatus::New->value)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('ui.admin_inquiry_name'))
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('phone')
                            ->label(__('ui.admin_inquiry_phone'))
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('email')
                            ->label(__('ui.admin_inquiry_email'))
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('service_slug')
                            ->label(__('ui.admin_inquiry_service'))
                            ->formatStateUsing(static fn (?string $state): string => self::formatServiceLabel($state))
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('locale')
                            ->label(__('ui.admin_inquiry_locale'))
                            ->formatStateUsing(static fn (?string $state): string => self::formatLocaleLabel($state))
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('email_sent_at')
                            ->label(__('ui.admin_inquiry_email_sent_at'))
                            ->formatStateUsing(static fn (mixed $state): string => self::formatTimestamp($state))
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('consent_accepted_at')
                            ->label(__('ui.admin_inquiry_consent_at'))
                            ->formatStateUsing(static fn (mixed $state): string => self::formatTimestamp($state))
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('created_at')
                            ->label(__('ui.admin_inquiry_created_at'))
                            ->formatStateUsing(static fn (mixed $state): string => self::formatTimestamp($state))
                            ->disabled()
                            ->dehydrated(false),
                        Textarea::make('message')
                            ->label(__('ui.admin_inquiry_message'))
                            ->rows(4)
                            ->disabled()
                            ->dehydrated(false)
                            ->columnSpanFull(),
                    ]),
                Section::make()
                    ->schema([
                        Select::make('status')
                            ->label(__('ui.admin_inquiry_status'))
                            ->options(InquiryStatus::options())
                            ->required(),
                        Textarea::make('admin_notes')
                            ->label(__('ui.admin_inquiry_admin_notes'))
                            ->rows(4),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label(__('ui.admin_inquiry_name'))
                    ->searchable()
                    ->weight('semibold'),
                TextColumn::make('phone')
                    ->label(__('ui.admin_inquiry_phone'))
                    ->searchable()
                    ->extraAttributes(['dir' => 'ltr']),
                TextColumn::make('service_slug')
                    ->label(__('ui.admin_inquiry_service'))
                    ->badge()
                    ->default('consultation')
                    ->formatStateUsing(static fn (?string $state): string => self::formatServiceLabel($state)),
                TextColumn::make('status')
                    ->label(__('ui.admin_inquiry_status'))
                    ->badge(),
                TextColumn::make('email_sent_at')
                    ->label(__('ui.admin_inquiry_email_sent_at'))
                    ->dateTime('Y-m-d H:i')
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label(__('ui.admin_inquiry_created_at'))
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('ui.admin_inquiry_status'))
                    ->options(InquiryStatus::options()),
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
            'index' => ListInquiries::route('/'),
            'edit' => EditInquiry::route('/{record}/edit'),
        ];
    }

    public static function formatServiceLabel(?string $slug): string
    {
        $normalized = trim((string) $slug);

        if ($normalized === '' || $normalized === 'consultation') {
            return __('ui.contact_service_consultation');
        }

        if ($normalized === 'other') {
            return __('ui.contact_service_other');
        }

        $service = Service::query()->where('slug', $normalized)->first();

        if ($service !== null) {
            return (string) $service->getTranslation('title', app()->getLocale(), true);
        }

        return $normalized;
    }

    public static function formatLocaleLabel(?string $locale): string
    {
        return match (strtolower(trim((string) $locale))) {
            'ar' => 'العربية',
            'en' => 'English',
            default => trim((string) $locale) !== '' ? (string) $locale : '—',
        };
    }

    private static function formatTimestamp(mixed $value): string
    {
        if ($value instanceof CarbonInterface) {
            return $value->format('Y-m-d H:i');
        }

        if (is_string($value) && trim($value) !== '') {
            return trim($value);
        }

        return '—';
    }
}
