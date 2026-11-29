<?php

declare(strict_types=1);

use App\Enums\FulfilmentMethod;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\OrderPlacementService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Mail;

it('sorts priced products before zero-price contact-for-price products on /shop?sort=price_asc', function (): void {
    $this->seed(DatabaseSeeder::class);

    $cat = ProductCategory::query()->create([
        'slug' => 'sort-test-cat',
        'name' => ['ar' => 'تصنيف ترتيب', 'en' => 'Sort Test'],
        'sort_order' => 0,
        'is_active' => true,
    ]);

    Product::query()->create([
        'product_category_id' => $cat->id,
        'slug' => 'zero-price-pos-item',
        'name' => ['ar' => 'جهاز كاشير بدون سعر', 'en' => 'Zero Price POS'],
        'sale_price' => 0,
        'stock_quantity' => 0,
        'is_published' => true,
        'sort_order' => 0,
    ]);

    Product::query()->create([
        'product_category_id' => $cat->id,
        'slug' => 'cheap-connector-item',
        'name' => ['ar' => 'موصل رخيص 6 جنيه', 'en' => 'Cheap Connector'],
        'sale_price' => 600,
        'stock_quantity' => 20,
        'is_published' => true,
        'sort_order' => 0,
    ]);

    $response = $this->get('/shop?category=sort-test-cat&sort=price_asc');
    $response->assertOk();

    $html = $response->getContent();
    expect(strpos((string) $html, 'موصل رخيص 6 جنيه'))
        ->toBeLessThan(strpos((string) $html, 'جهاز كاشير بدون سعر'));
});

it('persists optional customer_email on order placement and shows customer notes and WhatsApp confirmation on order tracking page', function (): void {
    Mail::fake();
    $this->seed(DatabaseSeeder::class);

    $cat = ProductCategory::query()->create([
        'slug' => 'checkout-test-cat',
        'name' => ['ar' => 'اختبار طلب', 'en' => 'Checkout Test'],
        'sort_order' => 0,
        'is_active' => true,
    ]);

    $product = Product::query()->create([
        'product_category_id' => $cat->id,
        'slug' => 'cable-test-order',
        'name' => ['ar' => 'كابل باور 1.80', 'en' => 'Power Cable 1.80'],
        'sale_price' => 8000,
        'stock_quantity' => 5,
        'is_published' => true,
        'sort_order' => 0,
    ]);

    $order = app(OrderPlacementService::class)->place([
        'name' => 'هاني حسن',
        'phone' => '01055465603',
        'email' => 'hany@tiqnia.test',
        'fulfilment' => FulfilmentMethod::Pickup,
        'delivery_address' => null,
        'notes' => 'ملاحظة اختبار حقيقية للطلب',
        'locale' => 'ar',
    ], [$product->id => 1]);

    expect($order->customer_email)->toBe('hany@tiqnia.test')
        ->and($order->admin_notes)->toBe('ملاحظة اختبار حقيقية للطلب')
        ->and($order->delivery_fee)->toBe(0)
        ->and($order->total)->toBe(8000);

    // Verify phone on order tracking page and confirm notes + WhatsApp button appear
    $this->post('/order/'.$order->reference.'/verify', ['phone' => '01055465603'])
        ->assertRedirect('/order/'.$order->reference);

    $this->get('/order/'.$order->reference)
        ->assertOk()
        ->assertSee('ملاحظة اختبار حقيقية للطلب')
        ->assertSee('https://wa.me/', false)
        ->assertSee($order->reference);
});

it('does not prematurely add delivery fee to /cart total and renders reactive delivery/total summary on /checkout', function (): void {
    $this->seed(DatabaseSeeder::class);

    $cat = ProductCategory::query()->create([
        'slug' => 'cart-test-cat',
        'name' => ['ar' => 'اختبار سلة', 'en' => 'Cart Test'],
        'sort_order' => 0,
        'is_active' => true,
    ]);

    $product = Product::query()->create([
        'product_category_id' => $cat->id,
        'slug' => 'cart-item-80',
        'name' => ['ar' => 'منتج 80 جنيه', 'en' => 'Product 80 EGP'],
        'sale_price' => 8000,
        'stock_quantity' => 10,
        'is_published' => true,
        'sort_order' => 0,
    ]);

    $this->post('/cart/add', ['product_id' => $product->id, 'quantity' => 1]);

    $this->get('/cart')
        ->assertOk()
        ->assertSee('80.00')
        ->assertDontSee('95.00');

    $this->get('/checkout')
        ->assertOk()
        ->assertSee('name="email"', false)
        ->assertSee('data-checkout-summary', false)
        ->assertSee('data-checkout-address', false)
        ->assertSee('data-checkout-total', false);
});
