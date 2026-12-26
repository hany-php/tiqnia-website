<?php

declare(strict_types=1);

use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\PosMediaAsset;
use App\Models\PosSyncClient;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\Pos\PosStockSyncService;
use App\Settings\PosSyncSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Helper to generate enabled POS credentials.
 *
 * @return array{token: string, secret: string, prefix: string}
 */
function setupEnabledPosSync(): array
{
    /** @var PosSyncSettings $settings */
    $settings = app(PosSyncSettings::class);
    $creds = app(PosStockSyncService::class)->rotateCredentials();
    $settings->pos_sync_enabled = true;
    $settings->allowed_ips = [];
    $settings->save();

    return $creds;
}

/**
 * Helper to sign JSON POST or GET/DELETE requests using literal Spec §2 equations.
 *
 * @return array<string, string>
 */
function posHeaders(
    string $token,
    string $secret,
    string $rawBody = '',
    ?int $timestamp = null,
    ?string $nonce = null,
    string $clientId = 'pos-main-01',
    ?string $idempotencyKey = null,
): array {
    $ts = (string) ($timestamp ?? now()->timestamp);
    $n = $nonce ?? Str::random(24);
    $sig = hash_hmac('sha256', $ts.'.'.$n.'.'.$rawBody, $secret);

    $headers = [
        'Authorization' => 'Bearer '.$token,
        'X-Pos-Timestamp' => $ts,
        'X-Pos-Nonce' => $n,
        'X-Pos-Signature' => $sig,
        'X-Pos-Client-Id' => $clientId,
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
    ];

    if ($idempotencyKey !== null && $idempotencyKey !== '') {
        $headers['X-Pos-Idempotency-Key'] = $idempotencyKey;
    }

    return $headers;
}

/**
 * Helper to sign multipart media upload requests using Spec §2 formula #3.
 *
 * @return array<string, string>
 */
function posMediaUploadHeaders(
    string $token,
    string $secret,
    string $contentSha256,
    string $entityType,
    string $entitySyncUuid,
    string $role,
    string $sortOrder,
    ?int $timestamp = null,
    ?string $nonce = null,
    ?string $idempotencyKey = null,
): array {
    $ts = (string) ($timestamp ?? now()->timestamp);
    $n = $nonce ?? Str::random(24);
    $canonical = implode('.', [$ts, $n, $contentSha256, $entityType, $entitySyncUuid, $role, $sortOrder]);
    $sig = hash_hmac('sha256', $canonical, $secret);

    $headers = [
        'Authorization' => 'Bearer '.$token,
        'X-Pos-Timestamp' => $ts,
        'X-Pos-Nonce' => $n,
        'X-Pos-Signature' => $sig,
        'X-Pos-Content-Sha256' => $contentSha256,
        'X-Pos-Client-Id' => 'pos-main-01',
        'Accept' => 'application/json',
    ];

    if ($idempotencyKey !== null && $idempotencyKey !== '') {
        $headers['X-Pos-Idempotency-Key'] = $idempotencyKey;
    }

    return $headers;
}

/**
 * Generates real PNG binary bytes using GD.
 */
function makeRealPngBytes(int $width = 64, int $height = 48): string
{
    $img = imagecreatetruecolor($width, $height);
    $bg = imagecolorallocate($img, 61, 65, 153);
    imagefilledrectangle($img, 0, 0, $width, $height, $bg);
    ob_start();
    imagepng($img);
    $bytes = (string) ob_get_clean();
    imagedestroy($img);

    return $bytes;
}

it('serves /health v1.1 limits and enforces Kill Switch, HMAC, Nonce replay, Timestamp, IP, and payload size limits', function (): void {
    /** @var PosSyncSettings $settings */
    $settings = app(PosSyncSettings::class);
    $creds = app(PosStockSyncService::class)->rotateCredentials();

    // Kill switch OFF -> 503
    $this->get('/api/v1/pos/health', posHeaders($creds['token'], $creds['secret']))
        ->assertStatus(503)
        ->assertJsonPath('error', 'pos_sync_disabled');

    $settings->pos_sync_enabled = true;
    $settings->save();

    // Health OK -> 200 with exact v1.1 contract
    $this->get('/api/v1/pos/health', posHeaders($creds['token'], $creds['secret']))
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('sync_enabled', true)
        ->assertJsonPath('api_version', '1.1')
        ->assertJsonPath('limits.max_json_bytes', 262144)
        ->assertJsonPath('limits.max_categories_batch', 100)
        ->assertJsonPath('limits.max_products_batch', 50)
        ->assertJsonPath('limits.max_media_bytes', 5242880)
        ->assertJsonPath('limits.max_gallery_per_product', 8);

    // Invalid HMAC -> 401
    $this->get('/api/v1/pos/health', posHeaders($creds['token'], 'wrong-secret'))
        ->assertStatus(401)
        ->assertJsonPath('error', 'invalid_signature');

    // Timestamp outside ±300s -> 401
    $this->get('/api/v1/pos/health', posHeaders($creds['token'], $creds['secret'], '', now()->subSeconds(301)->timestamp))
        ->assertStatus(401)
        ->assertJsonPath('error', 'timestamp_expired');

    // Nonce replay -> 401
    $nonce = 'replay-nonce-'.Str::random(10);
    $this->get('/api/v1/pos/health', posHeaders($creds['token'], $creds['secret'], '', now()->timestamp, $nonce))
        ->assertOk();
    $this->get('/api/v1/pos/health', posHeaders($creds['token'], $creds['secret'], '', now()->timestamp, $nonce))
        ->assertStatus(401)
        ->assertJsonPath('error', 'replay_detected');

    // Disallowed IP -> 403
    $settings->allowed_ips = ['198.51.100.7'];
    $settings->save();
    $this->get('/api/v1/pos/health', posHeaders($creds['token'], $creds['secret']))
        ->assertStatus(403)
        ->assertJsonPath('error', 'ip_not_allowed');

    // Clear IP allowlist and verify JSON > 256KB -> 413
    $settings->allowed_ips = [];
    $settings->save();
    $oversizedRaw = json_encode(['pad' => str_repeat('a', 270000)], JSON_THROW_ON_ERROR);
    $this->call('POST', '/api/v1/pos/categories-upsert', [], [], [], [
        'HTTP_AUTHORIZATION' => 'Bearer '.$creds['token'],
        'HTTP_X_POS_TIMESTAMP' => (string) now()->timestamp,
        'HTTP_X_POS_NONCE' => Str::random(20),
        'HTTP_X_POS_SIGNATURE' => 'deadbeef',
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
    ], $oversizedRaw)->assertStatus(413);
});

it('handles echo suppression, fields_mask, stock protection, cost_price secrecy, idempotency keys, and catalog-ack', function (): void {
    $creds = setupEnabledPosSync();
    $catUuid = (string) Str::uuid();
    $prodUuid = (string) Str::uuid();
    $secretCost = 481234; // 4812.34 EGP

    // 1. Upsert category from POS with idempotency key (passed per-request, never sticky)
    $catPayload = [
        'client_id' => 'pos-main-01',
        'categories' => [[
            'sync_uuid' => $catUuid,
            'slug' => 'pos-laptops',
            'name_ar' => 'لابتوبات',
            'name_en' => 'Laptops',
            'placeholder_icon' => 'laptop',
            'sort_order' => 10,
            'is_active' => true,
            'base_version' => 0,
            'version' => 1,
            'deleted_at' => null,
        ]],
    ];
    $catRaw = json_encode($catPayload, JSON_THROW_ON_ERROR);

    $res1 = $this->postJson(
        '/api/v1/pos/categories-upsert',
        $catPayload,
        posHeaders($creds['token'], $creds['secret'], $catRaw, idempotencyKey: 'idem-cat-1'),
    )
        ->assertOk()
        ->assertJsonPath('results.0.status', 'accepted')
        ->assertJsonPath('results.0.server_version', 1);

    // Retry with same idempotency key & fresh nonce -> replayed 200 without duplicating writes
    $this->postJson(
        '/api/v1/pos/categories-upsert',
        $catPayload,
        posHeaders($creds['token'], $creds['secret'], $catRaw, idempotencyKey: 'idem-cat-1'),
    )
        ->assertOk()
        ->assertHeader('X-Idempotency-Replayed', 'true')
        ->assertJsonPath('results.0.sync_uuid', $res1->json('results.0.sync_uuid'));

    // 2. Echo suppression: POS-origin category does NOT appear with include_pos_origin=0
    $this->get('/api/v1/pos/categories-changes?include_pos_origin=0', posHeaders($creds['token'], $creds['secret']))
        ->assertOk()
        ->assertJsonCount(0, 'items');

    // Appears with include_pos_origin=1 (Bootstrap)
    $this->get('/api/v1/pos/categories-changes?include_pos_origin=1', posHeaders($creds['token'], $creds['secret']))
        ->assertOk()
        ->assertJsonPath('items.0.sync_uuid', $catUuid)
        ->assertJsonPath('items.0.origin', 'pos');

    // 3. Upsert product from POS (passing stock_quantity intentionally to verify it is ignored)
    $prodPayload = [
        'client_id' => 'pos-main-01',
        'products' => [[
            'sync_uuid' => $prodUuid,
            'barcode' => '6223001234567',
            'sku' => 'MBP-M2-16',
            'category_sync_uuid' => $catUuid,
            'brand' => 'Apple',
            'model' => 'MacBook Pro 14 M2',
            'name_ar' => 'ماك بوك برو M2',
            'name_en' => 'MacBook Pro M2',
            'short_description_ar' => 'وصف مختصر',
            'short_description_en' => 'Short description',
            'description_ar' => 'وصف تفصيلي',
            'description_en' => 'Full description',
            'sale_price' => 5499000,
            'compare_at_price' => 5899000,
            'cost_price' => $secretCost,
            'stock_quantity' => 999, // MUST be ignored!
            'min_stock' => 3,
            'specs' => [
                'ar' => [['label' => 'الرام', 'value' => '16 جيجا']],
                'en' => [['label' => 'RAM', 'value' => '16 GB']],
            ],
            'warranty_months' => 12,
            'is_published' => true,
            'is_featured' => true,
            'sort_order' => 5,
            'placeholder_icon' => 'laptop',
            'base_version' => 0,
            'version' => 1,
            'deleted_at' => null,
        ]],
    ];
    $prodRaw = json_encode($prodPayload, JSON_THROW_ON_ERROR);

    $this->postJson(
        '/api/v1/pos/products-upsert',
        $prodPayload,
        posHeaders($creds['token'], $creds['secret'], $prodRaw),
    )
        ->assertOk()
        ->assertJsonPath('results.0.status', 'accepted')
        ->assertJsonPath('results.0.server_version', 1);

    $product = Product::query()->where('sync_uuid', $prodUuid)->firstOrFail();
    expect($product->stock_quantity)->toBe(0)
        ->and($product->cost_price)->toBe($secretCost)
        ->and($product->sale_price)->toBe(5499000)
        ->and($product->last_origin)->toBe('pos');

    // 4. Verify cost_price is NEVER exposed on public storefront pages or JSON-LD
    foreach (['/shop', '/shop/'.$product->slug, '/en/shop/'.$product->slug] as $path) {
        $this->get($path)
            ->assertOk()
            ->assertDontSee('cost_price', false)
            ->assertDontSee('481234', false)
            ->assertDontSee('4,812.34', false)
            ->assertDontSee('4812.34', false);
    }

    // 5. Partial update respecting fields_mask (prices only -> preserves name, description, specs)
    $partialPayload = [
        'client_id' => 'pos-main-01',
        'products' => [[
            'sync_uuid' => $prodUuid,
            'name_ar' => 'يجب ألا يتغير',
            'sale_price' => 5399000,
            'fields_mask' => ['prices'],
            'base_version' => 1,
            'version' => 2,
        ]],
    ];
    $partialRaw = json_encode($partialPayload, JSON_THROW_ON_ERROR);

    $this->postJson(
        '/api/v1/pos/products-upsert',
        $partialPayload,
        posHeaders($creds['token'], $creds['secret'], $partialRaw),
    )
        ->assertOk()
        ->assertJsonPath('results.0.status', 'accepted')
        ->assertJsonPath('results.0.server_version', 2);

    $product->refresh();
    expect($product->sale_price)->toBe(5399000)
        ->and($product->getTranslation('name', 'ar', false))->toBe('ماك بوك برو M2')
        ->and($product->getTranslation('description', 'ar', false))->toBe('وصف تفصيلي');

    // 6. Stock snapshot accepts optional sync_uuid and does NOT bump catalog version/origin
    $snapPayload = ['items' => [['sync_uuid' => $prodUuid, 'quantity' => 7]]];
    $snapRaw = json_encode($snapPayload, JSON_THROW_ON_ERROR);
    $this->postJson(
        '/api/v1/pos/stock-snapshot',
        $snapPayload,
        posHeaders($creds['token'], $creds['secret'], $snapRaw),
    )
        ->assertOk()
        ->assertJsonPath('updated', 1);

    $product->refresh();
    expect($product->stock_quantity)->toBe(7)
        ->and($product->version)->toBe(2)
        ->and($product->last_origin)->toBe('pos');

    // 7. Website edit bumps version, switches origin to 'website', and appears in changes?include_pos_origin=0
    $product->update(['sale_price' => 5550000]);
    $product->refresh();
    expect($product->version)->toBe(3)
        ->and($product->last_origin)->toBe('website');

    $changesRes = $this->get('/api/v1/pos/products-changes?include_pos_origin=0', posHeaders($creds['token'], $creds['secret']))
        ->assertOk()
        ->assertJsonCount(1, 'items')
        ->assertJsonPath('items.0.sync_uuid', $prodUuid)
        ->assertJsonPath('items.0.origin', 'website')
        ->assertJsonPath('items.0.cost_price', $secretCost)
        ->assertJsonPath('items.0.sale_price', 5550000);

    $eventId = (string) $changesRes->json('items.0.event_id');
    $cursor = (string) $changesRes->json('next_cursor');

    // 8. catalog-ack persists cursors
    $ackPayload = [
        'client_id' => 'pos-main-01',
        'categories' => ['cursor' => 'cat-cur-1', 'event_ids' => ['cat-evt-1']],
        'products' => ['cursor' => $cursor, 'event_ids' => [$eventId]],
    ];
    $ackRaw = json_encode($ackPayload, JSON_THROW_ON_ERROR);

    $this->postJson(
        '/api/v1/pos/catalog-ack',
        $ackPayload,
        posHeaders($creds['token'], $creds['secret'], $ackRaw),
    )
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('acked_categories', 1)
        ->assertJsonPath('acked_products', 1);

    $clientRow = PosSyncClient::query()->where('client_id', 'pos-main-01')->firstOrFail();
    expect($clientRow->last_products_cursor)->toBe($cursor);
});

it('updates the same product when barcode changes by sync_uuid, returns conflict snapshots for products and categories, and soft-deletes ordered items safely', function (): void {
    $creds = setupEnabledPosSync();

    $category = ProductCategory::query()->create([
        'slug' => 'pos-cameras',
        'name' => ['ar' => 'كاميرات', 'en' => 'Cameras'],
        'is_active' => true,
    ]);
    $catUuid = (string) $category->sync_uuid;

    // 0. Website edits category -> version becomes 2, stale POS upsert returns conflict + server_snapshot
    $category->update(['sort_order' => 5]);
    expect($category->fresh()->version)->toBe(2);

    $staleCatPayload = [
        'client_id' => 'pos-main-01',
        'categories' => [[
            'sync_uuid' => $catUuid,
            'name_ar' => 'تعديل قديم متعارض',
            'base_version' => 1,
            'version' => 2,
        ]],
    ];
    $staleCatRaw = json_encode($staleCatPayload, JSON_THROW_ON_ERROR);

    $this->postJson(
        '/api/v1/pos/categories-upsert',
        $staleCatPayload,
        posHeaders($creds['token'], $creds['secret'], $staleCatRaw),
    )
        ->assertOk()
        ->assertJsonPath('results.0.status', 'conflict')
        ->assertJsonPath('results.0.reason', 'version_mismatch')
        ->assertJsonPath('results.0.server_version', 2)
        ->assertJsonPath('results.0.server_snapshot.sort_order', 5)
        ->assertJsonPath('results.0.server_snapshot.name_ar', 'كاميرات');

    expect($category->fresh()->getTranslation('name', 'ar', false))->toBe('كاميرات');

    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'pos-cam-1',
        'barcode' => 'OLD-BC-111',
        'sku' => 'OLD-SKU-1',
        'name' => ['ar' => 'كاميرا قديمة', 'en' => 'Old Camera'],
        'sale_price' => 100000,
        'stock_quantity' => 5,
        'is_published' => true,
    ]);
    $prodUuid = (string) $product->sync_uuid;

    // Link product to an existing customer order so hard delete MUST never occur
    $order = Order::query()->create([
        'reference' => 'TQ-POS999',
        'customer_name' => 'مشتري سري',
        'customer_phone' => '01012345678',
        'customer_email' => 'buyer@example.com',
        'delivery_address' => 'طهطا - عنوان خاص',
        'fulfilment' => FulfilmentMethod::Pickup,
        'status' => OrderStatus::New,
        'subtotal' => 100000,
        'delivery_fee' => 0,
        'total' => 100000,
        'locale' => 'ar',
    ]);
    $order->items()->create([
        'product_id' => $product->id,
        'product_name' => 'كاميرا قديمة',
        'product_slug' => $product->slug,
        'quantity' => 1,
        'unit_price' => 100000,
        'line_total' => 100000,
    ]);

    // 1. Website edits product -> version becomes 2, last_origin = 'website'
    $product->update(['sale_price' => 125000]);
    expect($product->fresh()->version)->toBe(2);

    // 2. POS sends stale base_version=1 -> returns conflict with full server_snapshot (DB unchanged)
    $stalePayload = [
        'client_id' => 'pos-main-01',
        'products' => [[
            'sync_uuid' => $prodUuid,
            'barcode' => 'NEW-BC-222',
            'sale_price' => 110000,
            'base_version' => 1,
            'version' => 2,
        ]],
    ];
    $staleRaw = json_encode($stalePayload, JSON_THROW_ON_ERROR);

    $this->postJson(
        '/api/v1/pos/products-upsert',
        $stalePayload,
        posHeaders($creds['token'], $creds['secret'], $staleRaw),
    )
        ->assertOk()
        ->assertJsonPath('results.0.status', 'conflict')
        ->assertJsonPath('results.0.reason', 'version_mismatch')
        ->assertJsonPath('results.0.server_version', 2)
        ->assertJsonPath('results.0.server_snapshot.sale_price', 125000);

    expect($product->fresh()->barcode)->toBe('OLD-BC-111')
        ->and($product->fresh()->sale_price)->toBe(125000);

    // 3. POS sends fresh base_version=2 changing barcode, sku, and name -> updates SAME row (no duplicate)
    $renamePayload = [
        'client_id' => 'pos-main-01',
        'products' => [[
            'sync_uuid' => $prodUuid,
            'barcode' => 'NEW-BC-222',
            'sku' => 'NEW-SKU-2',
            'name_ar' => 'كاميرا محدّثة',
            'name_en' => 'Updated Camera',
            'base_version' => 2,
            'version' => 3,
        ]],
    ];
    $renameRaw = json_encode($renamePayload, JSON_THROW_ON_ERROR);

    $this->postJson(
        '/api/v1/pos/products-upsert',
        $renamePayload,
        posHeaders($creds['token'], $creds['secret'], $renameRaw),
    )
        ->assertOk()
        ->assertJsonPath('results.0.status', 'accepted')
        ->assertJsonPath('results.0.server_version', 3);

    expect(Product::withTrashed()->count())->toBe(1);
    $product->refresh();
    expect($product->barcode)->toBe('NEW-BC-222')
        ->and($product->sku)->toBe('NEW-SKU-2')
        ->and($product->getTranslation('name', 'ar', false))->toBe('كاميرا محدّثة');

    // 4. Soft-delete ordered product & category via website (or POS) -> succeeds, hides publicly, preserves order history
    $product->delete();
    $category->delete();

    expect(Product::query()->whereKey($product->id)->exists())->toBeFalse()
        ->and(Product::withTrashed()->whereKey($product->id)->first()?->deleted_at)->not->toBeNull()
        ->and(Product::withTrashed()->whereKey($product->id)->first()?->is_published)->toBeFalse()
        ->and(ProductCategory::withTrashed()->whereKey($category->id)->first()?->deleted_at)->not->toBeNull()
        ->and(ProductCategory::withTrashed()->whereKey($category->id)->first()?->is_active)->toBeFalse();

    // Force delete MUST be blocked because order history exists
    expect($product->fresh()->forceDelete())->toBeFalse()
        ->and($category->fresh()->forceDelete())->toBeFalse();

    // Public page returns 404
    $this->get('/shop/'.$product->slug)->assertNotFound();

    // Historical order + pending-web-deductions still resolve barcode with ZERO customer PII
    $pendingRes = $this->get('/api/v1/pos/pending-web-deductions', posHeaders($creds['token'], $creds['secret']))
        ->assertOk()
        ->assertJsonPath('orders.0.order_reference', 'TQ-POS999')
        ->assertJsonPath('orders.0.items.0.barcode', 'NEW-BC-222');

    expect($pendingRes->getContent())
        ->not->toContain('مشتري سري')
        ->not->toContain('01012345678')
        ->not->toContain('buyer@example.com')
        ->not->toContain('طهطا - عنوان خاص');

    // Soft-deleted records sync out via *-changes with deleted_at
    $this->get('/api/v1/pos/products-changes?include_pos_origin=0', posHeaders($creds['token'], $creds['secret']))
        ->assertOk()
        ->assertJsonPath('items.0.sync_uuid', $prodUuid)
        ->assertJsonPath('items.0.is_published', false);
    $this->get('/api/v1/pos/categories-changes?include_pos_origin=0', posHeaders($creds['token'], $creds['secret']))
        ->assertOk()
        ->assertJsonPath('items.0.sync_uuid', $catUuid)
        ->assertJsonPath('items.0.is_active', false);
});

it('converts uploaded images to WebP, stores source_sha256 + stored_sha256, deduplicates via media/check, serves 304, rejects SVG/HTML/GIF/oversized, tracks website media edits, and deletes cleanly', function (): void {
    Storage::fake('public');
    $creds = setupEnabledPosSync();

    $category = ProductCategory::query()->create([
        'slug' => 'media-cat',
        'name' => ['ar' => 'إكسسوارات', 'en' => 'Accessories'],
        'is_active' => true,
    ]);
    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'media-prod',
        'barcode' => 'MEDIA-001',
        'name' => ['ar' => 'ماوس جيمنج', 'en' => 'Gaming Mouse'],
        'sale_price' => 45000,
        'stock_quantity' => 10,
        'is_published' => true,
    ]);
    $prodUuid = (string) $product->sync_uuid;
    $mediaUuid = (string) Str::uuid();

    // 1. Reject SVG, HTML, and GIF with 422 (Magic Bytes check)
    $rejectedSamples = [
        ['evil.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
        ['evil.html', '<!DOCTYPE html><html><body><script>alert(1)</script></body></html>'],
        ['anim.gif', "GIF89a\x01\x00\x01\x00\x80\x00\x00\x00\x00\x00\xFF\xFF\xFF!\xF9\x04\x01\x00\x00\x00\x00,\x00\x00\x00\x00\x01\x00\x01\x00\x00\x02\x02D\x01\x00;"],
    ];

    foreach ($rejectedSamples as [$filename, $content]) {
        $sha = hash('sha256', $content);
        $file = UploadedFile::fake()->createWithContent($filename, $content);

        $this->post(
            '/api/v1/pos/media/upload',
            [
                'entity_type' => 'product',
                'entity_sync_uuid' => $prodUuid,
                'media_uuid' => $mediaUuid,
                'role' => 'cover',
                'sort_order' => '0',
                'file' => $file,
            ],
            posMediaUploadHeaders($creds['token'], $creds['secret'], $sha, 'product', $prodUuid, 'cover', '0'),
        )->assertStatus(422);
    }

    // 2. Reject wrong X-Pos-Content-Sha256 with 401
    $pngBytes = makeRealPngBytes(80, 60);
    $sourceSha = hash('sha256', $pngBytes);
    $pngFile = UploadedFile::fake()->createWithContent('mouse.png', $pngBytes);

    $this->post(
        '/api/v1/pos/media/upload',
        [
            'entity_type' => 'product',
            'entity_sync_uuid' => $prodUuid,
            'media_uuid' => $mediaUuid,
            'role' => 'cover',
            'sort_order' => '0',
            'file' => $pngFile,
        ],
        posMediaUploadHeaders($creds['token'], $creds['secret'], str_repeat('0', 64), 'product', $prodUuid, 'cover', '0'),
    )->assertStatus(401)
        ->assertJsonPath('error', 'content_hash_mismatch');

    // 3. Reject oversized file (> 5 MB) with 413
    $bigFile = UploadedFile::fake()->create('huge.png', 5200, 'image/png');
    $bigSha = hash_file('sha256', (string) $bigFile->getRealPath());
    $this->post(
        '/api/v1/pos/media/upload',
        [
            'entity_type' => 'product',
            'entity_sync_uuid' => $prodUuid,
            'media_uuid' => $mediaUuid,
            'role' => 'cover',
            'sort_order' => '0',
            'file' => $bigFile,
        ],
        posMediaUploadHeaders($creds['token'], $creds['secret'], (string) $bigSha, 'product', $prodUuid, 'cover', '0'),
    )->assertStatus(413);

    // 4. Valid PNG upload -> converted to WebP with BOTH source_sha256 and stored_sha256
    $validFile = UploadedFile::fake()->createWithContent('mouse.png', $pngBytes);
    $uploadRes = $this->post(
        '/api/v1/pos/media/upload',
        [
            'entity_type' => 'product',
            'entity_sync_uuid' => $prodUuid,
            'media_uuid' => $mediaUuid,
            'role' => 'cover',
            'sort_order' => '0',
            'file' => $validFile,
        ],
        posMediaUploadHeaders($creds['token'], $creds['secret'], $sourceSha, 'product', $prodUuid, 'cover', '0'),
    )->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('mime_type', 'image/webp')
        ->assertJsonPath('source_sha256', $sourceSha)
        ->assertJsonPath('deduplicated', false);

    $mediaId = (string) $uploadRes->json('media_id');
    $storedSha = (string) $uploadRes->json('stored_sha256');
    expect($storedSha)->toHaveLength(64)
        ->and($storedSha)->not->toBe($sourceSha);

    // 5. Re-uploading the exact same image returns deduplicated: true
    $dupFile = UploadedFile::fake()->createWithContent('mouse-dup.png', $pngBytes);
    $this->post(
        '/api/v1/pos/media/upload',
        [
            'entity_type' => 'product',
            'entity_sync_uuid' => $prodUuid,
            'media_uuid' => $mediaUuid,
            'role' => 'cover',
            'sort_order' => '0',
            'file' => $dupFile,
        ],
        posMediaUploadHeaders($creds['token'], $creds['secret'], $sourceSha, 'product', $prodUuid, 'cover', '0'),
    )->assertOk()
        ->assertJsonPath('deduplicated', true)
        ->assertJsonPath('media_id', $mediaId);

    // 6. media/check recognizes BOTH source_sha256 AND stored_sha256 as existing
    $missingHash = str_repeat('a', 64);
    $checkPayload = ['hashes' => [$sourceSha, $storedSha, $missingHash]];
    $checkRaw = json_encode($checkPayload, JSON_THROW_ON_ERROR);

    $this->postJson(
        '/api/v1/pos/media/check',
        $checkPayload,
        posHeaders($creds['token'], $creds['secret'], $checkRaw),
    )
        ->assertOk()
        ->assertJsonPath("existing.{$sourceSha}.media_id", $mediaId)
        ->assertJsonPath("existing.{$storedSha}.media_id", $mediaId)
        ->assertJsonPath('missing.0', $missingHash);

    // 7. Download returns WebP bytes + both SHA-256 headers
    $this->get('/api/v1/pos/media/'.$mediaId, posHeaders($creds['token'], $creds['secret']))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/webp')
        ->assertHeader('X-Media-Sha256', $storedSha)
        ->assertHeader('X-Media-Source-Sha256', $sourceSha);

    // 8. If-None-Match matching stored_sha256 OR source_sha256 returns 304 Not Modified
    $headersStored = posHeaders($creds['token'], $creds['secret']);
    $headersStored['If-None-Match'] = '"'.$storedSha.'"';
    $this->get('/api/v1/pos/media/'.$mediaId, $headersStored)->assertStatus(304);

    $headersSource = posHeaders($creds['token'], $creds['secret']);
    $headersSource['If-None-Match'] = $sourceSha;
    $this->get('/api/v1/pos/media/'.$mediaId, $headersSource)->assertStatus(304);

    // 9. DELETE removes media cleanly; subsequent GET & DELETE return 404
    $this->delete('/api/v1/pos/media/'.$mediaId, [], posHeaders($creds['token'], $creds['secret']))
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('deleted_media_id', $mediaId);

    $this->get('/api/v1/pos/media/'.$mediaId, posHeaders($creds['token'], $creds['secret']))
        ->assertNotFound();
    $this->delete('/api/v1/pos/media/'.$mediaId, [], posHeaders($creds['token'], $creds['secret']))
        ->assertNotFound();

    expect(PosMediaAsset::query()->where('media_id', $mediaId)->exists())->toBeFalse();

    // 10. Website/Filament media attachment auto-creates PosMediaAsset and bumps version + last_origin = 'website'
    $product->forceFill(['last_origin' => 'pos', 'version' => 4])->saveQuietly();
    $webPngPath = tempnam(sys_get_temp_dir(), 'tqweb_').'.png';
    file_put_contents($webPngPath, makeRealPngBytes(40, 40));
    try {
        $spatieMedia = $product->addMedia($webPngPath)
            ->usingFileName('filament-upload.png')
            ->toMediaCollection('images', 'public');

        $product->refresh();
        $trackedAsset = PosMediaAsset::query()->where('spatie_media_id', $spatieMedia->id)->first();

        expect($trackedAsset)->not->toBeNull()
            ->and($trackedAsset?->entity_type)->toBe('product')
            ->and($trackedAsset?->role)->toBe('gallery')
            ->and($trackedAsset?->stored_sha256)->toHaveLength(64)
            ->and($product->last_origin)->toBe('website')
            ->and($product->version)->toBeGreaterThanOrEqual(5);
    } finally {
        @unlink($webPngPath);
    }
});
