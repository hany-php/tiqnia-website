<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Pos\PosStockSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PosSyncController extends Controller
{
    public function stockDeltas(Request $request, PosStockSyncService $syncService): JsonResponse
    {
        $validated = $request->validate([
            'movements' => ['required', 'array', 'min:1', 'max:500'],
            'movements.*.movement_id' => ['required', 'string', 'max:100'],
            'movements.*.barcode' => ['required', 'string', 'max:100'],
            'movements.*.sync_uuid' => ['nullable', 'uuid'],
            'movements.*.delta' => ['required', 'integer', 'between:-100000,100000'],
            'movements.*.occurred_at' => ['nullable', 'date'],
        ]);

        /** @var list<array{movement_id: string, barcode: string, sync_uuid?: ?string, delta: int, occurred_at?: ?string}> $movements */
        $movements = $validated['movements'];
        $ipHash = $this->resolveIpHash($request);

        return response()->json($syncService->applyDeltas($movements, $ipHash));
    }

    public function stockSnapshot(Request $request, PosStockSyncService $syncService): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:500'],
            'items.*.barcode' => ['nullable', 'required_without:items.*.sync_uuid', 'string', 'max:100'],
            'items.*.sync_uuid' => ['nullable', 'uuid'],
            'items.*.quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);

        /** @var list<array{barcode?: ?string, sync_uuid?: ?string, quantity: int}> $items */
        $items = $validated['items'];
        $ipHash = $this->resolveIpHash($request);

        return response()->json($syncService->applySnapshot($items, $ipHash));
    }

    public function pendingWebDeductions(Request $request, PosStockSyncService $syncService): JsonResponse
    {
        $ipHash = $this->resolveIpHash($request);

        return response()->json([
            'ok' => true,
            'orders' => $syncService->pendingWebDeductions($ipHash),
        ]);
    }

    public function ackWebDeductions(Request $request, PosStockSyncService $syncService): JsonResponse
    {
        $validated = $request->validate([
            'order_references' => ['required', 'array', 'min:1', 'max:200'],
            'order_references.*' => ['required', 'string', 'regex:/^TQ-[A-Z0-9]{6}$/'],
        ]);

        /** @var list<string> $refs */
        $refs = $validated['order_references'];
        $ipHash = $this->resolveIpHash($request);

        return response()->json($syncService->acknowledgeWebDeductions($refs, $ipHash));
    }

    private function resolveIpHash(Request $request): string
    {
        $attr = $request->attributes->get('pos_ip_hash');

        if (is_string($attr) && $attr !== '') {
            return $attr;
        }

        return hash('sha256', ((string) $request->ip()).'|'.((string) config('app.key')));
    }
}
