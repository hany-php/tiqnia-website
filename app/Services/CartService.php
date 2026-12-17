<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;
use Illuminate\Contracts\Session\Session;

// Target path in repo: app/Services/CartService.php
//
// Guest cart, stored in the session only (no database cart table in 7a).
// The cart stores product IDs + quantities ONLY. Prices are NEVER stored
// in the cart: every read re-prices lines from the products table, so a
// tampered price in the browser cannot change an order total.

final class CartService
{
    private const SESSION_KEY = 'store.cart';

    private const COUPON_SESSION_KEY = 'store.coupon_code';

    public function __construct(
        private readonly Session $session,
    ) {}

    /**
     * @return array<int, int> product_id => quantity
     */
    public function lines(): array
    {
        $cart = $this->session->get(self::SESSION_KEY, []);

        if (! is_array($cart)) {
            return [];
        }

        $lines = [];

        foreach ($cart as $productId => $quantity) {
            $productId = (int) $productId;
            $quantity = (int) $quantity;

            if ($productId > 0 && $quantity > 0) {
                $lines[$productId] = $quantity;
            }
        }

        return $lines;
    }

    public function add(int $productId, int $quantity = 1): void
    {
        $lines = $this->lines();
        $lines[$productId] = min(99, ($lines[$productId] ?? 0) + max(1, $quantity));
        $this->session->put(self::SESSION_KEY, $lines);
    }

    public function update(int $productId, int $quantity): void
    {
        $lines = $this->lines();

        if ($quantity <= 0) {
            unset($lines[$productId]);
        } else {
            $lines[$productId] = min(99, $quantity);
        }

        $this->session->put(self::SESSION_KEY, $lines);
    }

    public function remove(int $productId): void
    {
        $lines = $this->lines();
        unset($lines[$productId]);
        $this->session->put(self::SESSION_KEY, $lines);
    }

    public function clear(): void
    {
        $this->session->forget(self::SESSION_KEY);
        $this->session->forget(self::COUPON_SESSION_KEY);
    }

    public function appliedCouponCode(): ?string
    {
        $code = $this->session->get(self::COUPON_SESSION_KEY);

        if (! is_string($code)) {
            return null;
        }

        $normalized = mb_strtoupper(trim($code));

        return $normalized !== '' ? $normalized : null;
    }

    public function applyCouponCode(string $code): void
    {
        $normalized = mb_strtoupper(trim($code));

        if ($normalized === '') {
            $this->clearCouponCode();

            return;
        }

        $this->session->put(self::COUPON_SESSION_KEY, $normalized);
    }

    public function clearCouponCode(): void
    {
        $this->session->forget(self::COUPON_SESSION_KEY);
    }

    public function count(): int
    {
        return array_sum($this->lines());
    }

    public function isEmpty(): bool
    {
        return $this->lines() === [];
    }

    /**
     * Priced lines, re-read from the database on every call.
     * Unpublished or deleted products are dropped from the result.
     *
     * @return list<array{product: Product, quantity: int, unitPrice: int, lineTotal: int}>
     */
    public function pricedLines(): array
    {
        $lines = $this->lines();

        if ($lines === []) {
            return [];
        }

        $products = Product::query()
            ->published()
            ->with('media', 'category.media')
            ->whereIn('id', array_keys($lines))
            ->get()
            ->keyBy('id');

        $priced = [];

        foreach ($lines as $productId => $quantity) {
            $product = $products->get($productId);

            if ($product === null) {
                continue;
            }

            $priced[] = [
                'product' => $product,
                'quantity' => $quantity,
                'unitPrice' => $product->sale_price,
                'lineTotal' => $product->sale_price * $quantity,
            ];
        }

        return $priced;
    }

    /** Subtotal in piasters, always recomputed from the database. */
    public function subtotal(): int
    {
        $total = 0;

        foreach ($this->pricedLines() as $line) {
            $total += $line['lineTotal'];
        }

        return $total;
    }

    /**
     * @return list<array{product_id: int, line_total: int}>
     */
    public function lineAmounts(): array
    {
        return array_map(
            static fn (array $line): array => [
                'product_id' => $line['product']->id,
                'line_total' => $line['lineTotal'],
            ],
            $this->pricedLines(),
        );
    }
}
