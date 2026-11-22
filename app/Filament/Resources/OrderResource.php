<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource\Pages\CreateOrder;
use App\Filament\Resources\OrderResource\Pages\EditOrder;
use App\Filament\Resources\OrderResource\Pages\ListOrders;
use App\Filament\Resources\OrderResource\Pages\ViewOrder;
use App\Models\Order;
use App\Services\OrderPlacementService;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use LogicException;
use UnitEnum;

// Target path in repo: app/Filament/Resources/OrderResource.php
//
// Orders come from the public checkout AND from the panel (manual
// phone / walk-in orders, CreateOrder page — decided with Hany
// 22 Nov 2026 18:29). Both paths reuse OrderPlacementService::place(),
// so stock is deducted once, at creation, in one transaction.
//
// Stock lifecycle (see OrderPlacementService header for the full rule):
// - "Confirm order" only changes the status new -> confirmed and
//   never touches stock (it was deducted at placement).
// - "Cancel order" changes the status to cancelled AND restores the
//   stock, exactly once (guarded by orders.stock_restored_at).
// - The status dropdown in the edit form deliberately EXCLUDES
//   "cancelled": cancelling must go through the Cancel action, so
//   the stock restore can never be bypassed by editing the status.

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    // TODO (verify at build time): confirm against the existing resources'
    // navigationSort values. Only ProjectResource (15) was verified.
    protected static ?int $navigationSort = 22;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Catalog;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_orders_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_order_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_orders_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('ui.admin_order_details'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('reference')
                            ->label(__('ui.admin_order_reference'))
                            ->disabled()
                            ->dehydrated(false),
                        Select::make('status')
                            ->label(__('ui.admin_order_status'))
                            // "Cancelled" is deliberately excluded: cancelling
                            // must go through the Cancel table action, so the
                            // stock restore in OrderPlacementService::cancel()
                            // can never be bypassed by editing the status.
                            ->options(collect(OrderStatus::options())->except(OrderStatus::Cancelled->value)->all())
                            ->helperText(__('ui.admin_order_status_helper'))
                            ->required()
                            ->disabled(static fn (?Order $record): bool => $record === null || $record->status->isTerminal()),
                        TextInput::make('fulfilment')
                            ->label(__('ui.admin_order_fulfilment'))
                            ->disabled()
                            ->dehydrated(false)
                            ->formatStateUsing(static fn ($state): string => $state instanceof FulfilmentMethod ? $state->getLabel() : (string) $state),
                        Textarea::make('admin_notes')
                            ->label(__('ui.admin_order_notes'))
                            ->rows(3)
                            ->maxLength(1000)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('reference')
                    ->label(__('ui.admin_order_reference'))
                    ->searchable(),
                TextColumn::make('customer_name')
                    ->label(__('ui.admin_order_customer'))
                    ->searchable(),
                TextColumn::make('customer_phone')
                    ->label(__('ui.admin_order_phone'))
                    ->searchable(),
                TextColumn::make('status')
                    ->label(__('ui.admin_order_status'))
                    ->badge(),
                TextColumn::make('fulfilment')
                    ->label(__('ui.admin_order_fulfilment'))
                    ->badge(),
                TextColumn::make('total')
                    ->label(__('ui.admin_order_total'))
                    ->formatStateUsing(static fn ($state): string => Money::format((int) $state))
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('ui.admin_created_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('ui.admin_order_status'))
                    ->options(OrderStatus::options()),
                SelectFilter::make('fulfilment')
                    ->label(__('ui.admin_order_fulfilment'))
                    ->options(FulfilmentMethod::options()),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('confirmOrder')
                    ->label(__('ui.admin_order_confirm'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(static fn (Order $record): bool => $record->status === OrderStatus::New)
                    ->requiresConfirmation()
                    ->action(function (Order $record, OrderPlacementService $placementService): void {
                        // Status only — stock was already deducted once at
                        // placement (checkout or manual panel order).
                        try {
                            $placementService->confirm($record);
                        } catch (LogicException) {
                            Notification::make()
                                ->title(__('ui.admin_order_confirm_failed'))
                                ->danger()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title(__('ui.admin_order_confirmed'))
                            ->success()
                            ->send();
                    }),
                Action::make('cancelOrder')
                    ->label(__('ui.admin_order_cancel'))
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->visible(static fn (Order $record): bool => ! $record->status->isTerminal())
                    ->requiresConfirmation()
                    ->action(function (Order $record, OrderPlacementService $placementService): void {
                        // Cancels the order AND restores its stock, once
                        // only (guarded by orders.stock_restored_at).
                        try {
                            $placementService->cancel($record);
                        } catch (LogicException) {
                            Notification::make()
                                ->title(__('ui.admin_order_cancel_failed'))
                                ->danger()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title(__('ui.admin_order_cancelled'))
                            ->body(__('ui.admin_order_stock_restored'))
                            ->success()
                            ->send();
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
            'index' => ListOrders::route('/'),
            'create' => CreateOrder::route('/create'),
            'view' => ViewOrder::route('/{record}'),
            'edit' => EditOrder::route('/{record}/edit'),
        ];
    }
}
