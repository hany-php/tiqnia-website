<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OrderReturnStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\OrderReturnItem;
use App\Models\Product;
use App\Settings\StoreSettings;
use Illuminate\Support\Facades\DB;
use LogicException;

final class OrderReturnService
{
    public function __construct(
        private readonly StoreSettings $storeSettings,
    ) {}

    public function windowDays(): int
    {
        return max(1, min(90, (int) $this->storeSettings->return_window_days));
    }

    public function isWithinReturnWindow(Order $order): bool
    {
        if ($order->status !== OrderStatus::Delivered) {
            return false;
        }

        $deliveredAt = $order->delivered_at ?? $order->updated_at ?? $order->created_at;
        if ($deliveredAt === null) {
            return false;
        }

        return $deliveredAt->copy()->addDays($this->windowDays())->isFuture()
            || $deliveredAt->copy()->addDays($this->windowDays())->isToday();
    }

    /**
     * Remaining returnable quantity keyed by order_item_id.
     * Excludes rejected return requests so rejected requests free the quantity back up.
     *
     * @return array<int, int>
     */
    public function returnableQuantities(Order $order): array
    {
        $order->loadMissing('items');

        $alreadyReturned = OrderReturnItem::query()
            ->join('order_returns', 'order_returns.id', '=', 'order_return_items.order_return_id')
            ->where('order_returns.order_id', $order->id)
            ->where('order_returns.status', '!=', OrderReturnStatus::Rejected->value)
            ->groupBy('order_return_items.order_item_id')
            ->selectRaw('order_return_items.order_item_id, COALESCE(SUM(order_return_items.quantity), 0) as qty')
            ->pluck('qty', 'order_item_id')
            ->all();

        $remaining = [];
        foreach ($order->items as $item) {
            $used = (int) ($alreadyReturned[$item->id] ?? 0);
            $remaining[$item->id] = max(0, $item->quantity - $used);
        }

        return $remaining;
    }

    /**
     * Creates a return request for one or more delivered order items.
     *
     * @param  array<int, int>  $quantitiesByOrderItemId  order_item_id => quantity
     *
     * @throws LogicException
     */
    public function createReturn(
        Order $order,
        array $quantitiesByOrderItemId,
        string $reason,
        ?string $notes = null,
        ?int $customerId = null,
        bool $enforceWindow = true,
    ): OrderReturn {
        return DB::transaction(function () use ($order, $quantitiesByOrderItemId, $reason, $notes, $customerId, $enforceWindow): OrderReturn {
            $lockedOrder = Order::query()
                ->with('items')
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status !== OrderStatus::Delivered) {
                throw new LogicException('Only delivered orders can be returned.');
            }

            if ($enforceWindow && ! $this->isWithinReturnWindow($lockedOrder)) {
                throw new LogicException('The return window for this order has expired.');
            }

            $returnable = $this->returnableQuantities($lockedOrder);
            $itemsById = $lockedOrder->items->keyBy('id');

            $rows = [];
            $totalRefund = 0;

            foreach ($quantitiesByOrderItemId as $orderItemId => $rawQty) {
                $itemId = (int) $orderItemId;
                $qty = (int) $rawQty;

                if ($qty <= 0) {
                    continue;
                }

                $orderItem = $itemsById->get($itemId);
                if ($orderItem === null) {
                    throw new LogicException('Selected item does not belong to this order.');
                }

                $maxQty = $returnable[$itemId] ?? 0;
                if ($qty > $maxQty) {
                    throw new LogicException('Requested return quantity exceeds remaining returnable units.');
                }

                // Exact piaster refund allocation (handles odd bundle allocations cleanly).
                $lineRefund = $qty === $orderItem->quantity
                    ? $orderItem->line_total
                    : (int) round(($orderItem->line_total * $qty) / max(1, $orderItem->quantity));
                $unitSnapshot = (int) intdiv($lineRefund, max(1, $qty));

                $totalRefund += $lineRefund;
                $rows[] = [
                    'order_item_id' => $orderItem->id,
                    'product_id' => $orderItem->product_id,
                    'product_name' => $orderItem->product_name,
                    'quantity' => $qty,
                    'unit_price_snapshot' => $unitSnapshot,
                    'unit_cost_snapshot' => $orderItem->unit_cost_snapshot,
                    'line_refund' => $lineRefund,
                ];
            }

            if ($rows === []) {
                throw new LogicException('Select at least one item and quantity to return.');
            }

            $return = OrderReturn::query()->create([
                'reference' => $this->newReference(),
                'order_id' => $lockedOrder->id,
                'customer_id' => $customerId ?? $lockedOrder->customer_id,
                'status' => OrderReturnStatus::Requested,
                'reason' => mb_substr(trim($reason), 0, 120),
                'notes' => $notes !== null && trim($notes) !== '' ? mb_substr(trim($notes), 0, 1000) : null,
                'refund_amount' => $totalRefund,
            ]);

            $return->items()->createMany($rows);

            return $return->fresh('items') ?? $return;
        });
    }

    /**
     * Transitions a return request and restores real component product stock EXACTLY ONCE
     * when the returned goods are marked received (or refunded if not yet restored).
     *
     * @throws LogicException
     */
    public function transition(OrderReturn $return, OrderReturnStatus $target, ?string $adminNotes = null): OrderReturn
    {
        $allowed = [
            OrderReturnStatus::Requested->value => [OrderReturnStatus::Approved->value, OrderReturnStatus::Rejected->value],
            OrderReturnStatus::Approved->value => [OrderReturnStatus::Received->value, OrderReturnStatus::Rejected->value],
            OrderReturnStatus::Received->value => [OrderReturnStatus::Refunded->value],
            OrderReturnStatus::Refunded->value => [],
            OrderReturnStatus::Rejected->value => [],
        ];

        return DB::transaction(function () use ($return, $target, $adminNotes, $allowed): OrderReturn {
            $locked = OrderReturn::query()
                ->with('items')
                ->whereKey($return->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === $target) {
                return $locked;
            }

            $validNext = $allowed[$locked->status->value];
            if (! in_array($target->value, $validNext, true)) {
                throw new LogicException('Invalid return status transition.');
            }

            if (in_array($target, [OrderReturnStatus::Received, OrderReturnStatus::Refunded], true) && ! $locked->stockWasRestored()) {
                $this->restoreReturnedStock($locked);
                $locked->forceFill(['stock_restored_at' => now()]);
            }

            $updates = ['status' => $target];
            if ($adminNotes !== null && trim($adminNotes) !== '') {
                $updates['admin_notes'] = mb_substr(trim($adminNotes), 0, 1000);
            }
            if ($target->isTerminal()) {
                $updates['resolved_at'] = now();
            }

            $locked->forceFill($updates)->save();

            return $locked->fresh('items') ?? $locked;
        });
    }

    private function restoreReturnedStock(OrderReturn $return): void
    {
        $quantitiesByProduct = [];
        foreach ($return->items as $item) {
            if ($item->product_id === null || $item->quantity <= 0) {
                continue;
            }
            $quantitiesByProduct[$item->product_id] = ($quantitiesByProduct[$item->product_id] ?? 0) + $item->quantity;
        }

        ksort($quantitiesByProduct);

        foreach ($quantitiesByProduct as $productId => $qty) {
            $product = Product::query()
                ->whereKey($productId)
                ->lockForUpdate()
                ->first();

            if ($product !== null) {
                $product->forceFill([
                    'stock_quantity' => $product->stock_quantity + $qty,
                ])->save();
            }
        }
    }

    private function newReference(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $suffix = '';
            for ($i = 0; $i < 6; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $reference = 'RT-'.$suffix;
        } while (OrderReturn::query()->where('reference', $reference)->exists());

        return $reference;
    }
}
