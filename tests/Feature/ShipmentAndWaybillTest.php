<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\ShipmentService;

it('records shipment tracking with preset or custom carrier, stamps shipped_at once, and renders on public order and admin waybill', function (): void {
    $category = ProductCategory::query()->create([
        'slug' => 'ship-cat',
        'name' => ['ar' => 'أجهزة', 'en' => 'Devices'],
        'is_active' => true,
    ]);
    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'ship-prod',
        'name' => ['ar' => 'راوتر واي فاي', 'en' => 'Wi-Fi Router'],
        'sale_price' => 50000,
        'stock_quantity' => 5,
        'is_published' => true,
    ]);

    $order = Order::query()->create([
        'reference' => 'TQ-SHP123',
        'customer_name' => 'أحمد محمود',
        'customer_phone' => '01022334455',
        'delivery_address' => 'شارع المحطة، طهطا',
        'fulfilment' => FulfilmentMethod::TahtaDelivery,
        'status' => OrderStatus::Preparing,
        'subtotal' => 50000,
        'delivery_fee' => 5000,
        'total' => 55000,
        'locale' => 'ar',
    ]);
    $item = $order->items()->create([
        'product_id' => $product->id,
        'product_name' => 'راوتر واي فاي',
        'product_slug' => $product->slug,
        'quantity' => 1,
        'unit_price' => 50000,
        'line_total' => 50000,
    ]);
    $item->serials()->create([
        'product_id' => $product->id,
        'serial_number' => 'SN-SHIP-001',
        'warranty_months' => 12,
        'warranty_starts_at' => now()->toDateString(),
    ]);

    $service = app(ShipmentService::class);
    $updated = $service->record($order, ShipmentService::OTHER_CARRIER, 'FastExpress', 'FE-998877');
    $firstShippedAt = $updated->shipped_at;

    expect($updated->carrier_name)->toBe('FastExpress')
        ->and($updated->tracking_number)->toBe('FE-998877')
        ->and($firstShippedAt)->not->toBeNull();

    // Updating tracking preserves original shipped_at timestamp.
    $this->travel(2)->days();
    $updatedAgain = $service->record($updated, 'Bosta', null, 'BST-123456');
    expect($updatedAgain->carrier_name)->toBe('Bosta')
        ->and($updatedAgain->tracking_number)->toBe('BST-123456')
        ->and($updatedAgain->shipped_at?->toDateString())->toBe($firstShippedAt?->toDateString());

    // Public verified order view shows shipment info.
    $this->withSession(['store.verified_orders' => [$order->id]])
        ->get('/order/TQ-SHP123')
        ->assertOk()
        ->assertSee('data-testid="shipment-info"', false)
        ->assertSee('Bosta')
        ->assertSee('BST-123456');

    // Waybill permission gate (default-deny for zero-permission user).
    $zeroUser = User::factory()->create(['permissions' => [], 'is_super_admin' => false]);
    $viewer = User::factory()->create([
        'permissions' => [AdminPermission::OrdersView->value],
        'is_super_admin' => false,
    ]);

    $this->actingAs($zeroUser)
        ->get('/admin/orders/'.$order->id.'/waybill')
        ->assertForbidden();

    $waybill = $this->actingAs($viewer)
        ->get('/admin/orders/'.$order->id.'/waybill')
        ->assertOk();
    expect($waybill->headers->get('Cache-Control'))->toContain('no-store')
        ->and($waybill->headers->get('X-Robots-Tag'))->toContain('noindex');
    $waybill->assertSee('TQ-SHP123')
        ->assertSee('Bosta')
        ->assertSee('BST-123456')
        ->assertSee('SN-SHIP-001')
        ->assertSee('550.00');

    // A4 format toggle works cleanly.
    $this->actingAs($viewer)
        ->get('/admin/orders/'.$order->id.'/waybill?format=a4')
        ->assertOk()
        ->assertSee('size: A4', false);
});
