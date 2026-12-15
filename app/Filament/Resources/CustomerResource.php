<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Filament\Resources\CustomerResource\Pages\EditCustomer;
use App\Filament\Resources\CustomerResource\Pages\ListCustomers;
use App\Models\Customer;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 4;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Catalog;

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_customers_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_customer_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_customers_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('ui.admin_customer_profile_section'))
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label(__('ui.store_checkout_name'))
                        ->required()
                        ->maxLength(120),
                    TextInput::make('phone')
                        ->label(__('ui.store_checkout_phone'))
                        ->required()
                        ->maxLength(30)
                        ->unique(ignoreRecord: true),
                    TextInput::make('email')
                        ->label(__('ui.contact_email'))
                        ->email()
                        ->required()
                        ->maxLength(150)
                        ->unique(ignoreRecord: true),
                    Select::make('locale')
                        ->label(__('ui.customer_preferred_locale'))
                        ->options([
                            'ar' => 'العربية',
                            'en' => 'English',
                        ])
                        ->required(),
                    Toggle::make('is_active')
                        ->label(__('ui.admin_customer_is_active'))
                        ->helperText(__('ui.admin_customer_is_active_help')),
                    Placeholder::make('last_login_at_display')
                        ->label(__('ui.admin_customer_last_login'))
                        ->content(static fn (?Customer $record): string => $record?->last_login_at?->format('Y-m-d H:i') ?? '—'),
                ]),
            Section::make(__('ui.admin_customer_addresses_section'))
                ->schema([
                    Placeholder::make('addresses_summary')
                        ->label(__('ui.customer_nav_addresses'))
                        ->content(static function (?Customer $record): string {
                            if (! $record instanceof Customer) {
                                return '—';
                            }

                            $lines = $record->addresses()->get()->map(
                                static fn ($addr): string => $addr->label.' — '.$addr->formattedFullAddress().' ('.$addr->phone.')',
                            )->all();

                            return $lines !== [] ? implode(' | ', $lines) : '—';
                        }),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->withCount('orders')->withSum('orders', 'total'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label(__('ui.store_checkout_name'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('phone')
                    ->label(__('ui.store_checkout_phone'))
                    ->searchable()
                    ->copyable(),
                TextColumn::make('email')
                    ->label(__('ui.contact_email'))
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('orders_count')
                    ->label(__('ui.admin_orders_label'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('orders_sum_total')
                    ->label(__('ui.admin_customer_total_spent'))
                    ->formatStateUsing(static fn (mixed $state): string => Money::format((int) ($state ?? 0), 'ar'))
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label(__('ui.admin_customer_is_active'))
                    ->boolean()
                    ->sortable(),
                TextColumn::make('last_login_at')
                    ->label(__('ui.admin_customer_last_login'))
                    ->dateTime('Y-m-d H:i')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label(__('ui.admin_customer_is_active')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'edit' => EditCustomer::route('/{record}/edit'),
        ];
    }
}
