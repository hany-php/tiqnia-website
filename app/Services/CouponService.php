<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Settings\StoreSettings;
use App\Support\Money;

final class CouponService
{
    public function normalizeCode(string $rawCode): string
    {
        return mb_strtoupper(trim($rawCode));
    }

    public function generateUniqueCode(?string $overridePrefix = null): string
    {
        $rawPrefix = $overridePrefix !== null
            ? $overridePrefix
            : app(StoreSettings::class)->resolvedCouponPrefix();

        $prefix = preg_replace('/[^A-Z0-9_-]/', '', mb_strtoupper(trim($rawPrefix))) ?? '';
        $prefix = mb_substr($prefix, 0, 12);

        // Unambiguous uppercase alphabet (omits 0/O/1/I).
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $alphabetLen = strlen($alphabet);

        do {
            $suffix = '';
            for ($i = 0; $i < 6; $i++) {
                $suffix .= $alphabet[random_int(0, $alphabetLen - 1)];
            }

            $code = $prefix.$suffix;
        } while (Coupon::query()->where('code', $code)->exists());

        return $code;
    }

    /**
     * Evaluates a coupon against a merchandise subtotal, optional line items (for product-scoped coupons),
     * and optional customer/phone.
     *
     * @param  list<array{product_id: int, line_total: int}>  $lineAmounts
     * @return array{
     *     valid: bool,
     *     coupon: ?Coupon,
     *     discount: int,
     *     eligibleSubtotal: int,
     *     errorKey: ?string,
     *     errorReplace: array<string, string|int>
     * }
     */
    public function evaluate(
        string $rawCode,
        int $subtotalPiasters,
        ?int $customerId = null,
        ?string $phone = null,
        string $locale = 'ar',
        bool $lockForUpdate = false,
        array $lineAmounts = [],
    ): array {
        $code = $this->normalizeCode($rawCode);

        if ($code === '' || preg_match('/^[A-Z0-9_-]{3,40}$/', $code) !== 1) {
            return $this->invalid();
        }

        $query = Coupon::query()->where('code', $code);
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        $coupon = $query->first();

        if (! $coupon instanceof Coupon || ! $coupon->is_active) {
            return $this->invalid();
        }

        $now = now();

        if ($coupon->starts_at !== null && $coupon->starts_at->isAfter($now)) {
            return $this->invalid();
        }

        if ($coupon->expires_at !== null && $coupon->expires_at->isBefore($now)) {
            return $this->invalid();
        }

        if ($coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses) {
            return $this->invalid();
        }

        $eligibleSubtotal = $this->resolveEligibleSubtotal($coupon, $subtotalPiasters, $lineAmounts);

        if ($eligibleSubtotal <= 0) {
            return [
                'valid' => false,
                'coupon' => null,
                'discount' => 0,
                'eligibleSubtotal' => 0,
                'errorKey' => 'ui.store_coupon_not_applicable_products',
                'errorReplace' => [],
            ];
        }

        if ($coupon->min_order_subtotal > 0 && $eligibleSubtotal < $coupon->min_order_subtotal) {
            return [
                'valid' => false,
                'coupon' => null,
                'discount' => 0,
                'eligibleSubtotal' => $eligibleSubtotal,
                'errorKey' => 'ui.store_coupon_min_subtotal',
                'errorReplace' => ['amount' => Money::format($coupon->min_order_subtotal, $locale)],
            ];
        }

        if ($coupon->max_uses_per_customer !== null && $coupon->max_uses_per_customer > 0) {
            $customerUses = $this->countCustomerUses($coupon->id, $customerId, $phone);

            if ($customerUses >= $coupon->max_uses_per_customer) {
                return $this->invalid();
            }
        }

        $discount = $coupon->calculateDiscount($eligibleSubtotal);

        return [
            'valid' => true,
            'coupon' => $coupon,
            'discount' => $discount,
            'eligibleSubtotal' => $eligibleSubtotal,
            'errorKey' => null,
            'errorReplace' => [],
        ];
    }

    /**
     * @param  list<array{product_id: int, line_total: int}>  $lineAmounts
     */
    private function resolveEligibleSubtotal(Coupon $coupon, int $subtotalPiasters, array $lineAmounts): int
    {
        if ($coupon->applies_to_all_products) {
            return max(0, $subtotalPiasters);
        }

        if ($lineAmounts === []) {
            return 0;
        }

        $allowedProductIds = $coupon->products()
            ->pluck('products.id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        if ($allowedProductIds === []) {
            return 0;
        }

        $eligible = 0;

        foreach ($lineAmounts as $line) {
            if (in_array((int) $line['product_id'], $allowedProductIds, true)) {
                $eligible += max(0, (int) $line['line_total']);
            }
        }

        return $eligible;
    }

    private function countCustomerUses(int $couponId, ?int $customerId, ?string $phone): int
    {
        $digits = $phone !== null ? (preg_replace('/[^0-9]/', '', $phone) ?? '') : '';

        if (($customerId === null || $customerId <= 0) && $digits === '') {
            return 0;
        }

        $orders = Order::query()
            ->where('coupon_id', $couponId)
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->get(['customer_id', 'customer_phone']);

        $count = 0;

        foreach ($orders as $order) {
            if ($customerId !== null && $customerId > 0 && $order->customer_id === $customerId) {
                $count++;

                continue;
            }

            if ($digits !== '') {
                $orderDigits = preg_replace('/[^0-9]/', '', $order->customer_phone) ?? '';
                if ($orderDigits !== '' && $orderDigits === $digits) {
                    $count++;
                }
            }
        }

        return $count;
    }

    /**
     * @return array{valid: false, coupon: null, discount: int, eligibleSubtotal: int, errorKey: string, errorReplace: array<string, string|int>}
     */
    private function invalid(): array
    {
        return [
            'valid' => false,
            'coupon' => null,
            'discount' => 0,
            'eligibleSubtotal' => 0,
            'errorKey' => 'ui.store_coupon_invalid',
            'errorReplace' => [],
        ];
    }
}
