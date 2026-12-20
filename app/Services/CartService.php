<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;
use App\Models\ProductBundle;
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

    private const BUNDLE_SESSION_KEY = 'store.bundle_cart';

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
        $this->session->forget(self::BUNDLE_SESSION_KEY);
        $this->session->forget(self::COUPON_SESSION_KEY);
    }

    /**
     * @return array<int, int> bundle_id => quantity
     */
    public function bundleLines(): array
    {
        $raw = $this->session->get(self::BUNDLE_SESSION_KEY, []);

        if (! is_array($raw)) {
            return [];
        }

        $lines = [];
        foreach ($raw as $bundleId => $quantity) {
            $bundleId = (int) $bundleId;
            $quantity = (int) $quantity;

            if ($bundleId > 0 && $quantity > 0) {
                $lines[$bundleId] = $quantity;
            }
        }

        return $lines;
    }

    public function addBundle(int $bundleId, int $quantity = 1): void
    {
        $lines = $this->bundleLines();
        $lines[$bundleId] = min(20, ($lines[$bundleId] ?? 0) + max(1, $quantity));
        $this->session->put(self::BUNDLE_SESSION_KEY, $lines);
    }

    public function updateBundle(int $bundleId, int $quantity): void
    {
        $lines = $this->bundleLines();

        if ($quantity <= 0) {
            unset($lines[$bundleId]);
        } else {
            $lines[$bundleId] = min(20, $quantity);
        }

        $this->session->put(self::BUNDLE_SESSION_KEY, $lines);
    }

    public function removeBundle(int $bundleId): void
    {
        $lines = $this->bundleLines();
        unset($lines[$bundleId]);
        $this->session->put(self::BUNDLE_SESSION_KEY, $lines);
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
        $total = array_sum($this->lines());

        $bundleLines = $this->bundleLines();
        if ($bundleLines === []) {
            return $total;
        }

        $bundles = ProductBundle::query()
            ->published()
            ->with('items')
            ->whereIn('id', array_keys($bundleLines))
            ->get();

        foreach ($bundles as $bundle) {
            $qty = $bundleLines[$bundle->id] ?? 0;
            $piecesPerBundle = (int) $bundle->items->sum(static fn ($item): int => max(1, (int) $item->quantity));
            $total += $qty * $piecesPerBundle;
        }

        return $total;
    }

    public function isEmpty(): bool
    {
        return $this->lines() === [] && $this->bundleLines() === [];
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

    /**
     * Priced bundle lines, re-read from the database on every call.
     *
     * @return list<array{bundle: ProductBundle, quantity: int, unitPrice: int, lineTotal: int, effectiveStock: int}>
     */
    public function pricedBundleLines(): array
    {
        $lines = $this->bundleLines();

        if ($lines === []) {
            return [];
        }

        $bundles = ProductBundle::query()
            ->published()
            ->with(['media', 'items.product.media'])
            ->whereIn('id', array_keys($lines))
            ->get()
            ->keyBy('id');

        $priced = [];

        foreach ($lines as $bundleId => $quantity) {
            $bundle = $bundles->get($bundleId);

            if ($bundle === null || $bundle->items->isEmpty()) {
                continue;
            }

            $priced[] = [
                'bundle' => $bundle,
                'quantity' => $quantity,
                'unitPrice' => $bundle->bundle_price,
                'lineTotal' => $bundle->bundle_price * $quantity,
                'effectiveStock' => $bundle->effectiveStock(),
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

        foreach ($this->pricedBundleLines() as $bundleLine) {
            $total += $bundleLine['lineTotal'];
        }

        return $total;
    }

    /**
     * @return list<array{product_id: int, line_total: int}>
     */
    public function lineAmounts(): array
    {
        $amounts = array_map(
            static fn (array $line): array => [
                'product_id' => $line['product']->id,
                'line_total' => $line['lineTotal'],
            ],
            $this->pricedLines(),
        );

        foreach ($this->pricedBundleLines() as $bundleLine) {
            $allocated = self::allocateBundleTotal(
                $bundleLine['bundle'],
                $bundleLine['quantity'],
                $bundleLine['lineTotal'],
            );

            foreach ($allocated as $row) {
                $amounts[] = [
                    'product_id' => $row['product_id'],
                    'line_total' => $row['line_total'],
                ];
            }
        }

        return $amounts;
    }

    /**
     * Allocates a bundle total across its real component products in integer piasters,
     * putting any rounding remainder on the last component so SUM(line_total) === targetTotal.
     *
     * @return list<array{product_id: int, quantity: int, line_total: int}>
     */
    public static function allocateBundleTotal(ProductBundle $bundle, int $bundleQty, int $targetTotal): array
    {
        $items = $bundle->items->filter(static fn ($item): bool => $item->product !== null)->values();

        if ($items->isEmpty()) {
            return [];
        }

        $weights = [];
        $totalWeight = 0;

        foreach ($items as $item) {
            $componentQty = max(1, (int) $item->quantity) * max(1, $bundleQty);
            $weight = max(0, (int) $item->product->sale_price) * $componentQty;
            $weights[] = ['item' => $item, 'qty' => $componentQty, 'weight' => $weight];
            $totalWeight += $weight;
        }

        if ($totalWeight <= 0) {
            $totalWeight = 0;
            foreach ($weights as &$entry) {
                $entry['weight'] = $entry['qty'];
                $totalWeight += $entry['qty'];
            }
            unset($entry);
        }

        $allocated = [];
        $runningTotal = 0;
        $lastIndex = count($weights) - 1;

        foreach ($weights as $index => $entry) {
            if ($index === $lastIndex) {
                $lineTotal = max(0, $targetTotal - $runningTotal);
            } else {
                $lineTotal = (int) floor(($targetTotal * $entry['weight']) / $totalWeight);
                $runningTotal += $lineTotal;
            }

            $allocated[] = [
                'product_id' => (int) $entry['item']->product_id,
                'quantity' => $entry['qty'],
                'line_total' => $lineTotal,
            ];
        }

        return $allocated;
    }
}
