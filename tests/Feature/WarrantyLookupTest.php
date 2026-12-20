<?php

declare(strict_types=1);

use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItemSerial;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\WarrantyLookupService;
use Illuminate\Support\Carbon;
use Spatie\Honeypot\ProtectAgainstSpam;

it('returns masked warranty status without leaking PII on serial lookup and validates phone on order lookup', function (): void {
    $category = ProductCategory::query()->create([
        'slug' => 'warranty-cat',
        'name' => ['ar' => 'أجهزة', 'en' => 'Devices'],
        'is_active' => true,
    ]);

    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'dvr-warranty',
        'name' => ['ar' => 'جهاز تسجيل NVR', 'en' => 'NVR Recorder'],
        'sale_price' => 250000,
        'warranty_months' => 12,
        'stock_quantity' => 5,
        'is_published' => true,
    ]);

    $order = Order::query()->create([
        'reference' => 'TQ-WRN789',
        'customer_name' => 'Secret Customer Full Name',
        'customer_phone' => '01098765432',
        'customer_email' => 'secret-pii@example.com',
        'delivery_address' => 'Private Street 99 Tahta',
        'fulfilment' => FulfilmentMethod::TahtaDelivery,
        'status' => OrderStatus::Delivered,
        'subtotal' => 250000,
        'delivery_fee' => 0,
        'total' => 250000,
        'locale' => 'ar',
    ]);

    $orderItem = $order->items()->create([
        'product_id' => $product->id,
        'product_name' => 'جهاز تسجيل NVR',
        'product_slug' => $product->slug,
        'quantity' => 1,
        'unit_price' => 250000,
        'line_total' => 250000,
    ]);

    OrderItemSerial::query()->create([
        'order_item_id' => $orderItem->id,
        'product_id' => $product->id,
        'serial_number' => 'sn-2026-abc123',
        'warranty_months' => 12,
        'warranty_starts_at' => Carbon::today()->subMonth(),
    ]);

    // Serial lookup page has noindex header
    $page = $this->get('/warranty')->assertOk();
    expect($page->headers->get('X-Robots-Tag'))->toContain('noindex');

    // Exact serial lookup (case-insensitive normalization) shows masked order ref & zero PII
    $res = $this->withoutMiddleware(ProtectAgainstSpam::class)
        ->post('/warranty', [
            'mode' => 'serial',
            'serial_number' => 'SN-2026-ABC123',
        ])
        ->assertOk();

    $res->assertSee('TQ-***789')
        ->assertSee('SN-2026-ABC123')
        ->assertSee(__('ui.warranty_status_active'))
        ->assertDontSee('Secret Customer Full Name')
        ->assertDontSee('01098765432')
        ->assertDontSee('secret-pii@example.com')
        ->assertDontSee('Private Street 99 Tahta');

    // Order + WRONG phone returns empty results
    $wrongPhone = $this->withoutMiddleware(ProtectAgainstSpam::class)
        ->post('/warranty', [
            'mode' => 'order',
            'reference' => 'TQ-WRN789',
            'phone' => '01111111111',
        ])
        ->assertOk();

    $wrongPhone->assertSee(__('ui.warranty_no_results'))
        ->assertDontSee('SN-2026-ABC123');

    // Order + RIGHT phone (normalized +20 prefix supported) returns serial
    $rightPhone = $this->withoutMiddleware(ProtectAgainstSpam::class)
        ->post('/warranty', [
            'mode' => 'order',
            'reference' => 'TQ-WRN789',
            'phone' => '+201098765432',
        ])
        ->assertOk();

    $rightPhone->assertSee('SN-2026-ABC123')
        ->assertSee('TQ-***789')
        ->assertDontSee('Secret Customer Full Name');

    // Service mask check
    expect(app(WarrantyLookupService::class)->maskReference('TQ-WRN789'))->toBe('TQ-***789');
});
