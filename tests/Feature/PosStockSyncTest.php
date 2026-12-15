<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Filament\Pages\ManagePosSync;
use App\Models\Order;
use App\Models\PosStockMovement;
use App\Models\PosSyncLog;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\Pos\PosStockSyncService;
use App\Settings\PosSyncSettings;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Livewire\Livewire;

/**
 * Helper to execute an HMAC-SHA256 signed request against /api/v1/pos/*.
 *
 * @param  array<string, mixed>  $payload
 * @return array<string, string>
 */
function signPosHeaders(string $token, string $secret, string $rawBody, ?int $timestamp = null, ?string $nonce = null): array
{
    $ts = (string) ($timestamp ?? now()->timestamp);
    $n = $nonce ?? (string) Str::uuid();
    $sig = hash_hmac('sha256', $ts.'.'.$n.'.'.$rawBody, $secret);

    return [
        'Authorization' => 'Bearer '.$token,
        'X-Pos-Timestamp' => $ts,
        'X-Pos-Nonce' => $n,
        'X-Pos-Signature' => $sig,
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
    ];
}

it('enforces kill switch, Bearer token, HMAC signature, timestamp drift, nonce replay, and IP allowlist on /api/v1/pos/*', function (): void {
    /** @var PosSyncSettings $settings */
    $settings = app(PosSyncSettings::class);
    $creds = app(PosStockSyncService::class)->rotateCredentials();

    $body = json_encode([
        'movements' => [
            ['movement_id' => 'MV-AUTH-1', 'barcode' => 'CAM-100', 'delta' => -1],
        ],
    ], JSON_THROW_ON_ERROR);

    // 1. Kill switch OFF -> 503
    $this->call('POST', '/api/v1/pos/stock-deltas', [], [], [], [
        'HTTP_AUTHORIZATION' => 'Bearer '.$creds['token'],
        'HTTP_X_POS_TIMESTAMP' => (string) now()->timestamp,
        'HTTP_X_POS_NONCE' => (string) Str::uuid(),
        'HTTP_X_POS_SIGNATURE' => 'deadbeef',
        'CONTENT_TYPE' => 'application/json',
    ], $body)->assertStatus(503);

    // Enable sync
    $settings->pos_sync_enabled = true;
    $settings->save();

    // 2. Missing / wrong signature -> 401
    $badHeaders = signPosHeaders($creds['token'], 'wrong-secret', $body);
    $this->withHeaders($badHeaders)
        ->postJson('/api/v1/pos/stock-deltas', json_decode($body, true))
        ->assertStatus(401)
        ->assertJsonPath('error', 'invalid_signature');

    // 3. Expired timestamp (> 300s drift) -> 401
    $expiredHeaders = signPosHeaders($creds['token'], $creds['secret'], $body, now()->subMinutes(10)->timestamp);
    $this->withHeaders($expiredHeaders)
        ->postJson('/api/v1/pos/stock-deltas', json_decode($body, true))
        ->assertStatus(401)
        ->assertJsonPath('error', 'timestamp_expired');

    // 4. Valid request passes (200), then replaying the exact same Nonce is blocked (401)
    $nonce = 'nonce-unique-'.Str::random(8);
    $validHeaders = signPosHeaders($creds['token'], $creds['secret'], $body, now()->timestamp, $nonce);
    $this->withHeaders($validHeaders)
        ->postJson('/api/v1/pos/stock-deltas', json_decode($body, true))
        ->assertOk();

    $this->withHeaders($validHeaders)
        ->postJson('/api/v1/pos/stock-deltas', json_decode($body, true))
        ->assertStatus(401)
        ->assertJsonPath('error', 'replay_detected');

    // 5. Optional IP allowlist rejects non-matching IPs (403)
    $settings->allowed_ips = ['203.0.113.10'];
    $settings->save();

    $ipHeaders = signPosHeaders($creds['token'], $creds['secret'], $body);
    $this->withHeaders($ipHeaders)
        ->postJson('/api/v1/pos/stock-deltas', json_decode($body, true))
        ->assertStatus(403)
        ->assertJsonPath('error', 'ip_not_allowed');
});

it('applies stock deltas idempotently without ever modifying prices, names, or publishing status', function (): void {
    /** @var PosSyncSettings $settings */
    $settings = app(PosSyncSettings::class);
    $creds = app(PosStockSyncService::class)->rotateCredentials();
    $settings->pos_sync_enabled = true;
    $settings->save();

    $category = ProductCategory::query()->create([
        'slug' => 'pos-delta-cat',
        'name' => ['ar' => 'كاميرات', 'en' => 'Cameras'],
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'dahua-cam-pos',
        'barcode' => 'DH-5MP-001',
        'name' => ['ar' => 'كاميرا داهوا 5 ميجا', 'en' => 'Dahua 5MP Camera'],
        'sale_price' => 150000,
        'cost_price' => 110000,
        'stock_quantity' => 10,
        'is_published' => true,
    ]);

    $payload = [
        'movements' => [
            ['movement_id' => 'POS-SALE-9001', 'barcode' => 'DH-5MP-001', 'delta' => -3],
            ['movement_id' => 'POS-PURCHASE-9002', 'barcode' => 'DH-5MP-001', 'delta' => 5],
            ['movement_id' => 'POS-UNKNOWN-9003', 'barcode' => 'UNKNOWN-999', 'delta' => -1],
        ],
    ];
    $raw = json_encode($payload, JSON_THROW_ON_ERROR);

    // First send applies -3 and +5 -> net stock = 12
    $this->withHeaders(signPosHeaders($creds['token'], $creds['secret'], $raw))
        ->postJson('/api/v1/pos/stock-deltas', $payload)
        ->assertOk()
        ->assertJsonPath('applied', 2)
        ->assertJsonPath('duplicate_ignored', 0)
        ->assertJsonPath('unmatched_count', 1)
        ->assertJsonPath('unmatched_barcodes.0', 'UNKNOWN-999');

    $product->refresh();
    expect($product->stock_quantity)->toBe(12)
        ->and($product->sale_price)->toBe(150000)
        ->and($product->cost_price)->toBe(110000)
        ->and($product->is_published)->toBeTrue();

    // Retry the exact same movements -> ignored cleanly (stock stays 12)
    $this->withHeaders(signPosHeaders($creds['token'], $creds['secret'], $raw))
        ->postJson('/api/v1/pos/stock-deltas', $payload)
        ->assertOk()
        ->assertJsonPath('applied', 0)
        ->assertJsonPath('duplicate_ignored', 2);

    expect($product->fresh()->stock_quantity)->toBe(12);
});

it('protects reserved unacknowledged web orders during POS full stock snapshot and exposes zero PII on pending-web-deductions', function (): void {
    /** @var PosSyncSettings $settings */
    $settings = app(PosSyncSettings::class);
    $creds = app(PosStockSyncService::class)->rotateCredentials();
    $settings->pos_sync_enabled = true;
    $settings->save();

    $category = ProductCategory::query()->create([
        'slug' => 'pos-snap-cat',
        'name' => ['ar' => 'هاردات', 'en' => 'Hard Drives'],
        'is_active' => true,
        'sort_order' => 1,
    ]);

    // Shop originally had 5; customer ordered 2 online -> site stock became 3, pos_deducted_at = null
    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'ssd-1tb-pos',
        'barcode' => 'SSD-1TB-NVME',
        'name' => ['ar' => 'هارد SSD 1TB', 'en' => 'SSD 1TB NVMe'],
        'sale_price' => 280000,
        'stock_quantity' => 3,
        'is_published' => true,
    ]);

    $order = Order::query()->create([
        'reference' => 'TQ-WEB999',
        'customer_name' => 'عميل سري جداً',
        'customer_phone' => '01099887766',
        'customer_email' => 'secret@example.com',
        'delivery_address' => 'عنوان منزل خاص',
        'fulfilment' => FulfilmentMethod::TahtaDelivery,
        'status' => OrderStatus::New,
        'subtotal' => 560000,
        'delivery_fee' => 0,
        'total' => 560000,
        'locale' => 'ar',
        'consent_accepted_at' => now(),
    ]);
    $order->items()->create([
        'product_id' => $product->id,
        'product_name' => 'هارد SSD 1TB',
        'product_slug' => $product->slug,
        'quantity' => 2,
        'unit_price' => 280000,
        'line_total' => 560000,
    ]);

    // 1. POS sends shelf snapshot saying it still has 5 units (hasn't deducted TQ-WEB999 yet)
    $snapPayload = [
        'items' => [
            ['barcode' => 'SSD-1TB-NVME', 'quantity' => 5],
        ],
    ];
    $snapRaw = json_encode($snapPayload, JSON_THROW_ON_ERROR);

    $this->withHeaders(signPosHeaders($creds['token'], $creds['secret'], $snapRaw))
        ->postJson('/api/v1/pos/stock-snapshot', $snapPayload)
        ->assertOk();

    // Critical invariant: 5 (POS shelf) - 2 (reserved web order) = 3! Never overwrites back to 5!
    expect($product->fresh()->stock_quantity)->toBe(3);

    // 2. POS pulls pending-web-deductions -> gets TQ-WEB999 barcode & qty ONLY (zero customer PII!)
    $pendingRes = $this->get('/api/v1/pos/pending-web-deductions', signPosHeaders($creds['token'], $creds['secret'], ''))
        ->assertOk()
        ->assertJsonPath('orders.0.order_reference', 'TQ-WEB999')
        ->assertJsonPath('orders.0.items.0.barcode', 'SSD-1TB-NVME')
        ->assertJsonPath('orders.0.items.0.quantity', 2);

    $pendingContent = $pendingRes->getContent();
    expect($pendingContent)->not->toContain('عميل سري جداً')
        ->and($pendingContent)->not->toContain('01099887766')
        ->and($pendingContent)->not->toContain('secret@example.com')
        ->and($pendingContent)->not->toContain('عنوان منزل خاص');

    // 3. POS acknowledges deducting TQ-WEB999 locally -> pos_deducted_at becomes set
    $ackPayload = ['order_references' => ['TQ-WEB999']];
    $ackRaw = json_encode($ackPayload, JSON_THROW_ON_ERROR);

    $this->withHeaders(signPosHeaders($creds['token'], $creds['secret'], $ackRaw))
        ->postJson('/api/v1/pos/ack-web-deductions', $ackPayload)
        ->assertOk()
        ->assertJsonPath('acknowledged_count', 1);

    expect($order->fresh()->pos_deducted_at)->not->toBeNull();

    // 4. POS now sends updated shelf count = 3 -> stays 3 cleanly
    $snap3 = ['items' => [['barcode' => 'SSD-1TB-NVME', 'quantity' => 3]]];
    $snap3Raw = json_encode($snap3, JSON_THROW_ON_ERROR);

    $this->withHeaders(signPosHeaders($creds['token'], $creds['secret'], $snap3Raw))
        ->postJson('/api/v1/pos/stock-snapshot', $snap3)
        ->assertOk();

    expect($product->fresh()->stock_quantity)->toBe(3);
});

it('enforces pos_sync permissions, renders Filament ManagePosSync cleanly in Arabic, and prunes old logs', function (): void {
    $noPerm = User::factory()->create(['is_super_admin' => false, 'is_active' => true, 'permissions' => []]);
    $this->actingAs($noPerm);
    expect(ManagePosSync::canAccess())->toBeFalse();

    $viewer = User::factory()->create([
        'is_super_admin' => false,
        'is_active' => true,
        'permissions' => [AdminPermission::PosSyncView->value],
    ]);
    $this->actingAs($viewer);
    expect(ManagePosSync::canAccess())->toBeTrue();

    $superAdmin = User::factory()->create(['is_super_admin' => true, 'is_active' => true]);
    $this->actingAs($superAdmin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    app()->setLocale('ar');

    Livewire::test(ManagePosSync::class)
        ->assertOk()
        ->call('rotateCredentials')
        ->assertNotSet('revealedToken', null)
        ->assertNotSet('revealedSecret', null)
        ->assertDontSee('ui.admin_')
        ->assertDontSee('ui.pos_');

    // Prune command removes logs > 90 days while retaining recent logs
    PosSyncLog::query()->create([
        'mode' => 'deltas',
        'source_ip_hash' => 'old-hash',
        'status' => 'success',
        'total_items' => 1,
        'updated_count' => 1,
        'unmatched_count' => 0,
        'duration_ms' => 5,
        'created_at' => now()->subDays(120),
    ]);
    PosSyncLog::query()->create([
        'mode' => 'deltas',
        'source_ip_hash' => 'new-hash',
        'status' => 'success',
        'total_items' => 1,
        'updated_count' => 1,
        'unmatched_count' => 0,
        'duration_ms' => 5,
        'created_at' => now()->subDays(5),
    ]);
    PosStockMovement::query()->create([
        'external_movement_id' => 'OLD-MV-1',
        'product_id' => null,
        'barcode' => 'X1',
        'delta' => -1,
        'before_qty' => 2,
        'after_qty' => 1,
        'created_at' => now()->subDays(120),
    ]);

    Artisan::call('pos-sync:prune');

    expect(PosSyncLog::query()->where('source_ip_hash', 'old-hash')->exists())->toBeFalse()
        ->and(PosSyncLog::query()->where('source_ip_hash', 'new-hash')->exists())->toBeTrue()
        ->and(PosStockMovement::query()->where('external_movement_id', 'OLD-MV-1')->exists())->toBeFalse();
});
