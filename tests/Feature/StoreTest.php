<?php

declare(strict_types=1);

use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Filament\Pages\ImportStoreInventory;
use App\Filament\Pages\ManageStoreSettings;
use App\Filament\Resources\OrderResource\Pages\ViewOrder;
use App\Filament\Resources\ProductResource\Pages\ListProducts;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderPlacementService;
use App\Settings\GeneralSettings;
use App\Settings\StoreSettings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Honeypot\EncryptedTime;

// Target path in repo: tests/Feature/StoreTest.php
// Pattern copied from tests/Feature/ContactAndInquiriesTest.php
// (RefreshDatabase via Pest.php, seed(DatabaseSeeder::class), the
// validHoneypotPayload() helper, Storage::fake, Mail::fake).
//
// NOTE: this file is a NEAR-COMPLETE outline. The helpers it uses
// (storeProduct(), validHoneypotPayload(), a product factory) must be
// created at build time — there is no ProductFactory in the repo today.
// DatabaseSeeder contents were not verified; confirm it seeds the
// settings the checkout needs (or seed only what the tests need).

/**
 * @return array<string, mixed>
 */
function storeHoneypotPayload(int $secondsAgo = 5): array
{
    config([
        'honeypot.enabled' => true,
        'honeypot.randomize_name_field_name' => false,
        'honeypot.name_field_name' => 'company_website',
        'honeypot.valid_from_field_name' => 'valid_from',
        'honeypot.amount_of_seconds' => 3,
    ]);

    return [
        'company_website' => '',
        'valid_from' => (string) EncryptedTime::create(now()->subSeconds($secondsAgo)),
    ];
}

// Idempotent: storeProduct() calls this for every product, and slug is
// unique — the first call creates the category, later calls reuse it.
function storeCategory(array $overrides = []): ProductCategory
{
    $attributes = array_merge([
        'slug' => 'cameras',
        'name' => ['ar' => 'كاميرات', 'en' => 'Cameras'],
        'sort_order' => 0,
        'is_active' => true,
    ], $overrides);

    return ProductCategory::query()->firstOrCreate(
        ['slug' => $attributes['slug']],
        $attributes,
    );
}

function storeProduct(array $overrides = []): Product
{
    $category = $overrides['product_category_id'] ?? storeCategory()->id;
    unset($overrides['product_category_id']);

    return Product::query()->create(array_merge([
        'product_category_id' => $category,
        'slug' => 'camera-2mp',
        'barcode' => 'CAM-2MP-001',
        'name' => ['ar' => 'كاميرا 2 ميجا', 'en' => '2MP Camera'],
        'description' => ['ar' => 'كاميرا مراقبة', 'en' => 'CCTV camera'],
        'sale_price' => 52000, // 520 EGP in piasters.
        'cost_price' => 40000,
        'stock_quantity' => 10,
        'is_featured' => false,
        'is_published' => true,
        'sort_order' => 0,
    ], $overrides));
}

it('lists only published products on /shop and never leaks cost price', function (): void {
    $this->seed(DatabaseSeeder::class);
    $visible = storeProduct();
    storeProduct([
        'slug' => 'hidden-camera',
        'barcode' => 'CAM-HIDDEN',
        'name' => ['ar' => 'كاميرا مخفية', 'en' => 'Hidden camera'],
        'is_published' => false,
    ]);

    $this->get('/shop')
        ->assertOk()
        ->assertSee('كاميرا 2 ميجا')
        ->assertDontSee('كاميرا مخفية')
        ->assertDontSee('40000') // cost_price in piasters must never appear.
        ->assertDontSee('cost_price');
});

it('shows a product page with a WhatsApp button containing the product name', function (): void {
    $this->seed(DatabaseSeeder::class);
    $product = storeProduct();

    // Pin the configured number: the seeder value was not verified.
    $settings = app(GeneralSettings::class);
    $settings->whatsapp_number = '201055465603';
    $settings->save();

    $response = $this->get('/shop/camera-2mp')->assertOk();
    $response->assertSee('كاميرا 2 ميجا');
    // The wa.me link carries the URL-encoded product name in ?text=.
    $response->assertSee('wa.me/201055465603', false);
    $response->assertSee(rawurlencode('كاميرا 2 ميجا'), false);
});

it('returns 404 for an unpublished product', function (): void {
    $this->seed(DatabaseSeeder::class);
    storeProduct(['is_published' => false]);

    $this->get('/shop/camera-2mp')->assertNotFound();
});

it('ignores a forged total and charges the database price', function (): void {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();
    $product = storeProduct(['sale_price' => 52000, 'stock_quantity' => 5]);

    // Put the product in the cart, then post checkout with a forged total.
    // The checkout form has no total field at all — but even a forged
    // extra field must be ignored by OrderPlacementService.
    $this->withSession(['store.cart' => [$product->id => 2]])
        ->post('/checkout', array_merge(storeHoneypotPayload(), [
            'name' => 'أحمد محمد',
            'phone' => '01012345678',
            'fulfilment' => 'pickup',
            'consent' => '1',
            'total' => 1, // Forged: 1 piaster. Must be ignored.
        ]))
        ->assertRedirect();

    $order = Order::query()->first();
    expect($order)->not->toBeNull();
    expect($order->subtotal)->toBe(104000); // 2 x 52000 piasters.
    expect($order->total)->toBe(104000); // Pickup: no delivery fee.
    expect($order->items->first()->unit_price)->toBe(52000);
});

it('refuses the second order when two customers buy the last item', function (): void {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();
    $product = storeProduct(['sale_price' => 10000, 'stock_quantity' => 1]);

    $payload = fn () => array_merge(storeHoneypotPayload(), [
        'name' => 'أحمد محمد',
        'phone' => '01012345678',
        'fulfilment' => 'pickup',
        'consent' => '1',
    ]);

    // First order succeeds.
    $this->withSession(['store.cart' => [$product->id => 1]])
        ->post('/checkout', $payload())
        ->assertRedirect();

    expect(Order::query()->count())->toBe(1);

    // Second order for the same last item must fail (back to cart).
    // NOTE: this is sequential, not truly concurrent. True race coverage
    // needs lockForUpdate (already in the service) plus a dedicated test
    // with two database connections — flag it in the test-gate review.
    $this->withSession(['store.cart' => [$product->id => 1]])
        ->post('/checkout', $payload())
        ->assertRedirect();

    expect(Order::query()->count())->toBe(1);
    expect($product->fresh()->stock_quantity)->toBe(0); // Decremented by the first order.
});

it('does not show an order to a visitor with the wrong phone', function (): void {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();
    $product = storeProduct();

    $this->withSession(['store.cart' => [$product->id => 1]])
        ->post('/checkout', array_merge(storeHoneypotPayload(), [
            'name' => 'أحمد محمد',
            'phone' => '01012345678',
            'fulfilment' => 'pickup',
            'consent' => '1',
        ]));

    $order = Order::query()->first();
    expect($order)->not->toBeNull();

    // Without verification the page shows the phone form, not the order.
    $this->get('/order/'.$order->reference)
        ->assertOk()
        ->assertDontSee('أحمد محمد');

    // Wrong phone behaves like "not found".
    $this->post('/order/'.$order->reference.'/verify', ['phone' => '01099999999'])
        ->assertNotFound();

    // Right phone reveals the order.
    $this->post('/order/'.$order->reference.'/verify', ['phone' => '01012345678'])
        ->assertRedirect('/order/'.$order->reference);

    $this->get('/order/'.$order->reference)
        ->assertOk()
        ->assertSee('أحمد محمد');
});

it('rejects checkout spam via the honeypot', function (): void {
    $this->seed(DatabaseSeeder::class);
    $product = storeProduct();

    $payload = storeHoneypotPayload();
    $payload['company_website'] = 'http://spam.example'; // Honeypot filled.

    $this->withSession(['store.cart' => [$product->id => 1]])
        ->post('/checkout', array_merge($payload, [
            'name' => 'Spam',
            'phone' => '01012345678',
            'fulfilment' => 'pickup',
            'consent' => '1',
        ]));

    expect(Order::query()->count())->toBe(0);
});

it('requires an address for Tahta delivery but not for pickup', function (): void {
    $this->seed(DatabaseSeeder::class);
    $product = storeProduct();

    $base = fn () => array_merge(storeHoneypotPayload(), [
        'name' => 'أحمد محمد',
        'phone' => '01012345678',
        'fulfilment' => 'tahta_delivery',
        'consent' => '1',
    ]);

    $this->withSession(['store.cart' => [$product->id => 1]])
        ->post('/checkout', $base())
        ->assertSessionHasErrors('delivery_address');

    $this->withSession(['store.cart' => [$product->id => 1]])
        ->post('/checkout', array_merge($base(), ['delivery_address' => 'طهطا، شارع صلاح سالم']))
        ->assertRedirect();

    expect(Order::query()->count())->toBe(1);
});

it('decrements stock when the order is placed, not when it is added to the cart', function (): void {
    $this->seed(DatabaseSeeder::class);
    $product = storeProduct(['stock_quantity' => 5]);

    // Adding to the cart touches no stock.
    $cart = app(CartService::class);
    $cart->add($product->id, 2);
    expect($product->fresh()->stock_quantity)->toBe(5);

    // Placing the order decrements it in the same transaction.
    $service = app(OrderPlacementService::class);
    $order = $service->place([
        'name' => 'أحمد محمد',
        'phone' => '01012345678',
        'fulfilment' => FulfilmentMethod::Pickup,
        'locale' => 'ar',
    ], [$product->id => 2]);

    expect($product->fresh()->stock_quantity)->toBe(3);
    expect($order->fresh()->status)->toBe(OrderStatus::New);
});

it('does not deduct stock again when an admin confirms an order', function (): void {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();
    $product = storeProduct(['stock_quantity' => 5]);

    $service = app(OrderPlacementService::class);
    $order = $service->place([
        'name' => 'أحمد محمد',
        'phone' => '01012345678',
        'fulfilment' => FulfilmentMethod::Pickup,
        'locale' => 'ar',
    ], [$product->id => 2]);

    expect($product->fresh()->stock_quantity)->toBe(3);

    // Admin confirm: status only, stock untouched.
    $service->confirm($order);

    expect($order->fresh()->status)->toBe(OrderStatus::Confirmed);
    expect($product->fresh()->stock_quantity)->toBe(3);
});

it('lets an admin create a manual order from the panel, deducting stock once', function (): void {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();
    $product = storeProduct(['stock_quantity' => 5]);

    // The panel create page is gated by OrderPolicy::create(), which
    // the trait allows for panel admins (manual phone / walk-in orders).
    $admin = User::factory()->create();
    expect($admin->can('create', Order::class))->toBeTrue();

    // The manual order goes through the SAME service as checkout.
    $order = app(OrderPlacementService::class)->place([
        'name' => 'عميل المحل',
        'phone' => '01055465603',
        'fulfilment' => FulfilmentMethod::Pickup,
        'locale' => 'ar',
    ], [$product->id => 2]);

    expect($order->fresh()->status)->toBe(OrderStatus::New);
    expect($product->fresh()->stock_quantity)->toBe(3);

    // TODO (verify at build time): drive the real CreateOrder page with
    // Livewire::test(CreateOrder::class) — fill name/phone/items and
    // assert the redirect to the order view page.
});

it('restores stock when an order is cancelled', function (): void {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();
    $product = storeProduct(['stock_quantity' => 5]);

    $service = app(OrderPlacementService::class);
    $order = $service->place([
        'name' => 'أحمد محمد',
        'phone' => '01012345678',
        'fulfilment' => FulfilmentMethod::Pickup,
        'locale' => 'ar',
    ], [$product->id => 2]);

    expect($product->fresh()->stock_quantity)->toBe(3);

    $service->cancel($order);

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled);
    expect($order->fresh()->stock_restored_at)->not->toBeNull();
    expect($product->fresh()->stock_quantity)->toBe(5);
});

it('restores stock only once when an order is cancelled twice', function (): void {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();
    $product = storeProduct(['stock_quantity' => 5]);

    $service = app(OrderPlacementService::class);
    $order = $service->place([
        'name' => 'أحمد محمد',
        'phone' => '01012345678',
        'fulfilment' => FulfilmentMethod::Pickup,
        'locale' => 'ar',
    ], [$product->id => 2]);

    $service->cancel($order);
    expect($product->fresh()->stock_quantity)->toBe(5);

    // Second cancel (double-click / retry): no second restore.
    $service->cancel($order);
    expect($product->fresh()->stock_quantity)->toBe(5);
    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled);
});

it('refuses to confirm a cancelled order and to cancel a delivered order', function (): void {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();
    $product = storeProduct(['stock_quantity' => 5]);

    $service = app(OrderPlacementService::class);
    $order = $service->place([
        'name' => 'أحمد محمد',
        'phone' => '01012345678',
        'fulfilment' => FulfilmentMethod::Pickup,
        'locale' => 'ar',
    ], [$product->id => 1]);

    $service->cancel($order);

    expect(fn () => $service->confirm($order))->toThrow(LogicException::class);

    $delivered = $service->place([
        'name' => 'أحمد محمد',
        'phone' => '01012345678',
        'fulfilment' => FulfilmentMethod::Pickup,
        'locale' => 'ar',
    ], [$product->id => 1]);
    $delivered->forceFill(['status' => OrderStatus::Delivered])->save();

    expect(fn () => $service->cancel($delivered))->toThrow(LogicException::class);
});

it('enforces the store policies in the admin panel', function (): void {
    $this->seed(DatabaseSeeder::class);

    // Guests cannot access store admin pages.
    expect(ImportStoreInventory::canAccess())->toBeFalse();
    $this->get('/admin/products')->assertRedirect('/admin/login');
    $this->get('/admin/import-store-inventory')->assertRedirect('/admin/login');

    $admin = User::factory()->create();
    $this->actingAs($admin);

    expect($admin->can('create', Order::class))->toBeTrue()
        ->and($admin->can('viewAny', Order::class))->toBeTrue()
        ->and(ImportStoreInventory::canAccess())->toBeTrue();

    $product = storeProduct(['sale_price' => 52000, 'stock_quantity' => 5]);

    Livewire::test(ListProducts::class)
        ->assertOk()
        ->assertSee('520.00');

    Livewire::test(ManageStoreSettings::class)
        ->fillForm([
            'tahta_delivery_fee' => 25,
            'low_stock_threshold' => 4,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $storeSettings = app(StoreSettings::class);
    expect($storeSettings->tahta_delivery_fee)->toBe(2500)
        ->and($storeSettings->low_stock_threshold)->toBe(4);

    Mail::fake();
    $order = app(OrderPlacementService::class)->place([
        'name' => 'أحمد حسن',
        'phone' => '01012345678',
        'fulfilment' => FulfilmentMethod::TahtaDelivery,
        'delivery_address' => 'طهطا، شارع المحطة',
        'locale' => 'ar',
    ], [$product->id => 1]);

    expect($order->delivery_fee)->toBe(2500)
        ->and($order->total)->toBe(54500);

    Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
        ->assertOk()
        ->assertSee('أحمد حسن')
        ->assertSee('كاميرا 2 ميجا');
});

it('renders honeypot fields on GET /checkout, emits Product JSON-LD, updates sitemap, and marks transactional pages noindex', function (): void {
    $this->seed(DatabaseSeeder::class);
    $product = storeProduct(['sale_price' => 52000, 'stock_quantity' => 2]);

    // Product detail includes valid Product JSON-LD without cost_price.
    $productHtml = $this->get('/shop/camera-2mp')->assertOk()->getContent();
    expect($productHtml)
        ->toContain('"@type":"Product"')
        ->toContain('"priceCurrency":"EGP"')
        ->toContain('"price":"520.00"')
        ->not->toContain('40000')
        ->not->toContain('cost_price');

    // Sitemap includes /shop and published products.
    $sitemapXml = $this->get('/sitemap.xml')->assertOk()->getContent();
    expect($sitemapXml)
        ->toContain('/shop')
        ->toContain('/shop/camera-2mp');

    // Cumulative cart add cannot exceed available stock.
    $this->post('/cart/add', ['product_id' => $product->id, 'quantity' => 2])->assertRedirect('/cart');
    $this->post('/cart/add', ['product_id' => $product->id, 'quantity' => 1])->assertSessionHasErrors('cart');

    // Transactional routes return X-Robots-Tag: noindex, nofollow and checkout renders honeypot fields.
    $this->get('/cart')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    $checkoutResponse = $this->get('/checkout');
    $checkoutResponse
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('valid_from', false);
});

it('filters store products by brand, model/SKU, price range, availability, and renders category-aware placeholders', function (): void {
    $this->seed(DatabaseSeeder::class);

    $cameraCategory = storeCategory([
        'slug' => 'cctv-cameras',
        'name' => ['ar' => 'كاميرات مراقبة', 'en' => 'CCTV Cameras'],
    ]);
    $laptopCategory = storeCategory([
        'slug' => 'laptops',
        'name' => ['ar' => 'الابتوب', 'en' => 'Laptops'],
    ]);

    storeProduct([
        'product_category_id' => $cameraCategory->id,
        'slug' => 'dahua-2mp-bullet',
        'barcode' => 'DH-HAC-B2A21',
        'name' => ['ar' => 'كاميرا 2 ميجا خارجي داهوا', 'en' => 'Dahua 2MP Outdoor Bullet Camera'],
        'sale_price' => 60000, // 600 EGP
        'stock_quantity' => 10,
        'is_featured' => true,
    ]);

    storeProduct([
        'product_category_id' => $laptopCategory->id,
        'slug' => 'dell-latitude-6540',
        'barcode' => 'DELL 6540',
        'name' => ['ar' => 'لابتوب ديل كوار اي 7', 'en' => 'Dell Core i7 Laptop'],
        'sale_price' => 630000, // 6300 EGP
        'stock_quantity' => 0,
        'is_featured' => false,
    ]);

    // 1. Default /shop renders category-aware SVG placeholders when products lack uploaded images.
    $this->get('/shop')
        ->assertOk()
        ->assertSee('data-product-placeholder="cctv"', false)
        ->assertSee('data-product-placeholder="laptop"', false);

    // 2. Filter by brand (?brand=dahua) returns only Dahua product.
    $this->get('/shop?brand=dahua')
        ->assertOk()
        ->assertSee('كاميرا 2 ميجا خارجي داهوا')
        ->assertDontSee('لابتوب ديل كوار اي 7');

    // 3. Filter by model / SKU (?model=6540) finds product via barcode even when not in Arabic name.
    $this->get('/shop?model=6540')
        ->assertOk()
        ->assertSee('لابتوب ديل كوار اي 7')
        ->assertDontSee('كاميرا 2 ميجا خارجي داهوا');

    // 4. Multi-word cross-language search (?q=dell i7) matches Arabic laptop + SKU.
    $this->get('/shop?q=dell+i7')
        ->assertOk()
        ->assertSee('لابتوب ديل كوار اي 7')
        ->assertDontSee('كاميرا 2 ميجا خارجي داهوا');

    // 5. Price range & in-stock filters narrow cleanly and never leak cost_price.
    $this->get('/shop?min_price=100&max_price=1000&in_stock=1&featured=1')
        ->assertOk()
        ->assertSee('كاميرا 2 ميجا خارجي داهوا')
        ->assertDontSee('لابتوب ديل كوار اي 7')
        ->assertDontSee('cost_price')
        ->assertDontSee('40000');

    // 6. Product detail page renders category-aware placeholder hero when no cover photo is uploaded.
    $this->get('/shop/dell-latitude-6540')
        ->assertOk()
        ->assertSee('data-product-placeholder="laptop"', false)
        ->assertSee('DELL 6540');
});

it('supports inline AJAX cart stepper updates including increment, stock enforcement, decrement, and removal', function (): void {
    $this->seed(DatabaseSeeder::class);

    $product = storeProduct([
        'slug' => 'stepper-camera-'.uniqid(),
        'sale_price' => 45000,
        'stock_quantity' => 2,
    ]);

    // 0. Before adding, stepper must be hidden (never inline-flex + hidden simultaneously).
    $initialShopHtml = $this->get('/shop')->assertOk()->getContent();
    expect($initialShopHtml)
        ->toContain('data-testid="cart-stepper-'.$product->id.'"')
        ->not->toContain('inline-flex w-full items-center justify-between gap-1 rounded-[var(--radius-card)] border border-emerald-600/35');

    // 1. Add via JSON returns qty 1 and productId/itemCount.
    $this->postJson('/cart/add', ['product_id' => $product->id, 'quantity' => 1])
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'itemCount' => 1,
            'productQuantity' => 1,
        ]);

    // 2. Both shop listing and product detail page render the active stepper with count 1.
    $this->get('/shop')
        ->assertOk()
        ->assertSee('data-testid="cart-stepper-'.$product->id.'"', false)
        ->assertSee('data-qty="1"', false);

    $this->get('/shop/'.$product->slug)
        ->assertOk()
        ->assertSee('data-testid="cart-stepper-'.$product->id.'"', false)
        ->assertSee('data-qty="1"', false);

    // 3. Increment via JSON /cart/update works up to stock limit and blocks exceeding stock.
    $this->postJson('/cart/update', ['product_id' => $product->id, 'quantity' => 2])
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'itemCount' => 2,
            'productQuantity' => 2,
        ]);

    $this->postJson('/cart/update', ['product_id' => $product->id, 'quantity' => 3])
        ->assertStatus(422)
        ->assertJson(['ok' => false]);

    // 4. Decrementing to 0 via JSON removes product from cart cleanly.
    $this->postJson('/cart/update', ['product_id' => $product->id, 'quantity' => 0])
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'itemCount' => 0,
            'productQuantity' => 0,
        ])
        ->assertSessionMissing('store.cart.'.$product->id);
});
