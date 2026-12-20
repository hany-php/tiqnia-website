<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Enums\OrderReturnStatus;
use App\Enums\OrderStatus;
use App\Filament\Resources\OrderReturnResource\Pages\CreateOrderReturn;
use App\Filament\Resources\OrderReturnResource\Pages\ListOrderReturns;
use App\Filament\Resources\OrderReturnResource\Pages\ViewOrderReturn;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Services\OrderReturnService;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use LogicException;
use UnitEnum;

class OrderReturnResource extends Resource
{
    protected static ?string $model = OrderReturn::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnLeft;

    protected static ?int $navigationSort = 23;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Catalog;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_returns_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_return_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_returns_label');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['order', 'items']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('ui.admin_return_details_section'))
                    ->columns(2)
                    ->schema([
                        Select::make('order_id')
                            ->label(__('ui.admin_order_reference'))
                            ->options(static fn (): array => Order::query()
                                ->where('status', OrderStatus::Delivered->value)
                                ->orderByDesc('id')
                                ->limit(100)
                                ->get()
                                ->mapWithKeys(static fn (Order $order): array => [
                                    $order->id => $order->reference.' — '.$order->customer_name,
                                ])
                                ->all())
                            ->searchable()
                            ->live()
                            ->required(),
                        TextInput::make('reason')
                            ->label(__('ui.return_field_reason'))
                            ->required()
                            ->maxLength(120),
                        Textarea::make('notes')
                            ->label(__('ui.return_field_notes'))
                            ->rows(2)
                            ->maxLength(1000)
                            ->columnSpanFull(),
                        Repeater::make('requested_items')
                            ->label(__('ui.return_items_heading'))
                            ->schema([
                                Select::make('order_item_id')
                                    ->label(__('ui.admin_order_item_product'))
                                    ->options(static function (Get $get): array {
                                        $orderId = (int) $get('../../order_id');
                                        if ($orderId <= 0) {
                                            return [];
                                        }

                                        $order = Order::query()->with('items')->find($orderId);
                                        if ($order === null) {
                                            return [];
                                        }

                                        $returnable = app(OrderReturnService::class)->returnableQuantities($order);
                                        $options = [];
                                        foreach ($order->items as $item) {
                                            $rem = $returnable[$item->id] ?? 0;
                                            if ($rem > 0) {
                                                $options[$item->id] = $item->product_name.' ('.$rem.')';
                                            }
                                        }

                                        return $options;
                                    })
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                    ->required(),
                                TextInput::make('quantity')
                                    ->label(__('ui.store_quantity'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->default(1)
                                    ->required(),
                            ])
                            ->columns(2)
                            ->minItems(1)
                            ->defaultItems(1)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('ui.admin_return_details_section'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('reference')->label(__('ui.admin_order_reference')),
                        TextEntry::make('order.reference')->label(__('ui.admin_order_singular')),
                        TextEntry::make('status')->label(__('ui.admin_order_status'))->badge(),
                        TextEntry::make('refund_amount')
                            ->label(__('ui.return_refund_amount'))
                            ->formatStateUsing(static fn ($state): string => Money::format((int) $state, app()->getLocale())),
                        TextEntry::make('reason')->label(__('ui.return_field_reason')),
                        TextEntry::make('stock_restored_at')
                            ->label(__('ui.admin_return_stock_restored'))
                            ->dateTime('Y-m-d H:i')
                            ->placeholder('—'),
                        TextEntry::make('notes')->label(__('ui.return_field_notes'))->placeholder('—')->columnSpanFull(),
                        TextEntry::make('admin_notes')->label(__('ui.admin_order_notes'))->placeholder('—')->columnSpanFull(),
                    ]),
                Section::make(__('ui.return_items_heading'))
                    ->schema([
                        RepeatableEntry::make('items')
                            ->columns(3)
                            ->schema([
                                TextEntry::make('product_name')->label(__('ui.admin_order_item_product')),
                                TextEntry::make('quantity')->label(__('ui.store_quantity')),
                                TextEntry::make('line_refund')
                                    ->label(__('ui.return_refund_amount'))
                                    ->formatStateUsing(static fn ($state): string => Money::format((int) $state, app()->getLocale())),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('reference')->label(__('ui.admin_order_reference'))->searchable(),
                TextColumn::make('order.reference')->label(__('ui.admin_order_singular'))->searchable(),
                TextColumn::make('status')->label(__('ui.admin_order_status'))->badge(),
                TextColumn::make('refund_amount')
                    ->label(__('ui.return_refund_amount'))
                    ->formatStateUsing(static fn (int $state): string => Money::format($state, app()->getLocale()))
                    ->sortable(),
                IconColumn::make('stock_restored_at')
                    ->label(__('ui.admin_return_stock_restored'))
                    ->boolean()
                    ->getStateUsing(static fn (OrderReturn $record): bool => $record->stockWasRestored()),
                TextColumn::make('created_at')->label(__('ui.admin_created_at'))->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('ui.admin_order_status'))
                    ->options(OrderReturnStatus::options()),
            ])
            ->recordActions([
                ViewAction::make(),
                self::transitionAction('approveReturn', OrderReturnStatus::Approved, 'ui.admin_return_approve_btn', Heroicon::OutlinedCheck, 'info', [OrderReturnStatus::Requested]),
                self::transitionAction('markReceived', OrderReturnStatus::Received, 'ui.admin_return_receive_btn', Heroicon::OutlinedArchiveBoxArrowDown, 'primary', [OrderReturnStatus::Approved]),
                self::transitionAction('markRefunded', OrderReturnStatus::Refunded, 'ui.admin_return_refund_btn', Heroicon::OutlinedBanknotes, 'success', [OrderReturnStatus::Received]),
                self::transitionAction('rejectReturn', OrderReturnStatus::Rejected, 'ui.admin_return_reject_btn', Heroicon::OutlinedXMark, 'danger', [OrderReturnStatus::Requested, OrderReturnStatus::Approved]),
                DeleteAction::make(),
            ]);
    }

    /**
     * @param  list<OrderReturnStatus>  $allowedFrom
     */
    private static function transitionAction(
        string $name,
        OrderReturnStatus $target,
        string $labelKey,
        BackedEnum $icon,
        string $color,
        array $allowedFrom,
    ): Action {
        return Action::make($name)
            ->label(__($labelKey))
            ->icon($icon)
            ->color($color)
            ->requiresConfirmation()
            ->visible(static fn (OrderReturn $record): bool => in_array($record->status, $allowedFrom, true) && (auth()->user()?->can('update', $record) ?? false))
            ->action(static function (OrderReturn $record, OrderReturnService $service) use ($target): void {
                abort_unless(auth()->user()?->can('update', $record) ?? false, 403);

                try {
                    $service->transition($record, $target);
                } catch (LogicException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();

                    return;
                }

                Notification::make()->title(__('ui.admin_return_status_updated'))->success()->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrderReturns::route('/'),
            'create' => CreateOrderReturn::route('/create'),
            'view' => ViewOrderReturn::route('/{record}'),
        ];
    }
}
