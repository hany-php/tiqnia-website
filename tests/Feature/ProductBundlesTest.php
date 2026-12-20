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
    // 1 bundle contains 2 cameras + 1 DVR = 3 real pieces.
    expect($cart->count())->toBe(3)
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

it('shows all component product images in bundle gallery and card collage and renders per-component stock hints', function (): void {
    $category = ProductCategory::query()->create([
        'slug' => 'gallery-bundle-cat',
        'name' => ['ar' => 'إكسسوارات', 'en' => 'Accessories'],
        'is_active' => true,
    ]);

    $p1 = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'gallery-charger',
        'name' => ['ar' => 'شاحن سريع', 'en' => 'Fast Charger'],
        'sale_price' => 19000,
        'stock_quantity' => 5,
        'is_published' => true,
    ]);
    $p2 = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'gallery-cable',
        'name' => ['ar' => 'كابل أصلي', 'en' => 'Original Cable'],
        'sale_price' => 9000,
        'stock_quantity' => 10,
        'is_published' => true,
    ]);

    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', true);
    $p1->addMediaFromString((string) $png)->usingFileName('charger-one.png')->toMediaCollection('cover');
    $p2->addMediaFromString((string) $png)->usingFileName('cable-two.png')->toMediaCollection('cover');

    $bundle = ProductBundle::query()->create([
        'slug' => 'duo-power-kit',
        'name' => ['ar' => 'باقة الشحن الكاملة', 'en' => 'Duo Power Kit'],
        'bundle_price' => 25000,
        'is_published' => true,
    ]);
    $bundle->items()->create(['product_id' => $p1->id, 'quantity' => 1]);
    $bundle->items()->create(['product_id' => $p2->id, 'quantity' => 1]);

    $loaded = $bundle->fresh('items.product.media');
    expect($loaded->galleryImages('ar'))->toHaveCount(2)
        ->and($loaded->cardImages('ar')['images'])->toHaveCount(2)
        ->and($loaded->cardImages('ar')['isCustomCover'])->toBeFalse()
        ->and($loaded->effectiveStock())->toBe(5);

    $this->get('/bundles/duo-power-kit')
        ->assertOk()
        ->assertSee('data-product-gallery', false)
        ->assertSee('charger-one')
        ->assertSee('cable-two')
        ->assertSee('data-gallery-thumb="0"', false)
        ->assertSee('data-gallery-thumb="1"', false)
        ->assertSee(__('ui.bundle_component_stock', ['stock' => 5, 'sets' => 5]))
        ->assertSee(__('ui.bundle_component_stock', ['stock' => 10, 'sets' => 10]));

    $this->get('/bundles')
        ->assertOk()
        ->assertSee('charger-one')
        ->assertSee('cable-two');

    // Cart and Checkout show included components, original price, discounted bundle price, real piece count, and savings.
    $this->post('/bundles/duo-power-kit/add-to-cart', ['quantity' => 1])
        ->assertRedirect('/cart');

    expect(app(CartService::class)->count())->toBe(2);

    $this->get('/cart')
        ->assertOk()
        ->assertSee('شاحن سريع')
        ->assertSee('كابل أصلي')
        ->assertSee('280.00')
        ->assertSee('250.00')
        ->assertSee('30.00')
        ->assertSee(__('ui.store_cart_items_badge', ['count' => 2]))
        ->assertSee(__('ui.bundle_cart_total_savings'));

    $this->get('/checkout')
        ->assertOk()
        ->assertSee('شاحن سريع')
        ->assertSee('كابل أصلي')
        ->assertSee('280.00')
        ->assertSee('250.00')
        ->assertSee('30.00');
});
