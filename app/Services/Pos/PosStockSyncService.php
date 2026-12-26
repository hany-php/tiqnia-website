<?php

declare(strict_types=1);

namespace App\Services\Pos;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PosStockMovement;
use App\Models\PosSyncLog;
use App\Models\Product;
use App\Services\SiteShellData;
use App\Settings\PosSyncSettings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Quantity-only stock synchronization service for TechZone-POS.
 *
 * Strictly modifies ONLY `products.stock_quantity` matched by `products.barcode`.
 * Never touches `sale_price`, `cost_price`, `name`, `is_published`, or customer PII.
 */
final class PosStockSyncService
{
    private const UNMATCHED_SAMPLE_CAP = 25;

    public function __construct(
        private readonly PosSyncSettings $settings,
    ) {}

    /**
     * Generate and store fresh API credentials (hashed token + encrypted HMAC secret).
     * Returns plaintext credentials once for immediate one-time display in Filament.
     *
     * @return array{token: string, secret: string, prefix: string}
     */
    public function rotateCredentials(): array
    {
        $token = 'tqpos_'.Str::random(40);
        $secret = bin2hex(random_bytes(32));
        $prefix = substr($token, 0, 10).'...'.substr($token, -4);

        $this->settings->api_token_hash = hash('sha256', $token);
        $this->settings->api_token_prefix = $prefix;
        $this->settings->hmac_secret_encrypted = Crypt::encryptString($secret);
        $this->settings->save();

        return [
            'token' => $token,
            'secret' => $secret,
            'prefix' => $prefix,
        ];
    }

    public function revokeCredentials(): void
    {
        $this->settings->pos_sync_enabled = false;
        $this->settings->api_token_hash = '';
        $this->settings->api_token_prefix = '';
        $this->settings->hmac_secret_encrypted = '';
        $this->settings->save();
    }

    /**
     * Mode A: Idempotent delta movements (`[{movement_id, barcode, sync_uuid?, delta, occurred_at?}]`).
     *
     * @param  list<array{movement_id: string, barcode: string, sync_uuid?: ?string, delta: int, occurred_at?: ?string}>  $movements
     * @return array{
     *     ok: true,
     *     mode: 'deltas',
     *     total: int,
     *     applied: int,
     *     duplicate_ignored: int,
     *     unmatched_count: int,
     *     unmatched_barcodes: list<string>,
     *     results: list<array{movement_id: string, barcode: string, status: string, after_qty?: int}>
     * }
     */
    public function applyDeltas(array $movements, string $ipHash): array
    {
        $startedAt = hrtime(true);
        $applied = 0;
        $duplicates = 0;
        $unmatchedBarcodes = [];
        $results = [];
        $cacheDirty = false;

        DB::transaction(function () use ($movements, &$applied, &$duplicates, &$unmatchedBarcodes, &$results, &$cacheDirty): void {
            foreach ($movements as $item) {
                $movementId = trim($item['movement_id']);
                $barcode = trim($item['barcode']);
                $syncUuid = isset($item['sync_uuid']) ? trim($item['sync_uuid']) : '';
                $delta = $item['delta'];
                $occurredAt = isset($item['occurred_at']) && trim($item['occurred_at']) !== ''
                    ? Carbon::parse($item['occurred_at'])
                    : null;

                if (PosStockMovement::query()->where('external_movement_id', $movementId)->exists()) {
                    $duplicates++;
                    $results[] = [
                        'movement_id' => $movementId,
                        'barcode' => $barcode,
                        'status' => 'duplicate_ignored',
                    ];

                    continue;
                }

                $product = $syncUuid !== ''
                    ? Product::withTrashed()->where('sync_uuid', $syncUuid)->lockForUpdate()->first()
                    : null;

                if (! $product instanceof Product && $barcode !== '') {
                    $product = Product::withTrashed()
                        ->where('barcode', $barcode)
                        ->lockForUpdate()
                        ->first();
                }

                if (! $product instanceof Product) {
                    $unmatchedBarcodes[] = $barcode;
                    $results[] = [
                        'movement_id' => $movementId,
                        'barcode' => $barcode,
                        'status' => 'unmatched_barcode',
                    ];

                    continue;
                }

                $before = (int) $product->stock_quantity;
                $after = max(0, $before + $delta);

                if ($after !== $before) {
                    Product::withoutTimestamps(static function () use ($product, $after): void {
                        $product->forceFill(['stock_quantity' => $after])->save();
                    });
                    $cacheDirty = true;
                }

                PosStockMovement::query()->create([
                    'external_movement_id' => $movementId,
                    'product_id' => $product->id,
                    'barcode' => $barcode,
                    'delta' => $delta,
                    'before_qty' => $before,
                    'after_qty' => $after,
                    'occurred_at' => $occurredAt,
                    'created_at' => now(),
                ]);

                $applied++;
                $results[] = [
                    'movement_id' => $movementId,
                    'barcode' => $barcode,
                    'status' => 'applied',
                    'after_qty' => $after,
                ];
            }
        });

        if ($cacheDirty) {
            SiteShellData::flushCache();
        }

        $unmatchedBarcodes = array_values(array_unique($unmatchedBarcodes));
        $status = count($unmatchedBarcodes) > 0 && $applied === 0 ? 'partial' : (count($unmatchedBarcodes) > 0 ? 'partial' : 'success');
        $durationMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);

        $this->recordSyncLog(
            mode: 'deltas',
            ipHash: $ipHash,
            status: $status,
            totalItems: count($movements),
            updatedCount: $applied,
            unmatchedBarcodes: $unmatchedBarcodes,
            durationMs: $durationMs,
        );

        return [
            'ok' => true,
            'mode' => 'deltas',
            'total' => count($movements),
            'applied' => $applied,
            'duplicate_ignored' => $duplicates,
            'unmatched_count' => count($unmatchedBarcodes),
            'unmatched_barcodes' => array_slice($unmatchedBarcodes, 0, self::UNMATCHED_SAMPLE_CAP),
            'results' => $results,
        ];
    }

    /**
     * Mode B: Full stock snapshot (`[{barcode?, sync_uuid?, quantity}]`) with Reserved Web Order protection.
     * For every matched product, computes `effective_qty = max(0, shelf_qty - unacknowledged_web_reserved_qty)`.
     *
     * @param  list<array{barcode?: ?string, sync_uuid?: ?string, quantity: int}>  $items
     * @return array{
     *     ok: true,
     *     mode: 'snapshot',
     *     total: int,
     *     updated: int,
     *     unchanged: int,
     *     unmatched_count: int,
     *     unmatched_barcodes: list<string>
     * }
     */
    public function applySnapshot(array $items, string $ipHash): array
    {
        $startedAt = hrtime(true);
        $updated = 0;
        $unchanged = 0;
        $unmatchedBarcodes = [];
        $cacheDirty = false;

        DB::transaction(function () use ($items, &$updated, &$unchanged, &$unmatchedBarcodes, &$cacheDirty): void {
            $reservedByProduct = $this->reservedWebQuantitiesByProduct();

            foreach ($items as $item) {
                $barcode = isset($item['barcode']) ? trim($item['barcode']) : '';
                $syncUuid = isset($item['sync_uuid']) ? trim($item['sync_uuid']) : '';
                $shelfQty = max(0, $item['quantity']);

                $product = $syncUuid !== ''
                    ? Product::withTrashed()->where('sync_uuid', $syncUuid)->lockForUpdate()->first()
                    : null;

                if (! $product instanceof Product && $barcode !== '') {
                    $product = Product::withTrashed()
                        ->where('barcode', $barcode)
                        ->lockForUpdate()
                        ->first();
                }

                if (! $product instanceof Product) {
                    $unmatchedBarcodes[] = $barcode !== '' ? $barcode : $syncUuid;

                    continue;
                }

                $reservedQty = $reservedByProduct[$product->id] ?? 0;
                $effectiveQty = max(0, $shelfQty - $reservedQty);

                if ((int) $product->stock_quantity !== $effectiveQty) {
                    Product::withoutTimestamps(static function () use ($product, $effectiveQty): void {
                        $product->forceFill(['stock_quantity' => $effectiveQty])->save();
                    });
                    $cacheDirty = true;
                    $updated++;
                } else {
                    $unchanged++;
                }
            }
        });

        if ($cacheDirty) {
            SiteShellData::flushCache();
        }

        $unmatchedBarcodes = array_values(array_unique($unmatchedBarcodes));
        $status = count($unmatchedBarcodes) > 0 ? 'partial' : 'success';
        $durationMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);

        $this->recordSyncLog(
            mode: 'snapshot',
            ipHash: $ipHash,
            status: $status,
            totalItems: count($items),
            updatedCount: $updated,
            unmatchedBarcodes: $unmatchedBarcodes,
            durationMs: $durationMs,
        );

        return [
            'ok' => true,
            'mode' => 'snapshot',
            'total' => count($items),
            'updated' => $updated,
            'unchanged' => $unchanged,
            'unmatched_count' => count($unmatchedBarcodes),
            'unmatched_barcodes' => array_slice($unmatchedBarcodes, 0, self::UNMATCHED_SAMPLE_CAP),
        ];
    }

    /**
     * Returns web orders whose item quantities have not yet been deducted inside TechZone-POS.
     * Zero customer PII (no name, phone, email, or delivery address) is ever exposed here.
     *
     * @return list<array{
     *     order_reference: string,
     *     status: string,
     *     created_at: ?string,
     *     items: list<array{barcode: ?string, product_slug: string, quantity: int}>
     * }>
     */
    public function pendingWebDeductions(string $ipHash): array
    {
        $startedAt = hrtime(true);

        $orders = Order::query()
            ->whereNull('pos_deducted_at')
            ->whereNull('stock_restored_at')
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->with(['items.product:id,barcode,slug'])
            ->orderBy('created_at')
            ->limit(200)
            ->get();

        $payload = $orders->map(static function (Order $order): array {
            return [
                'order_reference' => $order->reference,
                'status' => $order->status->value,
                'created_at' => $order->created_at?->toIso8601String(),
                'items' => $order->items->map(static fn (OrderItem $item): array => [
                    'barcode' => $item->product?->barcode,
                    'product_slug' => $item->product_slug,
                    'quantity' => $item->quantity,
                ])->values()->all(),
            ];
        })->values()->all();

        $durationMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
        $this->recordSyncLog('pending_pull', $ipHash, 'success', count($payload), count($payload), [], $durationMs);

        return $payload;
    }

    /**
     * Marks matched web order references as deducted in TechZone-POS (`pos_deducted_at = now()`).
     *
     * @param  list<string>  $orderReferences
     * @return array{ok: true, mode: 'ack', acknowledged_count: int}
     */
    public function acknowledgeWebDeductions(array $orderReferences, string $ipHash): array
    {
        $startedAt = hrtime(true);
        $cleanRefs = array_values(array_unique(array_filter(array_map('trim', $orderReferences), static fn (string $r): bool => $r !== '')));

        $acknowledged = 0;
        if ($cleanRefs !== []) {
            $acknowledged = Order::query()
                ->whereIn('reference', $cleanRefs)
                ->whereNull('pos_deducted_at')
                ->update(['pos_deducted_at' => now()]);
        }

        $durationMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
        $this->recordSyncLog('ack', $ipHash, 'success', count($cleanRefs), $acknowledged, [], $durationMs);

        return [
            'ok' => true,
            'mode' => 'ack',
            'acknowledged_count' => $acknowledged,
        ];
    }

    /**
     * Reserved quantities per product ID across active unacknowledged web orders.
     *
     * @return array<int, int>
     */
    private function reservedWebQuantitiesByProduct(): array
    {
        $activeStatuses = [
            OrderStatus::New->value,
            OrderStatus::Confirmed->value,
            OrderStatus::Preparing->value,
            OrderStatus::OutForDelivery->value,
        ];

        $rows = OrderItem::query()
            ->selectRaw('order_items.product_id, SUM(order_items.quantity) as reserved_qty')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNull('orders.pos_deducted_at')
            ->whereNull('orders.stock_restored_at')
            ->whereIn('orders.status', $activeStatuses)
            ->whereNotNull('order_items.product_id')
            ->groupBy('order_items.product_id')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $productId = (int) $row->getAttribute('product_id');
            $qty = (int) $row->getAttribute('reserved_qty');
            if ($productId > 0 && $qty > 0) {
                $map[$productId] = $qty;
            }
        }

        return $map;
    }

    /**
     * @param  list<string>  $unmatchedBarcodes
     */
    private function recordSyncLog(
        string $mode,
        string $ipHash,
        string $status,
        int $totalItems,
        int $updatedCount,
        array $unmatchedBarcodes,
        int $durationMs,
    ): void {
        PosSyncLog::query()->create([
            'mode' => $mode,
            'source_ip_hash' => $ipHash,
            'status' => $status,
            'total_items' => $totalItems,
            'updated_count' => $updatedCount,
            'unmatched_count' => count($unmatchedBarcodes),
            'unmatched_barcodes_sample' => $unmatchedBarcodes !== []
                ? array_slice($unmatchedBarcodes, 0, self::UNMATCHED_SAMPLE_CAP)
                : null,
            'duration_ms' => max(0, $durationMs),
            'created_at' => now(),
        ]);

        $this->settings->last_sync_at = now()->toIso8601String();
        $this->settings->last_sync_status = $status;
        $this->settings->save();
    }
}
