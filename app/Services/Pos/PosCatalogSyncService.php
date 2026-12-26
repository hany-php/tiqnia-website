<?php

declare(strict_types=1);

namespace App\Services\Pos;

use App\Models\PosSyncClient;
use App\Models\PosSyncLog;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\ProductPlaceholderResolver;
use App\Services\SiteShellData;
use App\Services\SmartSlugGenerator;
use App\Settings\PosSyncSettings;
use App\Support\PosSyncContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Full two-way catalog synchronization service (v1.1) for TechZone-POS.
 *
 * Guarantees:
 * - Permanent correlation by `sync_uuid` (barcode/slug fallback for initial linking only)
 * - Echo suppression via `last_origin` (`'pos'` vs `'website'`)
 * - Optimistic concurrency conflict detection (`base_version < server_version && last_origin === 'website'`)
 * - Strict adherence to `fields_mask` on `products-upsert`
 * - Zero mutation of `stock_quantity` from `products-upsert`
 * - Soft-delete only (`deleted_at` + `is_published = false` / `is_active = false`)
 * - Integer piasters for all monetary values (`sale_price`, `compare_at_price`, `cost_price`)
 */
final class PosCatalogSyncService
{
    public const API_VERSION = '1.1';

    public const MAX_JSON_BYTES = 262144;

    public const MAX_CATEGORIES_BATCH = 100;

    public const MAX_PRODUCTS_BATCH = 50;

    public const MAX_MEDIA_BYTES = 5242880;

    public const MAX_GALLERY_PER_PRODUCT = 8;

    public function __construct(
        private readonly PosSyncSettings $settings,
        private readonly PosMediaSyncService $mediaSyncService,
    ) {}

    /**
     * @return array{
     *     ok: true,
     *     sync_enabled: bool,
     *     server_time: string,
     *     api_version: string,
     *     limits: array{
     *         max_json_bytes: int,
     *         max_categories_batch: int,
     *         max_products_batch: int,
     *         max_media_bytes: int,
     *         max_gallery_per_product: int
     *     }
     * }
     */
    public function health(): array
    {
        return [
            'ok' => true,
            'sync_enabled' => $this->settings->pos_sync_enabled,
            'server_time' => $this->utcIso(now()) ?? now('UTC')->format('Y-m-d\TH:i:s\Z'),
            'api_version' => self::API_VERSION,
            'limits' => [
                'max_json_bytes' => self::MAX_JSON_BYTES,
                'max_categories_batch' => self::MAX_CATEGORIES_BATCH,
                'max_products_batch' => self::MAX_PRODUCTS_BATCH,
                'max_media_bytes' => self::MAX_MEDIA_BYTES,
                'max_gallery_per_product' => self::MAX_GALLERY_PER_PRODUCT,
            ],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $categories
     * @return array{server_time: string, results: list<array<string, mixed>>}
     */
    public function upsertCategories(array $categories, string $clientId, string $ipHash): array
    {
        $startedAt = hrtime(true);
        $results = [];
        $updated = 0;
        $cacheDirty = false;

        DB::transaction(function () use ($categories, &$results, &$updated, &$cacheDirty): void {
            PosSyncContext::runAsPos(function () use ($categories, &$results, &$updated, &$cacheDirty): void {
                foreach ($categories as $item) {
                    $syncUuid = trim((string) ($item['sync_uuid'] ?? ''));
                    if ($syncUuid === '') {
                        $results[] = [
                            'sync_uuid' => '',
                            'status' => 'rejected',
                            'reason' => 'missing_sync_uuid',
                            'message' => 'sync_uuid is required.',
                        ];

                        continue;
                    }

                    $incomingSlug = isset($item['slug']) && is_string($item['slug'])
                        ? strtolower(trim($item['slug']))
                        : null;
                    if ($incomingSlug === '') {
                        $incomingSlug = null;
                    }

                    $existing = ProductCategory::withTrashed()
                        ->where('sync_uuid', $syncUuid)
                        ->lockForUpdate()
                        ->first();

                    if (! $existing instanceof ProductCategory && $incomingSlug !== null) {
                        $slugMatch = ProductCategory::withTrashed()
                            ->where('slug', $incomingSlug)
                            ->where('last_origin', 'website')
                            ->lockForUpdate()
                            ->first();
                        if ($slugMatch instanceof ProductCategory) {
                            $existing = $slugMatch;
                        }
                    }

                    if ($existing instanceof ProductCategory) {
                        $baseVersion = array_key_exists('base_version', $item) && is_numeric($item['base_version'])
                            ? (int) $item['base_version']
                            : null;

                        if (
                            $baseVersion !== null
                            && $baseVersion < (int) $existing->version
                            && $existing->last_origin === 'website'
                        ) {
                            $results[] = [
                                'sync_uuid' => $syncUuid,
                                'status' => 'conflict',
                                'reason' => 'version_mismatch',
                                'server_version' => (int) $existing->version,
                                'server_snapshot' => $this->serializeCategory($existing),
                            ];

                            continue;
                        }
                    }

                    $nameAr = isset($item['name_ar']) && is_string($item['name_ar']) ? trim($item['name_ar']) : null;
                    $nameEn = isset($item['name_en']) && is_string($item['name_en']) ? trim($item['name_en']) : null;

                    if (! $existing instanceof ProductCategory && ($nameAr === null || $nameAr === '')) {
                        $results[] = [
                            'sync_uuid' => $syncUuid,
                            'status' => 'rejected',
                            'reason' => 'missing_name_ar',
                            'message' => 'name_ar is required when creating a category.',
                        ];

                        continue;
                    }

                    // Validate slug collision against another category
                    if ($incomingSlug !== null) {
                        $collision = ProductCategory::withTrashed()
                            ->where('slug', $incomingSlug)
                            ->when($existing instanceof ProductCategory, static fn (Builder $q) => $q->whereKeyNot($existing->id))
                            ->exists();
                        if ($collision) {
                            $incomingSlug = SmartSlugGenerator::generateUnique(
                                ProductCategory::class,
                                $incomingSlug,
                                null,
                                $existing?->id,
                            );
                        }
                    }

                    $incomingVersion = isset($item['version']) && is_numeric($item['version'])
                        ? max(1, (int) $item['version'])
                        : 1;
                    $nowUtc = now('UTC');
                    $deletedAt = $this->parseNullableUtcDate($item['deleted_at'] ?? null);

                    $placeholderIcon = array_key_exists('placeholder_icon', $item)
                        ? ProductPlaceholderResolver::sanitizeArchetype(is_string($item['placeholder_icon']) ? $item['placeholder_icon'] : null)
                        : ($existing?->placeholder_icon);

                    if (! $existing instanceof ProductCategory) {
                        $slug = $incomingSlug ?? SmartSlugGenerator::generateUnique(
                            ProductCategory::class,
                            (string) $nameAr,
                            $nameEn,
                        );

                        $category = new ProductCategory;
                        $category->fill([
                            'sync_uuid' => $syncUuid,
                            'slug' => $slug,
                            'name' => [
                                'ar' => (string) $nameAr,
                                'en' => ($nameEn !== null && $nameEn !== '') ? $nameEn : (string) $nameAr,
                            ],
                            'placeholder_icon' => $placeholderIcon,
                            'sort_order' => isset($item['sort_order']) ? max(0, (int) $item['sort_order']) : 0,
                            'is_active' => $deletedAt !== null ? false : (bool) ($item['is_active'] ?? true),
                            'version' => $incomingVersion,
                            'last_origin' => 'pos',
                        ]);
                        $category->updated_at = $nowUtc;
                        $category->save();

                        if ($deletedAt !== null) {
                            $category->newQueryWithoutScopes()
                                ->whereKey($category->id)
                                ->update([
                                    'deleted_at' => $deletedAt,
                                    'is_active' => false,
                                    'last_origin' => 'pos',
                                    'version' => $incomingVersion,
                                    'updated_at' => $nowUtc,
                                ]);
                            $category->refresh();
                        }

                        $existing = $category;
                    } else {
                        $nameMap = $existing->getTranslations('name');
                        if ($nameAr !== null && $nameAr !== '') {
                            $nameMap['ar'] = $nameAr;
                        }
                        if ($nameEn !== null && $nameEn !== '') {
                            $nameMap['en'] = $nameEn;
                        }

                        $nextVersion = $incomingVersion > (int) $existing->version
                            ? $incomingVersion
                            : ($incomingVersion === (int) $existing->version && $existing->last_origin === 'pos'
                                ? (int) $existing->version
                                : (int) $existing->version + 1);

                        $existing->fill([
                            'sync_uuid' => $syncUuid,
                            'slug' => $incomingSlug ?? $existing->slug,
                            'name' => $nameMap,
                            'placeholder_icon' => $placeholderIcon,
                            'sort_order' => array_key_exists('sort_order', $item) ? max(0, (int) $item['sort_order']) : $existing->sort_order,
                            'is_active' => $deletedAt !== null
                                ? false
                                : (array_key_exists('is_active', $item) ? (bool) $item['is_active'] : $existing->is_active),
                            'version' => $nextVersion,
                            'last_origin' => 'pos',
                        ]);
                        $existing->updated_at = $nowUtc;
                        $existing->save();

                        if ($deletedAt !== null) {
                            $existing->newQueryWithoutScopes()
                                ->whereKey($existing->id)
                                ->update([
                                    'deleted_at' => $deletedAt,
                                    'is_active' => false,
                                    'last_origin' => 'pos',
                                    'version' => $nextVersion,
                                    'updated_at' => $nowUtc,
                                ]);
                        } elseif ($existing->trashed() && array_key_exists('deleted_at', $item) && $item['deleted_at'] === null) {
                            $existing->restore();
                            $existing->newQueryWithoutScopes()
                                ->whereKey($existing->id)
                                ->update([
                                    'last_origin' => 'pos',
                                    'version' => $nextVersion,
                                    'updated_at' => $nowUtc,
                                ]);
                        }

                        $existing->refresh();
                    }

                    $coverMedia = isset($item['cover_media']) && is_array($item['cover_media'])
                        ? $item['cover_media']
                        : null;
                    $missingHashes = $this->mediaSyncService->findMissingCategoryCoverHashes($existing, $coverMedia);

                    $cacheDirty = true;
                    $updated++;

                    $results[] = [
                        'sync_uuid' => $existing->sync_uuid,
                        'status' => 'accepted',
                        'server_version' => (int) $existing->version,
                        'updated_at' => $this->utcIso($existing->updated_at),
                        'missing_media_sha256' => $missingHashes,
                    ];
                }
            });
        });

        if ($cacheDirty) {
            SiteShellData::flushCache();
        }

        $this->touchClient($clientId);
        $durationMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
        $this->recordSyncLog('categories_upsert', $ipHash, 'success', count($categories), $updated, $durationMs);

        return [
            'server_time' => $this->utcIso(now()) ?? now('UTC')->format('Y-m-d\TH:i:s\Z'),
            'results' => $results,
        ];
    }

    /**
     * @return array{server_time: string, items: list<array<string, mixed>>, next_cursor: ?string, has_more: bool}
     */
    public function categoryChanges(?string $since, ?string $cursor, int $limit, bool $includePosOrigin, string $ipHash): array
    {
        $startedAt = hrtime(true);
        $limit = max(1, min(self::MAX_CATEGORIES_BATCH, $limit));

        $query = ProductCategory::withTrashed()->with('media');

        if (! $includePosOrigin) {
            $query->where('last_origin', '!=', 'pos');
        }

        $this->applySinceAndCursor($query, $since, $cursor);

        $rows = $query
            ->orderBy('updated_at')
            ->orderBy('id')
            ->limit($limit + 1)
            ->get();

        $hasMore = $rows->count() > $limit;
        $page = $hasMore ? $rows->slice(0, $limit)->values() : $rows->values();

        $items = $page->map(fn (ProductCategory $cat): array => $this->serializeCategory($cat))->all();

        $nextCursor = null;
        if ($page->isNotEmpty()) {
            $last = $page->last();
            if ($last->updated_at !== null) {
                $nextCursor = $this->encodeCursor($last->updated_at, (int) $last->id);
            }
        }

        $durationMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
        $this->recordSyncLog('categories_changes', $ipHash, 'success', count($items), count($items), $durationMs);

        return [
            'server_time' => $this->utcIso(now()) ?? now('UTC')->format('Y-m-d\TH:i:s\Z'),
            'items' => $items,
            'next_cursor' => $nextCursor,
            'has_more' => $hasMore,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $products
     * @return array{server_time: string, results: list<array<string, mixed>>}
     */
    public function upsertProducts(array $products, string $clientId, string $ipHash): array
    {
        $startedAt = hrtime(true);
        $results = [];
        $updated = 0;
        $cacheDirty = false;

        DB::transaction(function () use ($products, &$results, &$updated, &$cacheDirty): void {
            PosSyncContext::runAsPos(function () use ($products, &$results, &$updated, &$cacheDirty): void {
                foreach ($products as $item) {
                    $syncUuid = trim((string) ($item['sync_uuid'] ?? ''));
                    if ($syncUuid === '') {
                        $results[] = [
                            'sync_uuid' => '',
                            'status' => 'rejected',
                            'reason' => 'missing_sync_uuid',
                            'message' => 'sync_uuid is required.',
                        ];

                        continue;
                    }

                    $incomingBarcode = array_key_exists('barcode', $item) && is_string($item['barcode'])
                        ? trim($item['barcode'])
                        : null;
                    if ($incomingBarcode === '') {
                        $incomingBarcode = null;
                    }

                    // CRITICAL: Look up by permanent sync_uuid FIRST so barcode/sku/name edits update the same row.
                    $existing = Product::withTrashed()
                        ->where('sync_uuid', $syncUuid)
                        ->lockForUpdate()
                        ->first();

                    // Barcode fallback is strictly for initial linking to an existing website-origin product.
                    if (! $existing instanceof Product && $incomingBarcode !== null) {
                        $barcodeMatch = Product::withTrashed()
                            ->where('barcode', $incomingBarcode)
                            ->where('last_origin', 'website')
                            ->lockForUpdate()
                            ->first();
                        if ($barcodeMatch instanceof Product) {
                            $existing = $barcodeMatch;
                        }
                    }

                    if ($existing instanceof Product) {
                        $baseVersion = array_key_exists('base_version', $item) && is_numeric($item['base_version'])
                            ? (int) $item['base_version']
                            : null;

                        if (
                            $baseVersion !== null
                            && $baseVersion < (int) $existing->version
                            && $existing->last_origin === 'website'
                        ) {
                            $results[] = [
                                'sync_uuid' => $syncUuid,
                                'status' => 'conflict',
                                'reason' => 'version_mismatch',
                                'server_version' => (int) $existing->version,
                                'server_snapshot' => $this->serializeProduct($existing),
                            ];

                            continue;
                        }
                    }

                    $mask = $this->normalizeFieldsMask($item['fields_mask'] ?? null);
                    $hasIdentity = $mask === null || in_array('identity', $mask, true);
                    $hasVisibility = $mask === null || in_array('visibility', $mask, true);
                    $hasPrices = $mask === null || in_array('prices', $mask, true);
                    $hasCostPrice = $mask === null || in_array('cost_price', $mask, true);
                    $hasCatalog = $mask === null || in_array('catalog', $mask, true);
                    $hasSpecs = $mask === null || in_array('specs', $mask, true);
                    $hasMedia = $mask === null || in_array('media', $mask, true);

                    // Reject barcode collision against a different product.
                    if ($hasIdentity && $incomingBarcode !== null) {
                        $barcodeCollision = Product::withTrashed()
                            ->where('barcode', $incomingBarcode)
                            ->when($existing instanceof Product, static fn (Builder $q) => $q->whereKeyNot($existing->id))
                            ->exists();

                        if ($barcodeCollision) {
                            $results[] = [
                                'sync_uuid' => $syncUuid,
                                'status' => 'rejected',
                                'reason' => 'barcode_conflict',
                                'message' => "Barcode {$incomingBarcode} is already assigned to another product.",
                            ];

                            continue;
                        }
                    }

                    $resolvedCategory = $this->resolveCategoryForProduct($item);
                    $nameAr = isset($item['name_ar']) && is_string($item['name_ar']) ? trim($item['name_ar']) : null;
                    $nameEn = isset($item['name_en']) && is_string($item['name_en']) ? trim($item['name_en']) : null;

                    if (! $existing instanceof Product) {
                        if (! $resolvedCategory instanceof ProductCategory) {
                            $results[] = [
                                'sync_uuid' => $syncUuid,
                                'status' => 'rejected',
                                'reason' => 'category_not_found',
                                'message' => 'A valid category_sync_uuid or category_slug is required when creating a product.',
                            ];

                            continue;
                        }

                        if ($nameAr === null || $nameAr === '') {
                            $results[] = [
                                'sync_uuid' => $syncUuid,
                                'status' => 'rejected',
                                'reason' => 'missing_name_ar',
                                'message' => 'name_ar is required when creating a product.',
                            ];

                            continue;
                        }
                    }

                    $incomingVersion = isset($item['version']) && is_numeric($item['version'])
                        ? max(1, (int) $item['version'])
                        : 1;
                    $nowUtc = now('UTC');
                    $hasDeletedAtKey = array_key_exists('deleted_at', $item);
                    $deletedAt = $hasDeletedAtKey ? $this->parseNullableUtcDate($item['deleted_at']) : null;

                    if (! $existing instanceof Product) {
                        /** @var ProductCategory $resolvedCategory */
                        $slug = SmartSlugGenerator::generateUnique(
                            Product::class,
                            (string) $nameAr,
                            $nameEn,
                        );

                        $product = new Product;
                        // stock_quantity is strictly NEVER set from products-upsert (starts at DB default 0).
                        $product->fill([
                            'sync_uuid' => $syncUuid,
                            'product_category_id' => $resolvedCategory->id,
                            'slug' => $slug,
                            'barcode' => $incomingBarcode,
                            'sku' => isset($item['sku']) && is_string($item['sku']) ? trim($item['sku']) : null,
                            'brand' => isset($item['brand']) && is_string($item['brand']) ? trim($item['brand']) : null,
                            'model' => isset($item['model']) && is_string($item['model']) ? trim($item['model']) : null,
                            'name' => [
                                'ar' => (string) $nameAr,
                                'en' => ($nameEn !== null && $nameEn !== '') ? $nameEn : (string) $nameAr,
                            ],
                            'short_description' => $this->buildTranslatablePair($item, 'short_description_ar', 'short_description_en'),
                            'description' => $this->buildTranslatablePair($item, 'description_ar', 'description_en'),
                            'sale_price' => max(0, (int) ($item['sale_price'] ?? 0)),
                            'compare_at_price' => isset($item['compare_at_price'])
                                ? max(0, (int) $item['compare_at_price'])
                                : null,
                            'sale_ends_at' => $this->parseNullableUtcDate($item['sale_ends_at'] ?? null),
                            'cost_price' => $hasCostPrice && array_key_exists('cost_price', $item) && $item['cost_price'] !== null
                                ? max(0, (int) $item['cost_price'])
                                : null,
                            'min_stock' => array_key_exists('min_stock', $item) && $item['min_stock'] !== null
                                ? max(0, (int) $item['min_stock'])
                                : null,
                            'specs' => $hasSpecs ? $this->normalizeSpecsPayload($item['specs'] ?? null) : null,
                            'warranty_months' => array_key_exists('warranty_months', $item) && $item['warranty_months'] !== null
                                ? max(0, min(120, (int) $item['warranty_months']))
                                : null,
                            'is_published' => $deletedAt !== null ? false : (bool) ($item['is_published'] ?? false),
                            'is_featured' => (bool) ($item['is_featured'] ?? false),
                            'sort_order' => isset($item['sort_order']) ? max(0, (int) $item['sort_order']) : 0,
                            'placeholder_icon' => array_key_exists('placeholder_icon', $item)
                                ? ProductPlaceholderResolver::sanitizeArchetype(is_string($item['placeholder_icon']) ? $item['placeholder_icon'] : null)
                                : null,
                            'version' => $incomingVersion,
                            'last_origin' => 'pos',
                        ]);
                        $product->updated_at = $nowUtc;
                        $product->save();

                        if ($deletedAt !== null) {
                            $product->newQueryWithoutScopes()
                                ->whereKey($product->id)
                                ->update([
                                    'deleted_at' => $deletedAt,
                                    'is_published' => false,
                                    'last_origin' => 'pos',
                                    'version' => $incomingVersion,
                                    'updated_at' => $nowUtc,
                                ]);
                            $product->refresh();
                        }

                        $existing = $product;
                    } else {
                        $nextVersion = $incomingVersion > (int) $existing->version
                            ? $incomingVersion
                            : ($incomingVersion === (int) $existing->version && $existing->last_origin === 'pos'
                                ? (int) $existing->version
                                : (int) $existing->version + 1);

                        $existing->sync_uuid = $syncUuid;

                        if ($hasIdentity) {
                            if (array_key_exists('barcode', $item)) {
                                $existing->barcode = $incomingBarcode;
                            }
                            if (array_key_exists('sku', $item)) {
                                $existing->sku = is_string($item['sku']) ? trim($item['sku']) : null;
                            }
                            if (array_key_exists('brand', $item)) {
                                $existing->brand = is_string($item['brand']) ? trim($item['brand']) : null;
                            }
                            if (array_key_exists('model', $item)) {
                                $existing->model = is_string($item['model']) ? trim($item['model']) : null;
                            }
                            if ($resolvedCategory instanceof ProductCategory) {
                                $existing->product_category_id = $resolvedCategory->id;
                            }
                            if ($nameAr !== null || $nameEn !== null) {
                                $nameMap = $existing->getTranslations('name');
                                if ($nameAr !== null && $nameAr !== '') {
                                    $nameMap['ar'] = $nameAr;
                                }
                                if ($nameEn !== null && $nameEn !== '') {
                                    $nameMap['en'] = $nameEn;
                                }
                                $existing->setTranslations('name', $nameMap);
                            }
                        }

                        if ($hasVisibility) {
                            if (array_key_exists('is_published', $item)) {
                                $existing->is_published = $deletedAt !== null ? false : (bool) $item['is_published'];
                            }
                            if (array_key_exists('is_featured', $item)) {
                                $existing->is_featured = (bool) $item['is_featured'];
                            }
                            if (array_key_exists('sort_order', $item)) {
                                $existing->sort_order = max(0, (int) $item['sort_order']);
                            }
                            if (array_key_exists('placeholder_icon', $item)) {
                                $existing->placeholder_icon = ProductPlaceholderResolver::sanitizeArchetype(
                                    is_string($item['placeholder_icon']) ? $item['placeholder_icon'] : null,
                                );
                            }
                        }

                        if ($hasPrices) {
                            if (array_key_exists('sale_price', $item) && $item['sale_price'] !== null) {
                                $existing->sale_price = max(0, (int) $item['sale_price']);
                            }
                            if (array_key_exists('compare_at_price', $item)) {
                                $existing->compare_at_price = $item['compare_at_price'] !== null
                                    ? max(0, (int) $item['compare_at_price'])
                                    : null;
                            }
                            if (array_key_exists('sale_ends_at', $item)) {
                                $existing->sale_ends_at = $this->parseNullableUtcDate($item['sale_ends_at']);
                            }
                        }

                        if ($hasCostPrice && array_key_exists('cost_price', $item)) {
                            $existing->cost_price = $item['cost_price'] !== null
                                ? max(0, (int) $item['cost_price'])
                                : null;
                        }

                        if ($hasCatalog) {
                            if (array_key_exists('short_description_ar', $item) || array_key_exists('short_description_en', $item)) {
                                $shortMap = $existing->getTranslations('short_description');
                                if (array_key_exists('short_description_ar', $item)) {
                                    $shortMap['ar'] = is_string($item['short_description_ar']) ? trim($item['short_description_ar']) : '';
                                }
                                if (array_key_exists('short_description_en', $item)) {
                                    $shortMap['en'] = is_string($item['short_description_en']) ? trim($item['short_description_en']) : '';
                                }
                                $existing->setTranslations('short_description', $shortMap);
                            }
                            if (array_key_exists('description_ar', $item) || array_key_exists('description_en', $item)) {
                                $descMap = $existing->getTranslations('description');
                                if (array_key_exists('description_ar', $item)) {
                                    $descMap['ar'] = is_string($item['description_ar']) ? trim($item['description_ar']) : '';
                                }
                                if (array_key_exists('description_en', $item)) {
                                    $descMap['en'] = is_string($item['description_en']) ? trim($item['description_en']) : '';
                                }
                                $existing->setTranslations('description', $descMap);
                            }
                            if (array_key_exists('min_stock', $item)) {
                                $existing->min_stock = $item['min_stock'] !== null ? max(0, (int) $item['min_stock']) : null;
                            }
                            if (array_key_exists('warranty_months', $item)) {
                                $existing->warranty_months = $item['warranty_months'] !== null
                                    ? max(0, min(120, (int) $item['warranty_months']))
                                    : null;
                            }
                        }

                        if ($hasSpecs && array_key_exists('specs', $item)) {
                            $normalizedSpecs = $this->normalizeSpecsPayload($item['specs']);
                            $existing->setTranslations('specs', $normalizedSpecs ?? []);
                        }

                        // Ensure stock_quantity is NEVER modified by products-upsert even if passed.
                        $existing->stock_quantity = (int) $existing->getOriginal('stock_quantity');
                        $existing->version = $nextVersion;
                        $existing->last_origin = 'pos';
                        $existing->updated_at = $nowUtc;
                        $existing->save();

                        if ($hasDeletedAtKey && $deletedAt !== null) {
                            $existing->newQueryWithoutScopes()
                                ->whereKey($existing->id)
                                ->update([
                                    'deleted_at' => $deletedAt,
                                    'is_published' => false,
                                    'last_origin' => 'pos',
                                    'version' => $nextVersion,
                                    'updated_at' => $nowUtc,
                                ]);
                        } elseif ($hasVisibility && $existing->trashed() && $hasDeletedAtKey && $item['deleted_at'] === null) {
                            $existing->restore();
                            $existing->newQueryWithoutScopes()
                                ->whereKey($existing->id)
                                ->update([
                                    'last_origin' => 'pos',
                                    'version' => $nextVersion,
                                    'updated_at' => $nowUtc,
                                ]);
                        }

                        $existing->refresh();
                    }

                    $missingHashes = [];
                    if ($hasMedia) {
                        /** @var list<array{media_uuid?: ?string, role?: ?string, sort_order?: ?int, sha256?: ?string}> $manifest */
                        $manifest = isset($item['media_manifest']) && is_array($item['media_manifest'])
                            ? $item['media_manifest']
                            : [];
                        /** @var list<string> $deletedHashes */
                        $deletedHashes = isset($item['deleted_media_hashes']) && is_array($item['deleted_media_hashes'])
                            ? array_values(array_filter($item['deleted_media_hashes'], 'is_string'))
                            : [];

                        $missingHashes = $this->mediaSyncService->syncProductMediaManifest($existing, $manifest, $deletedHashes);
                    }

                    $cacheDirty = true;
                    $updated++;

                    $results[] = [
                        'sync_uuid' => $existing->sync_uuid,
                        'status' => 'accepted',
                        'server_version' => (int) $existing->version,
                        'updated_at' => $this->utcIso($existing->updated_at),
                        'missing_media_sha256' => $missingHashes,
                    ];
                }
            });
        });

        if ($cacheDirty) {
            SiteShellData::flushCache();
        }

        $this->touchClient($clientId);
        $durationMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
        $this->recordSyncLog('products_upsert', $ipHash, 'success', count($products), $updated, $durationMs);

        return [
            'server_time' => $this->utcIso(now()) ?? now('UTC')->format('Y-m-d\TH:i:s\Z'),
            'results' => $results,
        ];
    }

    /**
     * @return array{server_time: string, items: list<array<string, mixed>>, next_cursor: ?string, has_more: bool}
     */
    public function productChanges(?string $since, ?string $cursor, int $limit, bool $includePosOrigin, string $ipHash): array
    {
        $startedAt = hrtime(true);
        $limit = max(1, min(self::MAX_PRODUCTS_BATCH, $limit));

        $query = Product::withTrashed()->with(['category', 'media']);

        if (! $includePosOrigin) {
            $query->where('last_origin', '!=', 'pos');
        }

        $this->applySinceAndCursor($query, $since, $cursor);

        $rows = $query
            ->orderBy('updated_at')
            ->orderBy('id')
            ->limit($limit + 1)
            ->get();

        $hasMore = $rows->count() > $limit;
        $page = $hasMore ? $rows->slice(0, $limit)->values() : $rows->values();

        $items = $page->map(fn (Product $product): array => $this->serializeProduct($product))->all();

        $nextCursor = null;
        if ($page->isNotEmpty()) {
            $last = $page->last();
            if ($last->updated_at !== null) {
                $nextCursor = $this->encodeCursor($last->updated_at, (int) $last->id);
            }
        }

        $durationMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
        $this->recordSyncLog('products_changes', $ipHash, 'success', count($items), count($items), $durationMs);

        return [
            'server_time' => $this->utcIso(now()) ?? now('UTC')->format('Y-m-d\TH:i:s\Z'),
            'items' => $items,
            'next_cursor' => $nextCursor,
            'has_more' => $hasMore,
        ];
    }

    /**
     * @param  array{cursor?: ?string, event_ids?: list<string>}|null  $categoriesAck
     * @param  array{cursor?: ?string, event_ids?: list<string>}|null  $productsAck
     * @return array{ok: true, acked_categories: int, acked_products: int, server_time: string}
     */
    public function acknowledgeCatalog(string $clientId, ?array $categoriesAck, ?array $productsAck, string $ipHash): array
    {
        $startedAt = hrtime(true);
        $cleanClientId = mb_substr(trim($clientId), 0, 64);
        if ($cleanClientId === '') {
            $cleanClientId = 'default';
        }

        $ackedCategories = isset($categoriesAck['event_ids'])
            ? count(array_unique(array_filter($categoriesAck['event_ids'], 'is_string')))
            : 0;
        $ackedProducts = isset($productsAck['event_ids'])
            ? count(array_unique(array_filter($productsAck['event_ids'], 'is_string')))
            : 0;

        $client = PosSyncClient::query()->firstOrNew(['client_id' => $cleanClientId]);
        $nowUtc = now('UTC');
        $client->last_seen_at = $nowUtc;

        if ($categoriesAck !== null) {
            if (isset($categoriesAck['cursor']) && trim($categoriesAck['cursor']) !== '') {
                $client->last_categories_cursor = mb_substr(trim($categoriesAck['cursor']), 0, 255);
            }
            $client->last_categories_acked_at = $nowUtc;
            $client->last_acked_category_events_count = $ackedCategories;
        }

        if ($productsAck !== null) {
            if (isset($productsAck['cursor']) && trim($productsAck['cursor']) !== '') {
                $client->last_products_cursor = mb_substr(trim($productsAck['cursor']), 0, 255);
            }
            $client->last_products_acked_at = $nowUtc;
            $client->last_acked_product_events_count = $ackedProducts;
        }

        $client->save();

        $durationMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
        $this->recordSyncLog('catalog_ack', $ipHash, 'success', $ackedCategories + $ackedProducts, $ackedCategories + $ackedProducts, $durationMs);

        return [
            'ok' => true,
            'acked_categories' => $ackedCategories,
            'acked_products' => $ackedProducts,
            'server_time' => $this->utcIso($nowUtc) ?? $nowUtc->format('Y-m-d\TH:i:s\Z'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeCategory(ProductCategory $category): array
    {
        return [
            'event_id' => 'cat-evt-'.$category->id.'-v'.$category->version,
            'sync_uuid' => (string) $category->sync_uuid,
            'slug' => (string) $category->slug,
            'name_ar' => (string) $category->getTranslation('name', 'ar', false),
            'name_en' => (string) $category->getTranslation('name', 'en', false),
            'placeholder_icon' => $category->placeholder_icon,
            'sort_order' => (int) $category->sort_order,
            'is_active' => (bool) $category->is_active,
            'cover_media' => $this->mediaSyncService->serializeCategoryCover($category),
            'version' => (int) $category->version,
            'origin' => (string) ($category->last_origin !== '' ? $category->last_origin : 'website'),
            'updated_at' => $this->utcIso($category->updated_at),
            'deleted_at' => $this->utcIso($category->deleted_at),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeProduct(Product $product): array
    {
        $mediaBundle = $this->mediaSyncService->serializeProductMedia($product);
        $specsAr = $product->getTranslation('specs', 'ar', false);
        $specsEn = $product->getTranslation('specs', 'en', false);

        return [
            'event_id' => 'prd-evt-'.$product->id.'-v'.$product->version,
            'sync_uuid' => (string) $product->sync_uuid,
            'barcode' => $product->barcode,
            'sku' => $product->sku,
            'category_sync_uuid' => $product->category?->sync_uuid,
            'category_slug' => $product->category?->slug,
            'brand' => $product->brand,
            'model' => $product->model,
            'name_ar' => (string) $product->getTranslation('name', 'ar', false),
            'name_en' => (string) $product->getTranslation('name', 'en', false),
            'short_description_ar' => (string) $product->getTranslation('short_description', 'ar', false),
            'short_description_en' => (string) $product->getTranslation('short_description', 'en', false),
            'description_ar' => (string) $product->getTranslation('description', 'ar', false),
            'description_en' => (string) $product->getTranslation('description', 'en', false),
            'sale_price' => (int) $product->sale_price,
            'compare_at_price' => $product->compare_at_price !== null ? (int) $product->compare_at_price : null,
            'sale_ends_at' => $this->utcIso($product->sale_ends_at),
            'cost_price' => $product->cost_price !== null ? (int) $product->cost_price : null,
            'min_stock' => $product->min_stock !== null ? (int) $product->min_stock : null,
            'specs' => [
                'ar' => is_array($specsAr) ? array_values($specsAr) : [],
                'en' => is_array($specsEn) ? array_values($specsEn) : [],
            ],
            'warranty_months' => $product->warranty_months !== null ? (int) $product->warranty_months : null,
            'is_published' => (bool) $product->is_published,
            'is_featured' => (bool) $product->is_featured,
            'sort_order' => (int) $product->sort_order,
            'placeholder_icon' => $product->placeholder_icon,
            'media' => $mediaBundle['media'],
            'deleted_media_hashes' => $mediaBundle['deleted_media_hashes'],
            'version' => (int) $product->version,
            'origin' => (string) ($product->last_origin !== '' ? $product->last_origin : 'website'),
            'updated_at' => $this->utcIso($product->updated_at),
            'deleted_at' => $this->utcIso($product->deleted_at),
        ];
    }

    /**
     * @param  Builder<ProductCategory>|Builder<Product>  $query
     */
    private function applySinceAndCursor(Builder $query, ?string $since, ?string $cursor): void
    {
        $decoded = $this->decodeCursor($cursor);
        if ($decoded !== null) {
            $cursorTime = $decoded['u'];
            $cursorId = $decoded['id'];
            $query->where(static function (Builder $sub) use ($cursorTime, $cursorId): void {
                $sub->where('updated_at', '>', $cursorTime)
                    ->orWhere(static function (Builder $tie) use ($cursorTime, $cursorId): void {
                        $tie->where('updated_at', '=', $cursorTime)
                            ->where('id', '>', $cursorId);
                    });
            });

            return;
        }

        if ($since !== null && trim($since) !== '') {
            $parsed = $this->parseNullableUtcDate($since);
            if ($parsed !== null) {
                $query->where('updated_at', '>=', $parsed);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function resolveCategoryForProduct(array $item): ?ProductCategory
    {
        $catUuid = isset($item['category_sync_uuid']) && is_string($item['category_sync_uuid'])
            ? trim($item['category_sync_uuid'])
            : '';
        if ($catUuid !== '') {
            $byUuid = ProductCategory::withTrashed()->where('sync_uuid', $catUuid)->first();
            if ($byUuid instanceof ProductCategory) {
                return $byUuid;
            }
        }

        $catSlug = isset($item['category_slug']) && is_string($item['category_slug'])
            ? strtolower(trim($item['category_slug']))
            : '';
        if ($catSlug !== '') {
            return ProductCategory::withTrashed()->where('slug', $catSlug)->first();
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, string>|null
     */
    private function buildTranslatablePair(array $item, string $arKey, string $enKey): ?array
    {
        $ar = array_key_exists($arKey, $item) && is_string($item[$arKey]) ? trim($item[$arKey]) : null;
        $en = array_key_exists($enKey, $item) && is_string($item[$enKey]) ? trim($item[$enKey]) : null;

        if ($ar === null && $en === null) {
            return null;
        }

        $map = [];
        if ($ar !== null) {
            $map['ar'] = $ar;
        }
        if ($en !== null) {
            $map['en'] = $en;
        }

        return $map;
    }

    /**
     * @return array{ar: list<array{label: string, value: string}>, en: list<array{label: string, value: string}>}|null
     */
    private function normalizeSpecsPayload(mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        $normalized = ['ar' => [], 'en' => []];
        foreach (['ar', 'en'] as $locale) {
            $rows = $raw[$locale] ?? [];
            if (! is_array($rows)) {
                continue;
            }
            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $label = isset($row['label']) && is_scalar($row['label']) ? trim((string) $row['label']) : '';
                $value = isset($row['value']) && is_scalar($row['value']) ? trim((string) $row['value']) : '';
                if ($label === '' || $value === '') {
                    continue;
                }
                $normalized[$locale][] = [
                    'label' => mb_substr($label, 0, 120),
                    'value' => mb_substr($value, 0, 300),
                ];
                if (count($normalized[$locale]) >= 40) {
                    break;
                }
            }
        }

        return $normalized;
    }

    /**
     * @return list<string>|null
     */
    private function normalizeFieldsMask(mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        $allowed = ['identity', 'visibility', 'prices', 'cost_price', 'catalog', 'specs', 'media'];
        $clean = [];
        foreach ($raw as $entry) {
            if (! is_string($entry)) {
                continue;
            }
            $value = strtolower(trim($entry));
            if (in_array($value, $allowed, true)) {
                $clean[] = $value;
            }
        }

        return array_values(array_unique($clean));
    }

    private function encodeCursor(Carbon $updatedAt, int $id): string
    {
        $payload = json_encode([
            'u' => $updatedAt->copy()->utc()->format('Y-m-d H:i:s'),
            'id' => $id,
        ]);

        return rtrim(strtr(base64_encode((string) $payload), '+/', '-_'), '=');
    }

    /**
     * @return array{u: string, id: int}|null
     */
    private function decodeCursor(?string $cursor): ?array
    {
        if ($cursor === null || trim($cursor) === '') {
            return null;
        }

        $padded = str_pad(strtr(trim($cursor), '-_', '+/'), (int) (ceil(strlen(trim($cursor)) / 4) * 4), '=');
        $decoded = base64_decode($padded, true);
        if (! is_string($decoded) || $decoded === '') {
            return null;
        }

        $data = json_decode($decoded, true);
        if (! is_array($data) || ! isset($data['u'], $data['id']) || ! is_string($data['u']) || ! is_int($data['id'])) {
            return null;
        }

        return [
            'u' => $data['u'],
            'id' => $data['id'],
        ];
    }

    private function parseNullableUtcDate(mixed $value): ?Carbon
    {
        if ($value === null || ! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse(trim($value))->utc();
        } catch (Throwable) {
            return null;
        }
    }

    private function utcIso(?Carbon $dt): ?string
    {
        return $dt?->copy()->utc()->format('Y-m-d\TH:i:s\Z');
    }

    private function touchClient(string $clientId): void
    {
        $clean = mb_substr(trim($clientId), 0, 64);
        if ($clean === '') {
            return;
        }

        PosSyncClient::query()->updateOrCreate(
            ['client_id' => $clean],
            ['last_seen_at' => now('UTC')],
        );
    }

    private function recordSyncLog(
        string $mode,
        string $ipHash,
        string $status,
        int $totalItems,
        int $updatedCount,
        int $durationMs,
    ): void {
        PosSyncLog::query()->create([
            'mode' => $mode,
            'source_ip_hash' => $ipHash,
            'status' => $status,
            'total_items' => $totalItems,
            'updated_count' => $updatedCount,
            'unmatched_count' => 0,
            'unmatched_barcodes_sample' => null,
            'duration_ms' => max(0, $durationMs),
            'created_at' => now(),
        ]);

        $this->settings->last_sync_at = now()->toIso8601String();
        $this->settings->last_sync_status = $status;
        $this->settings->save();
    }
}
