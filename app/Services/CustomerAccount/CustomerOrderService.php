<?php

declare(strict_types=1);

namespace App\Services\CustomerAccount;

use App\Models\Order;
use App\Models\Product;
use App\Services\CartService;

final class CustomerOrderService
{
    /**
     * @return array{addedCount: int, skippedNames: list<string>}
     */
    public function reorder(Order $order, CartService $cart): array
    {
        $productIds = $order->items
            ->pluck('product_id')
            ->filter(static fn (mixed $id): bool => is_int($id) || is_numeric($id))
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $products = Product::query()
            ->published()
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $addedCount = 0;
        $skippedNames = [];

        foreach ($order->items as $item) {
            $product = $products->get($item->product_id);

            if (! $product instanceof Product || $product->stock_quantity <= 0) {
                $skippedNames[] = $item->product_name;

                continue;
            }

            $qty = min($item->quantity, $product->stock_quantity);
            if ($qty > 0) {
                $cart->add($product->id, $qty);
                $addedCount++;
            }
        }

        return [
            'addedCount' => $addedCount,
            'skippedNames' => $skippedNames,
        ];
    }
}
