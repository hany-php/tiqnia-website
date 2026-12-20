<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItemSerial;
use Illuminate\Support\Carbon;

/**
 * Privacy-safe warranty lookup service.
 *
 * SECURITY: Never returns customer name, phone, email, address, or internal notes.
 * Serial lookups mask the order reference (e.g., TQ-***2CD).
 */
final class WarrantyLookupService
{
    /**
     * @return list<array{
     *     serialNumber: string,
     *     productName: string,
     *     maskedReference: string,
     *     warrantyMonths: int,
     *     startsAt: string,
     *     endsAt: string,
     *     isActive: bool,
     *     daysRemaining: int
     * }>
     */
    public function lookupBySerial(string $rawSerial, string $locale = 'ar'): array
    {
        $normalized = strtoupper(trim($rawSerial));
        if ($normalized === '' || mb_strlen($normalized) > 100) {
            return [];
        }

        $serial = OrderItemSerial::query()
            ->with(['orderItem.order', 'orderItem.product', 'product'])
            ->where('serial_number', $normalized)
            ->first();

        if ($serial === null) {
            return [];
        }

        $orderRef = (string) ($serial->orderItem?->order->reference ?? '');
        $product = $serial->product ?? $serial->orderItem?->product;
        $productName = $product !== null
            ? (string) $product->getTranslation('name', $locale, true)
            : (string) ($serial->orderItem->product_name ?? '');

        return [[
            'serialNumber' => $serial->serial_number,
            'productName' => $productName,
            'maskedReference' => $this->maskReference($orderRef),
            'warrantyMonths' => $serial->warranty_months,
            'startsAt' => $serial->warranty_starts_at?->toDateString() ?? '',
            'endsAt' => $serial->warranty_ends_at?->toDateString() ?? '',
            'isActive' => $serial->isActive(),
            'daysRemaining' => $serial->daysRemaining(),
        ]];
    }

    /**
     * @return list<array{
     *     serialNumber: string,
     *     productName: string,
     *     maskedReference: string,
     *     warrantyMonths: int,
     *     startsAt: string,
     *     endsAt: string,
     *     isActive: bool,
     *     daysRemaining: int
     * }>
     */
    public function lookupByOrderAndPhone(string $rawReference, string $rawPhone, string $locale = 'ar'): array
    {
        $reference = strtoupper(trim($rawReference));
        $normalizedPhone = $this->normalizePhone($rawPhone);

        if (preg_match('/^TQ-[A-Z0-9]{6}$/', $reference) !== 1 || $normalizedPhone === '') {
            return [];
        }

        $order = Order::query()
            ->with(['items.serials', 'items.product'])
            ->where('reference', $reference)
            ->first();

        if ($order === null) {
            return [];
        }

        $orderPhone = $this->normalizePhone((string) $order->customer_phone);
        if ($orderPhone === '' || ! hash_equals($orderPhone, $normalizedPhone)) {
            return [];
        }

        $maskedRef = $this->maskReference($order->reference);
        $results = [];

        foreach ($order->items as $item) {
            $productName = $item->product !== null
                ? (string) $item->product->getTranslation('name', $locale, true)
                : $item->product_name;

            if ($item->serials->isNotEmpty()) {
                foreach ($item->serials as $serial) {
                    $results[] = [
                        'serialNumber' => $serial->serial_number,
                        'productName' => $productName,
                        'maskedReference' => $maskedRef,
                        'warrantyMonths' => $serial->warranty_months,
                        'startsAt' => $serial->warranty_starts_at?->toDateString() ?? '',
                        'endsAt' => $serial->warranty_ends_at?->toDateString() ?? '',
                        'isActive' => $serial->isActive(),
                        'daysRemaining' => $serial->daysRemaining(),
                    ];
                }

                continue;
            }

            $defaultMonths = (int) ($item->product->warranty_months ?? 0);
            if ($defaultMonths > 0) {
                $startsAt = ($order->created_at ?? now())->copy()->startOfDay();
                $endsAt = $startsAt->copy()->addMonths($defaultMonths);
                $isActive = $endsAt->isToday() || $endsAt->isFuture();

                $results[] = [
                    'serialNumber' => '—',
                    'productName' => $productName,
                    'maskedReference' => $maskedRef,
                    'warrantyMonths' => $defaultMonths,
                    'startsAt' => $startsAt->toDateString(),
                    'endsAt' => $endsAt->toDateString(),
                    'isActive' => $isActive,
                    'daysRemaining' => $isActive ? max(0, (int) Carbon::today()->diffInDays($endsAt, false)) : 0,
                ];
            }
        }

        return $results;
    }

    public function maskReference(string $reference): string
    {
        $clean = strtoupper(trim($reference));
        if (strlen($clean) <= 6) {
            return $clean !== '' ? '***' : '';
        }

        return substr($clean, 0, 3).'***'.substr($clean, -3);
    }

    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '0020') && strlen($digits) === 14) {
            return '0'.substr($digits, 4);
        }

        if (str_starts_with($digits, '20') && strlen($digits) === 12) {
            return '0'.substr($digits, 2);
        }

        return $digits;
    }
}
