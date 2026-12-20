<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Enums\FulfilmentMethod;
use App\Models\Product;
use App\Models\ProductBundle;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderPlacementService;
use App\Services\StoreOutOfStockException;

it('computes effective bundle stock, allocates exact piasters across components, prevents overlapping oversell, and restores stock once on cancel', function (): void {
    $category = ProductCategory::query()->create([
        'slug' => 'bundles-cat',
        'name' => ['ar' => 'باقات', 'en' => 'Bundles'],
        'is_active' => true,
    ]);

    $cam = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'bundle-cam',
        'name' => ['ar' => 'كاميرا', 'en' => 'Camera'],
        'sale_price' => 30000, // 300.00 EGP
        'cost_price' => 20000,
        'stock_quantity' => 5,
        'is_published' => true,
    ]);

    $dvr = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'bundle-dvr',
        'name' => ['ar' => 'جهاز DVR', 'en' => 'DVR'],
        'sale_price' => 100000, // 1000.00 EGP
        'cost_price' => 70000,
        'stock_quantity' => 2,
        'is_published' => true,
    ]);

    // Odd piaster price (99999) forces rounding remainder onto the last item
    $bundle = ProductBundle::query()->create([
        'slug' => 'starter-cctv-kit',
        'name' => ['ar' => 'باقة المراقبة الأساسية', 'en' => 'Starter CCTV Kit'],
        'bundle_price' => 99999,
        'is_published' => true,
    ]);

    $bundle->items()->create(['product_id' => $cam->id, 'quantity' => 2]); // 5 / 2 = 2 sets
    $bundle->items()->create(['product_id' => $dvr->id, 'quantity' => 1]); // 2 / 1 = 2 sets

    expect($bundle->fresh('items.product')->effectiveStock())->toBe(2)
        ->and($bundle->fresh('items.product')->componentsTotal())->toBe(160000)
        ->and($bundle->fresh('items.product')->savingsAmount())->toBe(60001);

    // Public pages load cleanly
    $this->get('/bundles')->assertOk()->assertSee('باقة المراقبة الأساسية');
    $this->get('/bundles/starter-cctv-kit')->assertOk()->assertSee('999.99');

    // Add bundle to cart and verify CartService total/count
    $this->post('/bundles/starter-cctv-kit/add-to-cart', ['quantity' => 1])
        ->assertRedirect('/cart');

    $cart = app(CartService::class);
    expect($cart->count())->toBe(1)
        ->and($cart->subtotal())->toBe(99999);

    $service = app(OrderPlacementService::class);

    // Overlapping single + bundle exceeding stock (2 single cam + 2 bundles * 2 cam = 6 > 5) must fail atomically!
    expect(fn () => $service->place([
        'name' => 'Test Buyer',
        'phone' => '01000000001',
        'fulfilment' => FulfilmentMethod::Pickup,
        'locale' => 'ar',
    ], [$cam->id => 2], [$bundle->id => 2]))->toThrow(StoreOutOfStockException::class);

    expect($cam->fresh()->stock_quantity)->toBe(5)
        ->and($dvr->fresh()->stock_quantity)->toBe(2);

    // Place valid order: 1 single camera + 1 bundle (uses 3 cams, 1 DVR)
    $order = $service->place([
        'name' => 'Valid Buyer',
        'phone' => '01000000002',
        'fulfilment' => FulfilmentMethod::Pickup,
        'locale' => 'ar',
    ], [$cam->id => 1], [$bundle->id => 1]);

    expect($cam->fresh()->stock_quantity)->toBe(2)
        ->and($dvr->fresh()->stock_quantity)->toBe(1)
        ->and($order->subtotal)->toBe(30000 + 99999);

    $bundleOrderItems = $order->items()->where('product_bundle_id', $bundle->id)->get();
    expect($bundleOrderItems)->toHaveCount(2)
        ->and((int) $bundleOrderItems->sum('line_total'))->toBe(99999);

    // Cancelling twice restores stock EXACTLY ONCE
    $service->cancel($order);
    $service->cancel($order->fresh());

    expect($cam->fresh()->stock_quantity)->toBe(5)
        ->and($dvr->fresh()->stock_quantity)->toBe(2);
});

it('enforces default-deny policy on ProductBundle', function (): void {
    $zeroUser = User::factory()->create(['permissions' => [], 'is_super_admin' => false]);
    $editor = User::factory()->create([
        'permissions' => [AdminPermission::ProductBundlesView->value, AdminPermission::ProductBundlesCreate->value],
        'is_super_admin' => false,
    ]);

    $bundle = ProductBundle::query()->create([
        'slug' => 'policy-bundle',
        'name' => ['ar' => 'باقة اختبار', 'en' => 'Policy Bundle'],
        'bundle_price' => 10000,
        'is_published' => true,
    ]);

    expect($zeroUser->can('viewAny', ProductBundle::class))->toBeFalse()
        ->and($zeroUser->can('create', ProductBundle::class))->toBeFalse()
        ->and($editor->can('viewAny', ProductBundle::class))->toBeTrue()
        ->and($editor->can('create', ProductBundle::class))->toBeTrue()
        ->and($editor->can('delete', $bundle))->toBeFalse();
});
