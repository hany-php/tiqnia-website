<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Filament\Resources\CustomerResource\Pages\EditCustomer;
use App\Filament\Resources\CustomerResource\Pages\ListCustomers;
use App\Mail\CustomerPasswordResetMail;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Honeypot\ProtectAgainstSpam;

it('strictly isolates the customer guard from Filament /admin routes', function (): void {
    $customer = Customer::query()->create([
        'name' => 'عميل تجريبي',
        'phone' => '01011112222',
        'email' => 'customer.isolated@example.com',
        'password' => 'Secret1234!',
        'locale' => 'ar',
        'is_active' => true,
        'consent_accepted_at' => now(),
    ]);

    $this->actingAs($customer, 'customer');

    $this->get('/admin')->assertRedirect('/admin/login');
    $this->get('/admin/customers')->assertRedirect('/admin/login');
    $this->get('/admin/orders')->assertRedirect('/admin/login');
    expect(Auth::guard('web')->check())->toBeFalse()
        ->and(Auth::guard('customer')->check())->toBeTrue();
});

it('enforces IDOR protection across orders and saved addresses between customers', function (): void {
    $customerA = Customer::query()->create([
        'name' => 'Customer A',
        'phone' => '01022223333',
        'email' => 'a@example.com',
        'password' => 'Secret1234!',
        'locale' => 'ar',
        'is_active' => true,
        'consent_accepted_at' => now(),
    ]);

    $customerB = Customer::query()->create([
        'name' => 'Customer B',
        'phone' => '01033334444',
        'email' => 'b@example.com',
        'password' => 'Secret1234!',
        'locale' => 'ar',
        'is_active' => true,
        'consent_accepted_at' => now(),
    ]);

    $addressB = CustomerAddress::query()->create([
        'customer_id' => $customerB->id,
        'label' => 'المحل',
        'recipient_name' => 'Customer B',
        'phone' => '01033334444',
        'city' => 'طهطا',
        'address_line' => 'شارع المحطة الرئيسي',
        'is_default' => true,
    ]);

    $orderB = Order::query()->create([
        'reference' => 'TQ-B12345',
        'customer_id' => $customerB->id,
        'customer_name' => 'Customer B',
        'customer_phone' => '01033334444',
        'fulfilment' => FulfilmentMethod::Pickup,
        'status' => OrderStatus::Delivered,
        'subtotal' => 50000,
        'delivery_fee' => 0,
        'total' => 50000,
        'locale' => 'ar',
        'consent_accepted_at' => now(),
    ]);

    $this->actingAs($customerA, 'customer');

    $this->get('/account/orders/'.$orderB->reference)->assertNotFound();
    $this->post('/account/orders/'.$orderB->reference.'/reorder')->assertNotFound();
    $this->post('/account/addresses/'.$addressB->id.'/default')->assertForbidden();
    $this->delete('/account/addresses/'.$addressB->id)->assertForbidden();
});

it('supports logged-in checkout autofill, re-order at current DB prices, and safe PDPL deletion', function (): void {
    $category = ProductCategory::query()->create([
        'slug' => 'cctv-acc-test',
        'name' => ['ar' => 'كاميرات', 'en' => 'Cameras'],
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $inStockProduct = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'cam-in-stock',
        'barcode' => 'CAM-IN-001',
        'name' => ['ar' => 'كاميرا متوفرة', 'en' => 'In-Stock Camera'],
        'sale_price' => 120000,
        'cost_price' => 80000,
        'stock_quantity' => 5,
        'is_published' => true,
    ]);

    $outOfStockProduct = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'cam-out-of-stock',
        'barcode' => 'CAM-OUT-001',
        'name' => ['ar' => 'كاميرا غير متوفرة', 'en' => 'Out-of-Stock Camera'],
        'sale_price' => 90000,
        'cost_price' => 50000,
        'stock_quantity' => 0,
        'is_published' => true,
    ]);

    $customer = Customer::query()->create([
        'name' => 'محمد أحمد',
        'phone' => '01044445555',
        'email' => 'mohamed@example.com',
        'password' => 'Secret1234!',
        'locale' => 'ar',
        'is_active' => true,
        'consent_accepted_at' => now(),
    ]);

    CustomerAddress::query()->create([
        'customer_id' => $customer->id,
        'label' => 'المنزل',
        'recipient_name' => 'محمد أحمد',
        'phone' => '01044445555',
        'city' => 'طهطا',
        'address_line' => 'شارع بورسعيد بجوار البريد',
        'is_default' => true,
    ]);

    $this->actingAs($customer, 'customer');

    // Past delivered order with old unit price (95000) & one out-of-stock item
    $pastOrder = Order::query()->create([
        'reference' => 'TQ-RE0001',
        'customer_id' => $customer->id,
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'fulfilment' => FulfilmentMethod::Pickup,
        'status' => OrderStatus::Delivered,
        'subtotal' => 185000,
        'delivery_fee' => 0,
        'total' => 185000,
        'locale' => 'ar',
        'consent_accepted_at' => now(),
    ]);
    $pastOrder->items()->createMany([
        [
            'product_id' => $inStockProduct->id,
            'product_name' => 'كاميرا متوفرة',
            'product_slug' => $inStockProduct->slug,
            'quantity' => 2,
            'unit_price' => 95000,
            'line_total' => 190000,
        ],
        [
            'product_id' => $outOfStockProduct->id,
            'product_name' => 'كاميرا غير متوفرة',
            'product_slug' => $outOfStockProduct->slug,
            'quantity' => 1,
            'unit_price' => 90000,
            'line_total' => 90000,
        ],
    ]);

    // Render all authenticated customer portal pages cleanly (dashboard, orders index, order detail, addresses, profile)
    $this->get('/account')
        ->assertOk()
        ->assertSee($pastOrder->reference);

    $this->get('/account/orders')
        ->assertOk()
        ->assertSee($pastOrder->reference)
        ->assertSee($pastOrder->status->getLabel());

    $this->get('/account/orders/'.$pastOrder->reference)
        ->assertOk()
        ->assertSee($pastOrder->reference)
        ->assertSee($pastOrder->status->getLabel());

    $this->get('/account/addresses')
        ->assertOk()
        ->assertSee('شارع بورسعيد بجوار البريد');

    $this->get('/account/profile')
        ->assertOk()
        ->assertSee('mohamed@example.com');

    // Re-order adds only the in-stock product at current server price
    $this->post('/account/orders/'.$pastOrder->reference.'/reorder')
        ->assertRedirect('/cart')
        ->assertSessionHas('cart_notice');

    expect(session('store.cart'))->toBe([$inStockProduct->id => 2]);

    // Checkout prefills customer name & default address
    $this->get('/checkout')
        ->assertOk()
        ->assertSee('محمد أحمد')
        ->assertSee('شارع بورسعيد بجوار البريد');

    // PDPL JSON export works
    $this->get('/account/export')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/json; charset=UTF-8')
        ->assertSee('mohamed@example.com');

    // PDPL delete succeeds when only Delivered/Cancelled orders exist, redacting PII & keeping accounting total
    $this->delete('/account/profile', ['delete_password' => 'Secret1234!'])
        ->assertRedirect('/');

    expect(Customer::query()->find($customer->id))->toBeNull()
        ->and(CustomerAddress::query()->where('customer_id', $customer->id)->count())->toBe(0);

    $pastOrder->refresh();
    expect($pastOrder->customer_id)->toBeNull()
        ->and($pastOrder->customer_phone)->toBe('REDACTED')
        ->and($pastOrder->total)->toBe(185000);
});

it('rate limits repeated login failures, sends customer password resets, and emits noindex + robots disallow', function (): void {
    Mail::fake();

    $customer = Customer::query()->create([
        'name' => 'عميل الاختبار',
        'phone' => '01055556666',
        'email' => 'rate.test@example.com',
        'password' => 'Secret1234!',
        'locale' => 'ar',
        'is_active' => true,
        'consent_accepted_at' => now(),
    ]);

    // Security headers & robots.txt
    $this->get('/account/login')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    $this->get('/en/account/login')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee('Disallow: /account')
        ->assertSee('Disallow: /en/account');

    // Password reset sends CustomerPasswordResetMail via isolated customers broker
    $this->withoutMiddleware(ProtectAgainstSpam::class)
        ->post('/account/forgot-password', ['email' => 'rate.test@example.com'])
        ->assertRedirect();

    Mail::assertSent(CustomerPasswordResetMail::class, static fn (CustomerPasswordResetMail $mail): bool => $mail->customer->id === $customer->id);

    // 1st attempt was forgot-password; next 4 login failures hit the 5/min cap, then the 6th returns 429
    for ($i = 0; $i < 4; $i++) {
        $this->withoutMiddleware(ProtectAgainstSpam::class)
            ->post('/account/login', [
                'login' => 'rate.test@example.com',
                'password' => 'WrongPassword!',
            ])
            ->assertRedirect();
    }

    $this->withoutMiddleware(ProtectAgainstSpam::class)
        ->post('/account/login', [
            'login' => 'rate.test@example.com',
            'password' => 'WrongPassword!',
        ])
        ->assertStatus(429);
});

it('enforces default-deny CustomerPolicy and renders Filament CustomerResource cleanly in Arabic', function (): void {
    $customer = Customer::query()->create([
        'name' => 'أحمد علي',
        'phone' => '01066667777',
        'email' => 'ahmed.ali@example.com',
        'password' => 'Secret1234!',
        'locale' => 'ar',
        'is_active' => true,
        'consent_accepted_at' => now(),
    ]);

    $noPermUser = User::factory()->create([
        'is_super_admin' => false,
        'is_active' => true,
        'permissions' => [],
    ]);

    expect(Gate::forUser($noPermUser)->allows('viewAny', Customer::class))->toBeFalse()
        ->and(Gate::forUser($noPermUser)->allows('update', $customer))->toBeFalse()
        ->and(Gate::forUser($noPermUser)->allows('delete', $customer))->toBeFalse();

    $viewerUser = User::factory()->create([
        'is_super_admin' => false,
        'is_active' => true,
        'permissions' => [AdminPermission::CustomersView->value],
    ]);

    expect(Gate::forUser($viewerUser)->allows('viewAny', Customer::class))->toBeTrue()
        ->and(Gate::forUser($viewerUser)->allows('update', $customer))->toBeFalse();

    $superAdmin = User::factory()->create([
        'is_super_admin' => true,
        'is_active' => true,
    ]);

    $this->actingAs($superAdmin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    app()->setLocale('ar');

    Livewire::test(ListCustomers::class)
        ->assertOk()
        ->assertSee('أحمد علي')
        ->assertDontSee('ui.admin_')
        ->assertDontSee('ui.customer_');

    Livewire::test(EditCustomer::class, ['record' => $customer->getKey()])
        ->assertOk()
        ->assertDontSee('ui.admin_')
        ->assertDontSee('ui.customer_');
});

it('lets customers cancel their own New orders (restoring stock) and archive/restore finished orders without deleting accounting rows', function (): void {
    $category = ProductCategory::query()->create([
        'slug' => 'archive-test-cat',
        'name' => ['ar' => 'إكسسوارات', 'en' => 'Accessories'],
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'cable-archive-test',
        'barcode' => 'CBL-ARC-01',
        'name' => ['ar' => 'كابل اختبار', 'en' => 'Test Cable'],
        'sale_price' => 10000,
        'stock_quantity' => 8,
        'is_published' => true,
    ]);

    $customer = Customer::query()->create([
        'name' => 'سارة محمود',
        'phone' => '01077778888',
        'email' => 'sara@example.com',
        'password' => 'Secret1234!',
        'locale' => 'ar',
        'is_active' => true,
        'consent_accepted_at' => now(),
    ]);

    $newOrder = Order::query()->create([
        'reference' => 'TQ-NEW111',
        'customer_id' => $customer->id,
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'fulfilment' => FulfilmentMethod::Pickup,
        'status' => OrderStatus::New,
        'subtotal' => 20000,
        'delivery_fee' => 0,
        'total' => 20000,
        'locale' => 'ar',
        'consent_accepted_at' => now(),
    ]);
    $newOrder->items()->create([
        'product_id' => $product->id,
        'product_name' => 'كابل اختبار',
        'product_slug' => $product->slug,
        'quantity' => 2,
        'unit_price' => 10000,
        'line_total' => 20000,
    ]);

    $this->actingAs($customer, 'customer');

    // 1. Customer cancels their own New order -> status Cancelled & stock restored (+2 -> 10)
    $this->post('/account/orders/'.$newOrder->reference.'/cancel')
        ->assertRedirect('/account/orders');

    $newOrder->refresh();
    $product->refresh();
    expect($newOrder->status)->toBe(OrderStatus::Cancelled)
        ->and($newOrder->stockWasRestored())->toBeTrue()
        ->and($product->stock_quantity)->toBe(10);

    // 2. Customer archives the cancelled order -> hidden from active list, visible in ?archived=1, row intact in DB
    $this->post('/account/orders/'.$newOrder->reference.'/archive')
        ->assertRedirect('/account/orders');

    $this->get('/account')->assertOk()->assertDontSee('#'.$newOrder->reference);
    $this->get('/account/orders')->assertOk()->assertDontSee('#'.$newOrder->reference);
    $this->get('/account/orders?archived=1')->assertOk()->assertSee('#'.$newOrder->reference);
    expect(Order::query()->where('reference', $newOrder->reference)->exists())->toBeTrue();

    // 3. Customer restores it back to active list
    $this->post('/account/orders/'.$newOrder->reference.'/unarchive')
        ->assertRedirect('/account/orders');

    $this->get('/account/orders')->assertOk()->assertSee($newOrder->reference);
});
