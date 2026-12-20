<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductBundle;
use App\Models\ProductCategory;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Honeypot\ProtectAgainstSpam;

it('blocks IDOR on guest invoice, customer invoice, and admin waybill routes', function (): void {
    $owner = Customer::query()->create([
        'name' => 'Owner Customer',
        'email' => 'owner-sec@example.com',
        'phone' => '01011112222',
        'password' => Hash::make('SecretPass123!'),
        'is_active' => true,
    ]);
    $other = Customer::query()->create([
        'name' => 'Other Customer',
        'email' => 'other-sec@example.com',
        'phone' => '01033334444',
        'password' => Hash::make('SecretPass123!'),
        'is_active' => true,
    ]);

    $order = Order::query()->create([
        'reference' => 'TQ-SEC001',
        'customer_id' => $owner->id,
        'customer_name' => 'Owner Customer',
        'customer_phone' => '01011112222',
        'fulfilment' => FulfilmentMethod::Pickup,
        'status' => OrderStatus::Confirmed,
        'subtotal' => 10000,
        'delivery_fee' => 0,
        'total' => 10000,
        'locale' => 'ar',
    ]);

    // Unverified guest cannot view guest invoice (returns 404 to prevent reference enumeration).
    $this->get('/order/TQ-SEC001/invoice')->assertNotFound();

    // Authenticated different customer cannot view owner's invoice.
    $this->actingAs($other, 'customer')
        ->get('/account/orders/TQ-SEC001/invoice')
        ->assertNotFound();

    // Admin without orders.view permission cannot view waybill.
    $unprivilegedAdmin = User::factory()->create([
        'permissions' => [],
        'is_super_admin' => false,
    ]);
    $this->actingAs($unprivilegedAdmin)
        ->get('/admin/orders/'.$order->id.'/waybill')
        ->assertForbidden();

    // Privileged viewer can view waybill.
    $viewer = User::factory()->create([
        'permissions' => [AdminPermission::OrdersView->value],
        'is_super_admin' => false,
    ]);
    $this->actingAs($viewer)
        ->get('/admin/orders/'.$order->id.'/waybill')
        ->assertOk();
});

it('enforces rate limiting on product reviews and warranty lookup endpoints', function (): void {
    $this->withoutMiddleware(ProtectAgainstSpam::class);

    $category = ProductCategory::query()->create([
        'slug' => 'sec-rate-cat',
        'name' => ['ar' => 'فئة', 'en' => 'Category'],
        'is_active' => true,
    ]);
    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'sec-rate-prod',
        'name' => ['ar' => 'منتج اختبار', 'en' => 'Test Product'],
        'sale_price' => 10000,
        'stock_quantity' => 5,
        'is_published' => true,
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->post('/shop/'.$product->slug.'/reviews', [
            'author_name' => 'Reviewer '.$i,
            'rating' => 5,
            'body' => 'Great product review number '.$i,
        ]);
    }
    $this->post('/shop/'.$product->slug.'/reviews', [
        'author_name' => 'Reviewer Over',
        'rating' => 5,
        'body' => 'Should be rate limited',
    ])->assertStatus(429);

    for ($i = 0; $i < 10; $i++) {
        $this->post('/warranty', [
            'serial_number' => 'SN-NONE-'.$i,
            'phone' => '01000000000',
        ]);
    }
    $this->post('/warranty', [
        'serial_number' => 'SN-NONE-OVER',
        'phone' => '01000000000',
    ])->assertStatus(429);
});

it('escapes XSS in product specs and reviews, hides cost_price everywhere, and omits unsafe-eval from public CSP', function (): void {
    $category = ProductCategory::query()->create([
        'slug' => 'sec-xss-cat',
        'name' => ['ar' => 'كاميرات', 'en' => 'Cameras'],
        'is_active' => true,
    ]);
    $secretCost = '777123'; // 7771.23 EGP
    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'sec-xss-prod',
        'name' => ['ar' => 'كاميرا أمان', 'en' => 'Security Camera'],
        'sale_price' => 120000,
        'cost_price' => (int) $secretCost,
        'stock_quantity' => 5,
        'is_published' => true,
        'specs' => [
            'ar' => [
                ['label' => '<script>alert("spec-l")</script>', 'value' => '<img src=x onerror=alert("spec-v")>'],
            ],
            'en' => [
                ['label' => 'Spec', 'value' => 'Val'],
            ],
        ],
    ]);

    ProductReview::query()->create([
        'product_id' => $product->id,
        'author_name' => '<script>alert("rev-name")</script>',
        'rating' => 5,
        'title' => '<img src=x onerror=alert("rev-title")>',
        'body' => '<script>alert("rev-body")</script>',
        'admin_reply' => '<svg onload=alert("rev-reply")>',
        'is_approved' => true,
        'is_verified_buyer' => false,
    ]);

    $bundle = ProductBundle::query()->create([
        'slug' => 'sec-bundle',
        'name' => ['ar' => 'باقة اختبار', 'en' => 'Test Bundle'],
        'bundle_price' => 110000,
        'is_published' => true,
    ]);
    $bundle->items()->create([
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    $productPage = $this->get('/shop/'.$product->slug)->assertOk();
    $productPage
        ->assertDontSee('<script>alert("spec-l")</script>', false)
        ->assertDontSee('<img src=x onerror=alert("spec-v")>', false)
        ->assertDontSee('<script>alert("rev-name")</script>', false)
        ->assertDontSee('<img src=x onerror=alert("rev-title")>', false)
        ->assertDontSee('<script>alert("rev-body")</script>', false)
        ->assertDontSee('<svg onload=alert("rev-reply")>', false)
        ->assertDontSee('cost_price', false)
        ->assertDontSee('7,771.23', false)
        ->assertDontSee('7771.23', false);

    foreach (['/shop', '/shop/'.$product->slug, '/bundles', '/compare', '/warranty'] as $path) {
        $response = $this->get($path)->assertOk();
        $response->assertDontSee('7,771.23', false)
            ->assertDontSee('7771.23', false)
            ->assertDontSee('cost_price', false);

        $csp = (string) $response->headers->get('Content-Security-Policy', '');
        if ($csp !== '') {
            expect($csp)->not->toContain("'unsafe-eval'");
        }
    }
});
