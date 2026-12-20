<?php

declare(strict_types=1);

namespace App\Filament\Resources\OrderResource\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource;
use App\Filament\Support\OrderShipmentActions;
use App\Models\Order;
use App\Services\OrderPlacementService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use LogicException;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('confirmOrder')
                ->label(__('ui.admin_order_confirm'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => $this->record instanceof Order && $this->record->status === OrderStatus::New)
                ->requiresConfirmation()
                ->action(function (OrderPlacementService $placementService): void {
                    if (! $this->record instanceof Order) {
                        return;
                    }

                    try {
                        $this->record = $placementService->confirm($this->record);
                    } catch (LogicException) {
                        Notification::make()
                            ->title(__('ui.admin_order_confirm_failed'))
                            ->danger()
                            ->send();

                        return;
                    }

                    $this->refreshFormData(['status']);

                    Notification::make()
                        ->title(__('ui.admin_order_confirmed'))
                        ->success()
                        ->send();
                }),
            Action::make('cancelOrder')
                ->label(__('ui.admin_order_cancel'))
                ->icon(Heroicon::OutlinedXMark)
                ->color('danger')
                ->visible(fn (): bool => $this->record instanceof Order && ! $this->record->status->isTerminal())
                ->requiresConfirmation()
                ->action(function (OrderPlacementService $placementService): void {
                    if (! $this->record instanceof Order) {
                        return;
                    }

                    try {
                        $this->record = $placementService->cancel($this->record);
                    } catch (LogicException) {
                        Notification::make()
                            ->title(__('ui.admin_order_cancel_failed'))
                            ->danger()
                            ->send();

                        return;
                    }

                    $this->refreshFormData(['status']);

                    Notification::make()
                        ->title(__('ui.admin_order_cancelled'))
                        ->body(__('ui.admin_order_stock_restored'))
                        ->success()
                        ->send();
                }),
            Action::make('printInvoice')
                ->label(__('ui.invoice_print_btn'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('gray')
                ->visible(fn (): bool => $this->record instanceof Order && (auth()->user()?->can('view', $this->record) ?? false))
                ->url(fn (): string => route('admin.orders.invoice', ['order' => $this->record]), true),
            OrderShipmentActions::recordShipment(),
            OrderShipmentActions::printWaybill(),
            EditAction::make(),
        ];
    }
}
