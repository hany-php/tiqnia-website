<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Models\Order;
use App\Services\ShipmentService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

final class OrderShipmentActions
{
    public static function recordShipment(): Action
    {
        return Action::make('recordShipment')
            ->label(__('ui.admin_shipment_record_btn'))
            ->icon(Heroicon::OutlinedTruck)
            ->color('info')
            ->visible(static fn (Order $record): bool => ! $record->status->isTerminal() && (auth()->user()?->can('update', $record) ?? false))
            ->fillForm(static fn (Order $record): array => [
                'carrier' => in_array($record->carrier_name, array_keys(app(ShipmentService::class)->carrierOptions()), true)
                    ? $record->carrier_name
                    : ($record->carrier_name !== null ? ShipmentService::OTHER_CARRIER : null),
                'other_carrier' => $record->carrier_name,
                'tracking_number' => $record->tracking_number,
            ])
            ->form([
                Select::make('carrier')
                    ->label(__('ui.admin_shipment_carrier'))
                    ->options(static fn (): array => app(ShipmentService::class)->carrierOptions())
                    ->live()
                    ->required(),
                TextInput::make('other_carrier')
                    ->label(__('ui.admin_shipment_carrier_other_name'))
                    ->maxLength(80)
                    ->visible(static fn ($get): bool => $get('carrier') === ShipmentService::OTHER_CARRIER)
                    ->required(static fn ($get): bool => $get('carrier') === ShipmentService::OTHER_CARRIER),
                TextInput::make('tracking_number')
                    ->label(__('ui.admin_shipment_tracking_number'))
                    ->maxLength(80),
            ])
            ->action(static function (Order $record, array $data): void {
                abort_unless(auth()->user()?->can('update', $record) ?? false, 403);

                app(ShipmentService::class)->record(
                    $record,
                    (string) $data['carrier'],
                    isset($data['other_carrier']) ? (string) $data['other_carrier'] : null,
                    (string) ($data['tracking_number'] ?? ''),
                );

                Notification::make()
                    ->title(__('ui.admin_shipment_saved'))
                    ->success()
                    ->send();
            });
    }

    public static function printWaybill(): Action
    {
        return Action::make('printWaybill')
            ->label(__('ui.waybill_print_btn'))
            ->icon(Heroicon::OutlinedDocumentText)
            ->color('gray')
            ->visible(static fn (Order $record): bool => auth()->user()?->can('view', $record) ?? false)
            ->url(static fn (Order $record): string => route('admin.orders.waybill', ['order' => $record]), true);
    }
}
