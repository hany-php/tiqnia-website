<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Enums\FulfilmentMethod;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\OrderPlacementService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Mail;

it('protects guest and customer invoice routes against IDOR and enforces admin orders.view permission', function (): void {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();

    $category = ProductCategory::query()->firstOrCreate(
        ['slug' => 'cameras'],
        ['name' => ['ar' => 'كاميرات', 'en' => 'Cameras'], 'sort_order' => 0, 'is_active' => true],
    );

    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'invoice-cam-'.uniqid(),
        'barcode' => 'INV-'.uniqid(),
        'name' => ['ar' => 'كاميرا فاتورة', 'en' => 'Invoice Camera'],
        'description' => ['ar' => 'وصف', 'en' => 'Desc'],
        'sale_price' => 75000,
        'cost_price' => 50000,
        'stock_quantity' => 10,
        'is_featured' => false,
        'is_published' => true,
        'sort_order' => 0,
    ]);

    $customerA = Customer::query()->create([
        'name' => 'عميل أ',
        'phone' => '01011110001',
        'email' => 'inv-a@example.com',
        'password' => 'SecretPass123!',
        'is_active' => true,
        'consent_accepted_at' => now(),
    ]);
    $customerB = Customer::query()->create([
        'name' => 'عميل ب',
        'phone' => '01011110002',
        'email' => 'inv-b@example.com',
        'password' => 'SecretPass123!',
        'is_active' => true,
        'consent_accepted_at' => now(),
    ]);

    $order = app(OrderPlacementService::class)->place([
        'name' => 'عميل أ',
        'phone' => '01011110001',
        'customer_id' => $customerA->id,
        'fulfilment' => FulfilmentMethod::Pickup,
        'locale' => 'ar',
    ], [$product->id => 2]);

    // Unverified guest gets 404.
    $this->get('/order/'.$order->reference.'/invoice')->assertNotFound();

    // Guest who verifies phone can view printable invoice (with noindex + private no-store).
    $this->post('/order/'.$order->reference.'/verify', ['phone' => '01011110001'])
        ->assertRedirect();

    $guestInvoice = $this->get('/order/'.$order->reference.'/invoice')->assertOk();
    $guestInvoice->assertSee($order->reference)
        ->assertSee('كاميرا فاتورة')
        ->assertSee('data-preview-close="true"', false)
        ->assertSee('data-print-trigger="true"', false)
        ->assertSee('data-close-after-print="true"', false)
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    // Customer B cannot access Customer A's account invoice (404).
    $this->actingAs($customerB, 'customer')
        ->get('/account/orders/'.$order->reference.'/invoice')
        ->assertNotFound();

    // Customer A accesses own account invoice cleanly.
    $this->actingAs($customerA, 'customer')
        ->get('/account/orders/'.$order->reference.'/invoice')
        ->assertOk()
        ->assertSee($order->reference);

    // Admin without orders.view gets 403; admin with orders.view gets 200.
    $noPermAdmin = User::factory()->withoutPermissions()->create();
    $this->actingAs($noPermAdmin)
        ->get('/admin/orders/'.$order->id.'/invoice')
        ->assertForbidden();

    $viewerAdmin = User::factory()->withPermissions([AdminPermission::OrdersView])->create();
    $this->actingAs($viewerAdmin)
        ->get('/admin/orders/'.$order->id.'/invoice')
        ->assertOk()
        ->assertSee($order->reference)
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});
