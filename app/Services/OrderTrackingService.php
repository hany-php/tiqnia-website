<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Collection;

/**
 * Privacy-safe public order tracking lookup (PDPL Law 151/2020).
 *
 * Accepts an order reference (TQ-XXXXXX), carrier tracking number, or mobile phone.
 * NEVER returns customer name, email, phone, address, notes, items, or prices —
 * only masked order references, fulfilment status, carrier metadata, and dates.
 */
final class OrderTrackingService
{
    /**
     * @return array{mode: string, results: list<array<string, mixed>>}
     */
    public function lookup(string $rawQuery, string $locale = 'ar'): array
    {
        $query = trim($rawQuery);
        if ($query === '') {
            return ['mode' => 'unknown', 'results' => []];
        }

        $upper = strtoupper($query);

        // 1. Exact order reference (TQ-XXXXXX)
        if (preg_match('/^TQ-[A-Z0-9]{6}$/', $upper) === 1) {
            $order = Order::query()
                ->where('reference', $upper)
                ->first();

            return [
                'mode' => 'reference',
                'results' => $order !== null ? [$this->presentPublic($order, $locale, includeTracking: true, includeReferenceLink: true)] : [],
            ];
        }

        // 2. Mobile phone lookup (digits only, >= 8 digits)
        $digits = preg_replace('/\D+/', '', $query) ?? '';
        if ($digits !== '' && preg_match('/^[\d+\-\s\(\)]+$/', $query) === 1 && strlen($digits) >= 8 && strlen($digits) <= 15) {
            $variants = array_values(array_unique(array_filter([
                $query,
                $digits,
                str_starts_with($digits, '20') && strlen($digits) === 12 ? '0'.substr($digits, 2) : null,
                str_starts_with($digits, '0') && strlen($digits) === 11 ? '2'.$digits : null,
                str_starts_with($digits, '0') && strlen($digits) === 11 ? '+2'.$digits : null,
            ], static fn (?string $v): bool => $v !== null)));

            /** @var Collection<int, Order> $orders */
            $orders = Order::query()
                ->whereIn('customer_phone', $variants)
                ->orderByDesc('id')
                ->limit(5)
                ->get();

            return [
                'mode' => 'phone',
                'results' => $orders
                    ->map(fn (Order $order): array => $this->presentPublic($order, $locale, includeTracking: false, includeReferenceLink: false))
                    ->values()
                    ->all(),
            ];
        }

        // 3. Shipping / postal tracking number (min 4 chars)
        if (mb_strlen($upper) >= 4 && mb_strlen($upper) <= 100) {
            $order = Order::query()
                ->whereRaw('UPPER(tracking_number) = ?', [$upper])
                ->orderByDesc('id')
                ->first();

            return [
                'mode' => 'tracking',
                'results' => $order !== null ? [$this->presentPublic($order, $locale, includeTracking: true, includeReferenceLink: false)] : [],
            ];
        }

        return ['mode' => 'unknown', 'results' => []];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentPublic(Order $order, string $locale, bool $includeTracking, bool $includeReferenceLink): array
    {
        $status = $order->status;
        $ref = (string) $order->reference;
        $maskedRef = strlen($ref) >= 6 ? 'TQ-***'.substr($ref, -3) : 'TQ-***';

        return [
            'maskedReference' => $maskedRef,
            'verifyUrl' => $includeReferenceLink
                ? url(($locale === 'en' ? '/en/order/' : '/order/').$ref)
                : null,
            'status' => $status->value,
            'statusLabel' => $status->getLabel(),
            'statusColor' => $status->getColor(),
            'createdAt' => $order->created_at?->format('Y-m-d') ?? '—',
            'carrierName' => is_string($order->carrier_name) && trim($order->carrier_name) !== ''
                ? trim($order->carrier_name)
                : null,
            'trackingNumber' => $includeTracking && is_string($order->tracking_number) && trim($order->tracking_number) !== ''
                ? trim($order->tracking_number)
                : null,
            'shippedAt' => $order->shipped_at?->format('Y-m-d'),
        ];
    }
}
