<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Pos\PosCatalogSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PosCatalogSyncController extends Controller
{
    public function health(PosCatalogSyncService $catalogSync): JsonResponse
    {
        return response()->json($catalogSync->health());
    }

    public function categoriesUpsert(Request $request, PosCatalogSyncService $catalogSync): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => ['nullable', 'string', 'max:64'],
            'categories' => ['required', 'array', 'min:1', 'max:100'],
            'categories.*.sync_uuid' => ['required', 'uuid'],
            'categories.*.slug' => ['nullable', 'string', 'max:100'],
            'categories.*.name_ar' => ['nullable', 'string', 'max:160'],
            'categories.*.name_en' => ['nullable', 'string', 'max:160'],
            'categories.*.placeholder_icon' => ['nullable', 'string', 'max:60'],
            'categories.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'categories.*.is_active' => ['nullable', 'boolean'],
            'categories.*.cover_media' => ['nullable', 'array'],
            'categories.*.cover_media.media_uuid' => ['nullable', 'string', 'max:64'],
            'categories.*.cover_media.sha256' => ['nullable', 'string', 'regex:/^[a-fA-F0-9]{64}$/'],
            'categories.*.base_version' => ['nullable', 'integer', 'min:0'],
            'categories.*.version' => ['nullable', 'integer', 'min:1'],
            'categories.*.updated_at' => ['nullable', 'date'],
            'categories.*.deleted_at' => ['nullable', 'date'],
        ]);

        /** @var list<array<string, mixed>> $categories */
        $categories = $validated['categories'];
        $clientId = $this->resolveClientId($request, $validated['client_id'] ?? null);

        return response()->json($catalogSync->upsertCategories($categories, $clientId, $this->resolveIpHash($request)));
    }

    public function categoriesChanges(Request $request, PosCatalogSyncService $catalogSync): JsonResponse
    {
        $validated = $request->validate([
            'since' => ['nullable', 'date'],
            'cursor' => ['nullable', 'string', 'max:255'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'include_pos_origin' => ['nullable', 'in:0,1,true,false'],
        ]);

        $includePos = in_array((string) ($validated['include_pos_origin'] ?? '0'), ['1', 'true'], true);

        return response()->json($catalogSync->categoryChanges(
            since: isset($validated['since']) ? (string) $validated['since'] : null,
            cursor: isset($validated['cursor']) ? (string) $validated['cursor'] : null,
            limit: (int) ($validated['limit'] ?? 100),
            includePosOrigin: $includePos,
            ipHash: $this->resolveIpHash($request),
        ));
    }

    public function productsUpsert(Request $request, PosCatalogSyncService $catalogSync): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => ['nullable', 'string', 'max:64'],
            'products' => ['required', 'array', 'min:1', 'max:50'],
            'products.*.sync_uuid' => ['required', 'uuid'],
            'products.*.barcode' => ['nullable', 'string', 'max:100'],
            'products.*.sku' => ['nullable', 'string', 'max:100'],
            'products.*.category_sync_uuid' => ['nullable', 'uuid'],
            'products.*.category_slug' => ['nullable', 'string', 'max:100'],
            'products.*.brand' => ['nullable', 'string', 'max:120'],
            'products.*.model' => ['nullable', 'string', 'max:160'],
            'products.*.name_ar' => ['nullable', 'string', 'max:200'],
            'products.*.name_en' => ['nullable', 'string', 'max:200'],
            'products.*.short_description_ar' => ['nullable', 'string', 'max:500'],
            'products.*.short_description_en' => ['nullable', 'string', 'max:500'],
            'products.*.description_ar' => ['nullable', 'string', 'max:10000'],
            'products.*.description_en' => ['nullable', 'string', 'max:10000'],
            'products.*.sale_price' => ['nullable', 'integer', 'min:0'],
            'products.*.compare_at_price' => ['nullable', 'integer', 'min:0'],
            'products.*.sale_ends_at' => ['nullable', 'date'],
            'products.*.cost_price' => ['nullable', 'integer', 'min:0'],
            'products.*.min_stock' => ['nullable', 'integer', 'min:0'],
            'products.*.specs' => ['nullable', 'array'],
            'products.*.specs.ar' => ['nullable', 'array', 'max:40'],
            'products.*.specs.en' => ['nullable', 'array', 'max:40'],
            'products.*.warranty_months' => ['nullable', 'integer', 'min:0', 'max:120'],
            'products.*.is_published' => ['nullable', 'boolean'],
            'products.*.is_featured' => ['nullable', 'boolean'],
            'products.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'products.*.placeholder_icon' => ['nullable', 'string', 'max:60'],
            'products.*.media_manifest' => ['nullable', 'array', 'max:20'],
            'products.*.media_manifest.*.media_uuid' => ['nullable', 'string', 'max:64'],
            'products.*.media_manifest.*.role' => ['nullable', 'in:cover,gallery'],
            'products.*.media_manifest.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:100'],
            'products.*.media_manifest.*.sha256' => ['nullable', 'string', 'regex:/^[a-fA-F0-9]{64}$/'],
            'products.*.deleted_media_hashes' => ['nullable', 'array', 'max:50'],
            'products.*.deleted_media_hashes.*' => ['string', 'regex:/^[a-fA-F0-9]{64}$/'],
            'products.*.fields_mask' => ['nullable', 'array', 'max:20'],
            'products.*.fields_mask.*' => ['string', 'in:identity,visibility,prices,cost_price,catalog,specs,media'],
            'products.*.base_version' => ['nullable', 'integer', 'min:0'],
            'products.*.version' => ['nullable', 'integer', 'min:1'],
            'products.*.updated_at' => ['nullable', 'date'],
            'products.*.deleted_at' => ['nullable', 'date'],
        ]);

        /** @var list<array<string, mixed>> $products */
        $products = $validated['products'];
        $clientId = $this->resolveClientId($request, $validated['client_id'] ?? null);

        return response()->json($catalogSync->upsertProducts($products, $clientId, $this->resolveIpHash($request)));
    }

    public function productsChanges(Request $request, PosCatalogSyncService $catalogSync): JsonResponse
    {
        $validated = $request->validate([
            'since' => ['nullable', 'date'],
            'cursor' => ['nullable', 'string', 'max:255'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
            'include_pos_origin' => ['nullable', 'in:0,1,true,false'],
        ]);

        $includePos = in_array((string) ($validated['include_pos_origin'] ?? '0'), ['1', 'true'], true);

        return response()->json($catalogSync->productChanges(
            since: isset($validated['since']) ? (string) $validated['since'] : null,
            cursor: isset($validated['cursor']) ? (string) $validated['cursor'] : null,
            limit: (int) ($validated['limit'] ?? 50),
            includePosOrigin: $includePos,
            ipHash: $this->resolveIpHash($request),
        ));
    }

    public function catalogAck(Request $request, PosCatalogSyncService $catalogSync): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => ['nullable', 'string', 'max:64'],
            'categories' => ['nullable', 'array'],
            'categories.cursor' => ['nullable', 'string', 'max:255'],
            'categories.event_ids' => ['nullable', 'array', 'max:500'],
            'categories.event_ids.*' => ['string', 'max:100'],
            'products' => ['nullable', 'array'],
            'products.cursor' => ['nullable', 'string', 'max:255'],
            'products.event_ids' => ['nullable', 'array', 'max:500'],
            'products.event_ids.*' => ['string', 'max:100'],
        ]);

        $clientId = $this->resolveClientId($request, $validated['client_id'] ?? null);
        /** @var array{cursor?: ?string, event_ids?: list<string>}|null $categoriesAck */
        $categoriesAck = isset($validated['categories']) && is_array($validated['categories']) ? $validated['categories'] : null;
        /** @var array{cursor?: ?string, event_ids?: list<string>}|null $productsAck */
        $productsAck = isset($validated['products']) && is_array($validated['products']) ? $validated['products'] : null;

        return response()->json($catalogSync->acknowledgeCatalog($clientId, $categoriesAck, $productsAck, $this->resolveIpHash($request)));
    }

    private function resolveClientId(Request $request, mixed $bodyClientId): string
    {
        if (is_string($bodyClientId) && trim($bodyClientId) !== '') {
            return mb_substr(trim($bodyClientId), 0, 64);
        }

        $attr = $request->attributes->get('pos_client_id');

        return is_string($attr) ? mb_substr(trim($attr), 0, 64) : '';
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
