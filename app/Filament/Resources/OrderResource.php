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
use App\Filament\Support\OrderShipmentActions;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemSerial;
use App\Services\OrderPlacementService;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use LogicException;
use UnitEnum;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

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

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('ui.admin_order_details'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('reference')
                            ->label(__('ui.admin_order_reference')),
                        TextEntry::make('status')
                            ->label(__('ui.admin_order_status'))
                            ->badge(),
                        TextEntry::make('customer_name')
                            ->label(__('ui.admin_order_customer')),
                        TextEntry::make('customer_phone')
                            ->label(__('ui.admin_order_phone')),
                        TextEntry::make('customer_email')
                            ->label(__('ui.admin_order_email'))
                            ->placeholder('—'),
                        TextEntry::make('created_at')
                            ->label(__('ui.admin_order_created_at'))
                            ->dateTime('Y-m-d H:i'),
                        TextEntry::make('payment_method')
                            ->label(__('ui.admin_order_payment_method'))
                            ->state(static fn (): string => __('ui.store_payment_cod')),
                        TextEntry::make('fulfilment')
                            ->label(__('ui.admin_order_fulfilment'))
                            ->badge(),
                        TextEntry::make('shipping_zone_name')
                            ->label(__('ui.admin_shipping_zone_singular'))
                            ->placeholder('—'),
                        TextEntry::make('carrier_name')
                            ->label(__('ui.admin_shipment_carrier'))
                            ->placeholder('—'),
                        TextEntry::make('tracking_number')
                            ->label(__('ui.admin_shipment_tracking_number'))
                            ->placeholder('—')
                            ->copyable(),
                        TextEntry::make('delivery_address')
                            ->label(__('ui.store_checkout_address'))
                            ->placeholder('—'),
                        TextEntry::make('subtotal')
                            ->label(__('ui.store_subtotal'))
                            ->formatStateUsing(static fn ($state): string => Money::format((int) $state, app()->getLocale())),
                        TextEntry::make('coupon_code')
                            ->label(__('ui.admin_coupon_code'))
                            ->placeholder('—'),
                        TextEntry::make('discount_amount')
                            ->label(__('ui.store_coupon_discount'))
                            ->formatStateUsing(static fn ($state): string => (int) $state > 0 ? '−'.Money::format((int) $state, app()->getLocale()) : '—'),
                        TextEntry::make('delivery_fee')
                            ->label(__('ui.store_delivery_fee'))
                            ->formatStateUsing(static fn ($state): string => Money::format((int) $state, app()->getLocale())),
                        TextEntry::make('total')
                            ->label(__('ui.admin_order_total'))
                            ->weight('bold')
                            ->formatStateUsing(static fn ($state): string => Money::format((int) $state, app()->getLocale())),
                        TextEntry::make('admin_notes')
                            ->label(__('ui.admin_order_notes'))
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),
                Section::make(__('ui.admin_order_items'))
                    ->schema([
                        RepeatableEntry::make('items')
                            ->label(__('ui.admin_order_items'))
                            ->columns(4)
                            ->schema([
                                TextEntry::make('product_name')
                                    ->label(__('ui.admin_order_item_product')),
                                TextEntry::make('bundle_name')
                                    ->label(__('ui.bundle_badge'))
                                    ->placeholder('—'),
                                TextEntry::make('quantity')
                                    ->label(__('ui.admin_order_item_quantity')),
                                TextEntry::make('unit_price')
                                    ->label(__('ui.admin_order_item_unit_price'))
                                    ->formatStateUsing(static fn ($state): string => Money::format((int) $state, app()->getLocale())),
                                TextEntry::make('line_total')
                                    ->label(__('ui.admin_order_item_line_total'))
                                    ->formatStateUsing(static fn ($state): string => Money::format((int) $state, app()->getLocale())),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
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
                            ->options(collect(OrderStatus::options())->except(OrderStatus::Cancelled->value)->all())
                            ->helperText(__('ui.admin_order_status_helper'))
                            ->required()
                            ->disabled(static fn (?Order $record): bool => $record === null || $record->status->isTerminal()),
                        TextInput::make('customer_name')
                            ->label(__('ui.admin_order_customer'))
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('customer_phone')
                            ->label(__('ui.admin_order_phone'))
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('fulfilment')
                            ->label(__('ui.admin_order_fulfilment'))
                            ->disabled()
                            ->dehydrated(false)
                            ->formatStateUsing(static fn ($state): string => $state instanceof FulfilmentMethod ? $state->getLabel() : (string) $state),
                        TextInput::make('shipping_zone_name')
                            ->label(__('ui.admin_shipping_zone_singular'))
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder('—'),
                        TextInput::make('delivery_address')
                            ->label(__('ui.store_checkout_address'))
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('subtotal')
                            ->label(__('ui.store_subtotal'))
                            ->disabled()
                            ->dehydrated(false)
                            ->formatStateUsing(static fn ($state): string => Money::format((int) $state, app()->getLocale())),
                        TextInput::make('coupon_code')
                            ->label(__('ui.admin_coupon_code'))
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder('—'),
                        TextInput::make('discount_amount')
                            ->label(__('ui.store_coupon_discount'))
                            ->disabled()
                            ->dehydrated(false)
                            ->formatStateUsing(static fn ($state): string => Money::format((int) $state, app()->getLocale())),
                        TextInput::make('delivery_fee')
                            ->label(__('ui.store_delivery_fee'))
                            ->disabled()
                            ->dehydrated(false)
                            ->formatStateUsing(static fn ($state): string => Money::format((int) $state, app()->getLocale())),
                        TextInput::make('total')
                            ->label(__('ui.admin_order_total'))
                            ->disabled()
                            ->dehydrated(false)
                            ->formatStateUsing(static fn ($state): string => Money::format((int) $state, app()->getLocale())),
                        Textarea::make('admin_notes')
                            ->label(__('ui.admin_order_notes'))
                            ->rows(3)
                            ->maxLength(1000)
                            ->columnSpanFull(),
                    ]),
                Section::make(__('ui.admin_order_items'))
                    ->schema([
                        Repeater::make('items')
                            ->label(__('ui.admin_order_items'))
                            ->relationship('items')
                            ->disabled()
                            ->dehydrated(false)
                            ->addable(false)
                            ->deletable(false)
                            ->reorderable(false)
                            ->columns(4)
                            ->schema([
                                TextInput::make('product_name')
                                    ->label(__('ui.admin_order_item_product'))
                                    ->disabled()
                                    ->dehydrated(false),
                                TextInput::make('quantity')
                                    ->label(__('ui.admin_order_item_quantity'))
                                    ->disabled()
                                    ->dehydrated(false),
                                TextInput::make('unit_price')
                                    ->label(__('ui.admin_order_item_unit_price'))
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->formatStateUsing(static fn ($state): string => Money::format((int) $state, app()->getLocale())),
                                TextInput::make('line_total')
                                    ->label(__('ui.admin_order_item_line_total'))
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->formatStateUsing(static fn ($state): string => Money::format((int) $state, app()->getLocale())),
                            ]),
                    ])
                    ->columnSpanFull(),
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
                    ->formatStateUsing(static fn ($state): string => Money::format((int) $state, app()->getLocale()))
                    ->sortable(),
                IconColumn::make('pos_deducted_at')
                    ->label(__('ui.admin_order_pos_deducted'))
                    ->boolean()
                    ->getStateUsing(static fn (Order $record): bool => $record->pos_deducted_at !== null)
                    ->toggleable(),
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
                Action::make('printInvoice')
                    ->label(__('ui.invoice_print_btn'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('gray')
                    ->visible(static fn (Order $record): bool => auth()->user()?->can('view', $record) ?? false)
                    ->url(static fn (Order $record): string => route('admin.orders.invoice', ['order' => $record]), true),
                OrderShipmentActions::recordShipment(),
                OrderShipmentActions::printWaybill(),
                EditAction::make(),
                Action::make('confirmOrder')
                    ->label(__('ui.admin_order_confirm'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(static fn (Order $record): bool => $record->status === OrderStatus::New && (auth()->user()?->can('confirm', $record) ?? false))
                    ->requiresConfirmation()
                    ->action(function (Order $record, OrderPlacementService $placementService): void {
                        abort_unless(auth()->user()?->can('confirm', $record) ?? false, 403);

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
                    ->visible(static fn (Order $record): bool => ! $record->status->isTerminal() && (auth()->user()?->can('cancel', $record) ?? false))
                    ->requiresConfirmation()
                    ->action(function (Order $record, OrderPlacementService $placementService): void {
                        abort_unless(auth()->user()?->can('cancel', $record) ?? false, 403);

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
                Action::make('manageSerials')
                    ->label(__('ui.admin_order_manage_serials'))
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->color('primary')
                    ->visible(static fn (Order $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->fillForm(static function (Order $record): array {
                        $itemIds = $record->items()->pluck('id')->all();
                        $serials = OrderItemSerial::query()
                            ->whereIn('order_item_id', $itemIds)
                            ->orderBy('id')
                            ->get()
                            ->map(static fn (OrderItemSerial $s): array => [
                                'order_item_id' => $s->order_item_id,
                                'serial_number' => $s->serial_number,
                                'warranty_months' => $s->warranty_months,
                                'warranty_starts_at' => $s->warranty_starts_at?->toDateString() ?? now()->toDateString(),
                                'notes' => $s->notes,
                            ])
                            ->values()
                            ->all();

                        return ['serials' => $serials];
                    })
                    ->form(static fn (Order $record): array => [
                        Repeater::make('serials')
                            ->label(__('ui.admin_order_serials_label'))
                            ->schema([
                                Select::make('order_item_id')
                                    ->label(__('ui.admin_order_item_product'))
                                    ->options(static fn (): array => $record->items()
                                        ->get()
                                        ->mapWithKeys(static fn (OrderItem $item): array => [
                                            $item->id => $item->product_name.' (×'.$item->quantity.')',
                                        ])
                                        ->all())
                                    ->required(),
                                TextInput::make('serial_number')
                                    ->label(__('ui.warranty_field_serial'))
                                    ->required()
                                    ->maxLength(100),
                                TextInput::make('warranty_months')
                                    ->label(__('ui.admin_product_warranty_months'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->maxValue(120)
                                    ->default(12)
                                    ->required(),
                                DatePicker::make('warranty_starts_at')
                                    ->label(__('ui.warranty_result_start'))
                                    ->default($record->created_at?->toDateString() ?? now()->toDateString())
                                    ->required(),
                                TextInput::make('notes')
                                    ->label(__('ui.admin_order_notes'))
                                    ->maxLength(500)
                                    ->columnSpanFull(),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->addActionLabel(__('ui.admin_order_add_serial')),
                    ])
                    ->action(static function (Order $record, array $data): void {
                        abort_unless(auth()->user()?->can('update', $record) ?? false, 403);

                        $items = $record->items()->with('product')->get()->keyBy('id');
                        $itemIds = $items->keys()->map(static fn ($id): int => (int) $id)->all();
                        $rows = is_array($data['serials'] ?? null) ? $data['serials'] : [];

                        $seenSerials = [];
                        $cleanRows = [];
                        foreach ($rows as $row) {
                            if (! is_array($row)) {
                                continue;
                            }
                            $orderItemId = (int) ($row['order_item_id'] ?? 0);
                            $serialNumber = strtoupper(trim((string) ($row['serial_number'] ?? '')));

                            if (! in_array($orderItemId, $itemIds, true) || $serialNumber === '') {
                                continue;
                            }

                            if (isset($seenSerials[$serialNumber])) {
                                Notification::make()
                                    ->title(__('ui.admin_order_serial_duplicate'))
                                    ->danger()
                                    ->send();

                                return;
                            }
                            $seenSerials[$serialNumber] = true;

                            $item = $items->get($orderItemId);
                            $defaultMonths = (int) ($item?->product->warranty_months ?? 12);
                            $warrantyMonths = isset($row['warranty_months']) && is_numeric($row['warranty_months'])
                                ? max(0, min(120, (int) $row['warranty_months']))
                                : $defaultMonths;

                            $cleanRows[] = [
                                'order_item_id' => $orderItemId,
                                'product_id' => $item?->product_id,
                                'serial_number' => $serialNumber,
                                'warranty_months' => $warrantyMonths,
                                'warranty_starts_at' => (string) ($row['warranty_starts_at'] ?? ($record->created_at?->toDateString() ?? now()->toDateString())),
                                'notes' => isset($row['notes']) && trim((string) $row['notes']) !== '' ? trim((string) $row['notes']) : null,
                            ];
                        }

                        if ($seenSerials !== []) {
                            $conflict = OrderItemSerial::query()
                                ->whereIn('serial_number', array_keys($seenSerials))
                                ->whereNotIn('order_item_id', $itemIds)
                                ->exists();

                            if ($conflict) {
                                Notification::make()
                                    ->title(__('ui.admin_order_serial_duplicate'))
                                    ->danger()
                                    ->send();

                                return;
                            }
                        }

                        DB::transaction(static function () use ($itemIds, $cleanRows): void {
                            OrderItemSerial::query()->whereIn('order_item_id', $itemIds)->delete();

                            foreach ($cleanRows as $cleanRow) {
                                OrderItemSerial::query()->create($cleanRow);
                            }
                        });

                        Notification::make()
                            ->title(__('ui.admin_order_serials_saved'))
                            ->success()
                            ->send();
                    }),
                Action::make('markPosDeducted')
                    ->label(__('ui.admin_order_mark_pos_deducted'))
                    ->icon(Heroicon::OutlinedComputerDesktop)
                    ->color('info')
                    ->visible(static fn (Order $record): bool => $record->pos_deducted_at === null && $record->status !== OrderStatus::Cancelled && (auth()->user()?->can('update', $record) ?? false))
                    ->requiresConfirmation()
                    ->action(function (Order $record): void {
                        abort_unless(auth()->user()?->can('update', $record) ?? false, 403);
                        $record->forceFill(['pos_deducted_at' => now()])->save();

                        Notification::make()
                            ->title(__('ui.admin_order_pos_deducted_done'))
                            ->success()
                            ->send();
                    }),
                DeleteAction::make()
                    ->before(static function (Order $record, OrderPlacementService $placementService): void {
                        if (! $record->status->isTerminal() && ! $record->stockWasRestored()) {
                            $placementService->cancel($record);
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->before(static function (Collection $records, OrderPlacementService $placementService): void {
                            foreach ($records as $record) {
                                if ($record instanceof Order && ! $record->status->isTerminal() && ! $record->stockWasRestored()) {
                                    $placementService->cancel($record);
                                }
                            }
                        }),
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
