<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Mail\OrderNotificationMail;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductBundle;
use App\Models\ShippingZone;
use App\Settings\NotificationSettings;
use App\Settings\StoreSettings;
use App\Support\SafeLogContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

// Target path in repo: app/Services/OrderPlacementService.php
// Pattern copied from App\Services\InquirySubmissionService (constructor
// settings injection, create-then-notify, mail failure never loses the
// record, no PII in logs).
//
// Stock lifecycle — the whole rule in one place (decided with Hany,
// 22 Nov 2026 18:29):
// - Stock is deducted ONCE, at order placement: place() decrements it
//   inside the same DB::transaction that creates the order, under
//   lockForUpdate, so two customers cannot both buy the last item.
//   "Confirmation" here means the customer confirming the order at
//   checkout — NOT adding to the cart.
// - Admin confirm (new -> confirmed) only changes the status and NEVER
//   deducts again: see confirm() below.
// - Manual orders created from the Filament panel (phone / walk-in)
//   reuse place(), so they get the same validation and the same
//   single transactional deduction — there is no second code path.
// - Cancelling an order RESTORES its stock, once only: see cancel().
//   The guard is orders.stock_restored_at — set the first time stock
//   is restored, so a double-cancel can never restore twice.
// - The total is computed HERE from the products table. The browser
//   sends no price at all; a forged total is ignored by design.

final class OrderPlacementService
{
    public function __construct(
        private readonly NotificationSettings $notificationSettings,
        private readonly StoreSettings $storeSettings,
        private readonly MailConfigManager $mailConfigManager,
        private readonly CouponService $couponService,
    ) {}

    /**
     * @param  array{name: string, phone: string, email?: ?string, customer_id?: ?int, fulfilment: FulfilmentMethod, shipping_zone_id?: ?int, coupon_code?: ?string, delivery_address?: ?string, notes?: ?string, locale: string}  $payload
     * @param  array<int, int>  $cartLines  product_id => quantity
     * @param  array<int, int>  $bundleLines  bundle_id => quantity
     */
    public function place(array $payload, array $cartLines, array $bundleLines = []): Order
    {
        return DB::transaction(function () use ($payload, $cartLines, $bundleLines): Order {
            $bundleIds = array_values(array_filter(
                array_map('intval', array_keys($bundleLines)),
                static fn (int $id): bool => $id > 0,
            ));

            $bundles = $bundleIds === []
                ? collect()
                : ProductBundle::query()
                    ->published()
                    ->with('items')
                    ->whereIn('id', $bundleIds)
                    ->get()
                    ->keyBy('id');

            // Compute combined component quantities across single items AND bundles
            // so all involved product rows are locked once in deterministic ID order.
            $requiredByProduct = [];

            foreach ($cartLines as $productId => $quantity) {
                $pid = (int) $productId;
                $qty = (int) $quantity;
                if ($pid > 0 && $qty > 0) {
                    $requiredByProduct[$pid] = ($requiredByProduct[$pid] ?? 0) + $qty;
                }
            }

            foreach ($bundleLines as $bundleId => $bundleQty) {
                $bundle = $bundles->get((int) $bundleId);
                $qty = (int) $bundleQty;

                if ($bundle === null || $qty <= 0 || $bundle->items->isEmpty()) {
                    throw new StoreOutOfStockException('bundle-'.$bundleId, max(1, $qty), 0);
                }

                foreach ($bundle->items as $bundleItem) {
                    $pid = (int) $bundleItem->product_id;
                    $componentNeed = max(1, (int) $bundleItem->quantity) * $qty;
                    $requiredByProduct[$pid] = ($requiredByProduct[$pid] ?? 0) + $componentNeed;
                }
            }

            $allProductIds = array_keys($requiredByProduct);
            sort($allProductIds);

            $products = Product::query()
                ->published()
                ->whereIn('id', $allProductIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($requiredByProduct as $productId => $neededQty) {
                $product = $products->get($productId);

                if ($product === null) {
                    throw new StoreOutOfStockException((string) $productId, $neededQty, 0);
                }

                if ($product->stock_quantity < $neededQty) {
                    throw new StoreOutOfStockException(
                        $product->slug,
                        $neededQty,
                        max(0, $product->stock_quantity),
                    );
                }
            }

            $subtotal = 0;
            $items = [];

            foreach ($cartLines as $productId => $quantity) {
                $product = $products->get((int) $productId);
                if ($product === null || $quantity <= 0) {
                    continue;
                }

                $lineTotal = $product->sale_price * $quantity;
                $subtotal += $lineTotal;

                $items[] = [
                    'product_id' => $product->id,
                    'product_bundle_id' => null,
                    'bundle_name' => null,
                    'product_name' => (string) $product->getTranslation('name', 'ar', true),
                    'product_slug' => $product->slug,
                    'quantity' => (int) $quantity,
                    'unit_price' => $product->sale_price,
                    'unit_cost_snapshot' => $product->cost_price,
                    'line_total' => $lineTotal,
                ];
            }

            foreach ($bundleLines as $bundleId => $bundleQty) {
                /** @var ProductBundle $bundle */
                $bundle = $bundles->get((int) $bundleId);
                $bundleTargetTotal = $bundle->bundle_price * (int) $bundleQty;
                $bundleNameAr = (string) $bundle->getTranslation('name', 'ar', true);
                $subtotal += $bundleTargetTotal;

                // Ensure relations point at the locked product instances before allocation.
                foreach ($bundle->items as $bundleItem) {
                    $bundleItem->setRelation('product', $products->get((int) $bundleItem->product_id));
                }

                $allocated = CartService::allocateBundleTotal($bundle, (int) $bundleQty, $bundleTargetTotal);

                foreach ($allocated as $row) {
                    $product = $products->get($row['product_id']);
                    if ($product === null) {
                        continue;
                    }

                    $items[] = [
                        'product_id' => $product->id,
                        'product_bundle_id' => $bundle->id,
                        'bundle_name' => $bundleNameAr,
                        'product_name' => (string) $product->getTranslation('name', 'ar', true),
                        'product_slug' => $product->slug,
                        'quantity' => $row['quantity'],
                        'unit_price' => (int) intdiv($row['line_total'], max(1, $row['quantity'])),
                        'unit_cost_snapshot' => $product->cost_price,
                        'line_total' => $row['line_total'],
                    ];
                }
            }

            [$shippingZoneId, $shippingZoneName, $deliveryFee] = $this->resolveShipping(
                $payload['fulfilment'],
                $payload['shipping_zone_id'] ?? null,
                $subtotal,
                $payload['locale'],
            );

            $couponId = null;
            $couponCode = null;
            $discountAmount = 0;

            $requestedCoupon = trim((string) ($payload['coupon_code'] ?? ''));

            if ($requestedCoupon !== '') {
                $evaluation = $this->couponService->evaluate(
                    rawCode: $requestedCoupon,
                    subtotalPiasters: $subtotal,
                    customerId: $payload['customer_id'] ?? null,
                    phone: $payload['phone'],
                    locale: $payload['locale'],
                    lockForUpdate: true,
                    lineAmounts: array_map(
                        static fn (array $item): array => [
                            'product_id' => $item['product_id'],
                            'line_total' => $item['line_total'],
                        ],
                        $items,
                    ),
                );

                if (! $evaluation['valid'] || ! $evaluation['coupon'] instanceof Coupon) {
                    throw new StoreCouponInvalidException(
                        $evaluation['errorKey'] ?? 'ui.store_coupon_invalid',
                        $evaluation['errorReplace'],
                    );
                }

                $coupon = $evaluation['coupon'];
                $coupon->increment('used_count');
                $couponId = $coupon->id;
                $couponCode = $coupon->code;
                $discountAmount = $evaluation['discount'];
            }

            // Decrement stock once per distinct product ID, inside the same transaction,
            // while the rows are still locked. A later failure rolls everything back.
            foreach ($requiredByProduct as $productId => $neededQty) {
                Product::query()
                    ->whereKey($productId)
                    ->decrement('stock_quantity', $neededQty);
            }

            $order = Order::query()->create([
                'reference' => $this->newReference(),
                'customer_id' => $payload['customer_id'] ?? null,
                'customer_name' => $payload['name'],
                'customer_phone' => $payload['phone'],
                'customer_email' => $payload['email'] ?? null,
                'delivery_address' => $payload['delivery_address'] ?? null,
                'fulfilment' => $payload['fulfilment'],
                'shipping_zone_id' => $shippingZoneId,
                'shipping_zone_name' => $shippingZoneName,
                'coupon_id' => $couponId,
                'coupon_code' => $couponCode,
                'status' => OrderStatus::New,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'delivery_fee' => $deliveryFee,
                'total' => max(0, $subtotal - $discountAmount) + $deliveryFee,
                'admin_notes' => $payload['notes'] ?? null,
                'locale' => $payload['locale'],
                'consent_accepted_at' => now(),
            ]);

            $order->items()->createMany($items);

            $this->dispatchNotification($order);

            return $order;
        });
    }

    /**
     * Admin confirm (new -> confirmed). Status change ONLY — stock was
     * already deducted once at placement and is never touched here.
     *
     * @throws \LogicException when the order is cancelled or delivered.
     */
    public function confirm(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === OrderStatus::Cancelled || $locked->status === OrderStatus::Delivered) {
                throw new \LogicException('A cancelled or delivered order cannot be confirmed.');
            }

            if ($locked->status !== OrderStatus::New) {
                return $locked; // Already confirmed or further along.
            }

            $locked->forceFill(['status' => OrderStatus::Confirmed])->save();

            return $locked->fresh();
        });
    }

    /**
     * Cancel an order and restore its stock — exactly once.
     *
     * The guard is orders.stock_restored_at: it is set the first time
     * stock is restored, so calling cancel() twice (double-click, retry,
     * or a status already set to cancelled) can never restore twice.
     * If the order is already cancelled but stock was never restored
     * (e.g. the status was set before this guard existed), the stock
     * is restored now.
     *
     * @throws \LogicException when the order is already delivered.
     */
    public function cancel(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === OrderStatus::Delivered) {
                throw new \LogicException('A delivered order cannot be cancelled.');
            }

            if ($locked->stock_restored_at === null) {
                $this->restoreStock($locked);
                $this->restoreCouponUsage($locked);
                $locked->forceFill(['stock_restored_at' => now()]);
            }

            if ($locked->status !== OrderStatus::Cancelled) {
                $locked->forceFill(['status' => OrderStatus::Cancelled]);
            }

            $locked->save();

            return $locked->fresh();
        });
    }

    /**
     * Return every item's quantity to the products table. Must only be
     * called inside cancel(), once per order, guarded by
     * stock_restored_at.
     */
    private function restoreStock(Order $order): void
    {
        foreach ($order->items as $item) {
            $product = Product::query()
                ->whereKey($item->product_id)
                ->lockForUpdate()
                ->first();

            if ($product === null) {
                continue; // Product deleted since the order — nothing to restore.
            }

            $product->forceFill([
                'stock_quantity' => $product->stock_quantity + $item->quantity,
            ])->save();
        }
    }

    private function restoreCouponUsage(Order $order): void
    {
        if ($order->coupon_id === null) {
            return;
        }

        $coupon = Coupon::query()
            ->whereKey($order->coupon_id)
            ->lockForUpdate()
            ->first();

        if ($coupon !== null && $coupon->used_count > 0) {
            $coupon->decrement('used_count');
        }
    }

    /**
     * @return array{0: ?int, 1: ?string, 2: int}
     */
    private function resolveShipping(
        FulfilmentMethod $fulfilment,
        ?int $requestedZoneId,
        int $subtotal,
        string $locale,
    ): array {
        if ($fulfilment !== FulfilmentMethod::TahtaDelivery) {
            return [null, null, 0];
        }

        if ($requestedZoneId !== null && $requestedZoneId > 0) {
            $zone = ShippingZone::query()->active()->find($requestedZoneId);

            if ($zone === null) {
                throw new \InvalidArgumentException('Selected shipping zone is unavailable.');
            }

            return [
                $zone->id,
                (string) $zone->getTranslation('name', $locale, true),
                $zone->calculateFee($subtotal),
            ];
        }

        if ($this->storeSettings->tahta_delivery_fee > 0) {
            return [null, null, max(0, $this->storeSettings->tahta_delivery_fee)];
        }

        $defaultZone = ShippingZone::query()->active()->ordered()->first();
        if ($defaultZone !== null) {
            return [
                $defaultZone->id,
                (string) $defaultZone->getTranslation('name', $locale, true),
                $defaultZone->calculateFee($subtotal),
            ];
        }

        return [null, null, 0];
    }

    private function newReference(): string
    {
        // 6 chars from an unambiguous alphabet (no 0/O/1/I).
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $suffix = '';

            for ($i = 0; $i < 6; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }

            $reference = 'TQ-'.$suffix;
        } while (Order::query()->where('reference', $reference)->exists());

        return $reference;
    }

    private function dispatchNotification(Order $order): void
    {
        $recipient = trim($this->notificationSettings->recipient_email);

        if ($recipient === '') {
            return;
        }

        try {
            $this->mailConfigManager->apply($this->notificationSettings);
            Mail::to($recipient)->send(new OrderNotificationMail($order, $this->notificationSettings));
        } catch (Throwable $exception) {
            // Keep the order persisted and avoid leaking PII or SMTP details in logs.
            Log::warning(
                'Failed to dispatch order notification email.',
                SafeLogContext::exception($exception, ['order_id' => $order->id]),
            );
        }
    }
}
