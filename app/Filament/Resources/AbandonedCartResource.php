<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Filament\Resources\AbandonedCartResource\Pages\ListAbandonedCarts;
use App\Models\AbandonedCart;
use App\Settings\GeneralSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class AbandonedCartResource extends Resource
{
    protected static ?string $model = AbandonedCart::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static ?int $navigationSort = 27;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Catalog;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_abandoned_carts_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_abandoned_cart_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_abandoned_carts_label');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('customer_name')->label(__('ui.admin_order_customer'))->placeholder('—')->searchable(),
                TextColumn::make('contact_phone')->label(__('ui.admin_order_phone'))->placeholder('—')->searchable(),
                TextColumn::make('contact_email')->label(__('ui.contact_email'))->placeholder('—')->searchable(),
                TextColumn::make('items_count')
                    ->label(__('ui.admin_abandoned_cart_items_count'))
                    ->getStateUsing(static fn (AbandonedCart $record): int => $record->totalItemsCount())
                    ->badge(),
                IconColumn::make('contacted_at')
                    ->label(__('ui.admin_abandoned_cart_contacted'))
                    ->boolean()
                    ->getStateUsing(static fn (AbandonedCart $record): bool => $record->contacted_at !== null),
                TextColumn::make('expires_at')->label(__('ui.admin_created_at'))->date('Y-m-d')->sortable(),
            ])
            ->filters([
                TernaryFilter::make('contacted_at')
                    ->label(__('ui.admin_abandoned_cart_contacted'))
                    ->nullable(),
            ])
            ->recordActions([
                Action::make('whatsappReminder')
                    ->label(__('ui.admin_abandoned_cart_whatsapp'))
                    ->icon(Heroicon::OutlinedChatBubbleOvalLeftEllipsis)
                    ->color('success')
                    ->visible(static fn (AbandonedCart $record): bool => $record->contact_phone !== null && (auth()->user()?->can('view', $record) ?? false))
                    ->url(static function (AbandonedCart $record): string {
                        $company = (string) (app(GeneralSettings::class)->company_name[$record->locale] ?? 'تقنية');

                        return $record->whatsappUrl($company) ?? '#';
                    }, true),
                Action::make('markContacted')
                    ->label(__('ui.admin_abandoned_cart_mark_contacted'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('info')
                    ->visible(static fn (AbandonedCart $record): bool => $record->contacted_at === null && (auth()->user()?->can('update', $record) ?? false))
                    ->action(static function (AbandonedCart $record): void {
                        abort_unless(auth()->user()?->can('update', $record) ?? false, 403);
                        $record->forceFill(['contacted_at' => now()])->save();
                        Notification::make()->title(__('ui.admin_abandoned_cart_contacted_done'))->success()->send();
                    }),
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
            'index' => ListAbandonedCarts::route('/'),
        ];
    }
}
