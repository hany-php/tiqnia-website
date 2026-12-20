<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderReturnStatus;
use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\OrderReturnService;
use App\Services\Reports\BusinessReportsService;
use Illuminate\Support\Facades\Hash;

it('enforces the 14-day return window, prevents over-returning, restores stock once, and subtracts returns from revenue and COGS reports', function (): void {
    $category = ProductCategory::query()->create([
        'slug' => 'ret-cat',
        'name' => ['ar' => 'إكسسوارات', 'en' => 'Accessories'],
        'is_active' => true,
    ]);
    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'ret-prod',
        'name' => ['ar' => 'كيبورد ميكانيكي', 'en' => 'Mechanical Keyboard'],
        'sale_price' => 100000, // 1000 EGP
        'cost_price' => 60000, // 600 EGP
        'stock_quantity' => 5,
        'is_published' => true,
    ]);

    $customer = Customer::query()->create([
        'name' => 'Return Buyer',
        'phone' => '01055667788',
        'email' => 'ret@example.com',
        'password' => Hash::make('Secret123!'),
        'is_active' => true,
        'preferred_locale' => 'ar',
    ]);

    $order = Order::query()->create([
        'reference' => 'TQ-RET123',
        'customer_id' => $customer->id,
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'fulfilment' => FulfilmentMethod::Pickup,
        'status' => OrderStatus::Delivered,
        'delivered_at' => now()->subDays(2),
        'subtotal' => 200000,
        'delivery_fee' => 0,
        'total' => 200000,
        'locale' => 'ar',
    ]);
    $item = $order->items()->create([
        'product_id' => $product->id,
        'product_name' => 'كيبورد ميكانيكي',
        'product_slug' => $product->slug,
        'quantity' => 2,
        'unit_price' => 100000,
        'unit_cost_snapshot' => 60000,
        'line_total' => 200000,
    ]);

    $service = app(OrderReturnService::class);
    expect($service->isWithinReturnWindow($order))->toBeTrue();

    // Return 1 of 2 units via customer endpoint
    $this->actingAs($customer, 'customer')
        ->post('/account/orders/TQ-RET123/returns', [
            'reason' => 'لا يناسب الاحتياج',
            'items' => [$item->id => 1],
        ])
        ->assertRedirect('/account/orders/TQ-RET123');

    $ret = OrderReturn::query()->firstOrFail();
    expect($ret->status)->toBe(OrderReturnStatus::Requested)
        ->and($ret->refund_amount)->toBe(100000);

    // Over-returning (requesting 2 more when only 1 remains) must fail.
    expect(fn () => $service->createReturn($order, [$item->id => 2], 'Too many'))
        ->toThrow(LogicException::class);

    // Approve -> Receive (restores 1 unit) -> Refund (does NOT double-restore!)
    $service->transition($ret, OrderReturnStatus::Approved);
    expect($product->fresh()->stock_quantity)->toBe(5);

    $service->transition($ret->fresh(), OrderReturnStatus::Received);
    expect($product->fresh()->stock_quantity)->toBe(6);

    $service->transition($ret->fresh(), OrderReturnStatus::Refunded);
    expect($product->fresh()->stock_quantity)->toBe(6)
        ->and($ret->fresh()->resolved_at)->not->toBeNull();

    // Financial report must reflect net 1 unit sold (1000 EGP revenue, 600 EGP COGS, 400 EGP profit)
    $report = app(BusinessReportsService::class)->build('this_month', null, null, true, 'ar');
    expect($report['sales']['financial']['returned_revenue_piasters'])->toBe(100000)
        ->and($report['sales']['financial']['returned_cogs_piasters'])->toBe(60000)
        ->and($report['sales']['financial']['delivered_merchandise_piasters'])->toBe(100000)
        ->and($report['sales']['financial']['delivered_cogs_piasters'])->toBe(60000)
        ->and($report['sales']['financial']['gross_profit_piasters'])->toBe(40000);

    // After 15 days, customer return window is expired!
    $order->forceFill(['delivered_at' => now()->subDays(15)])->save();
    expect($service->isWithinReturnWindow($order->fresh()))->toBeFalse();
    expect(fn () => $service->createReturn($order->fresh(), [$item->id => 1], 'Late return', enforceWindow: true))
        ->toThrow(LogicException::class);
});

it('enforces default-deny policy on OrderReturn', function (): void {
    $zero = User::factory()->create(['permissions' => [], 'is_super_admin' => false]);
    $clerk = User::factory()->create([
        'permissions' => [AdminPermission::OrderReturnsView->value, AdminPermission::OrderReturnsCreate->value],
        'is_super_admin' => false,
    ]);

    expect($zero->can('viewAny', OrderReturn::class))->toBeFalse()
        ->and($zero->can('create', OrderReturn::class))->toBeFalse()
        ->and($clerk->can('viewAny', OrderReturn::class))->toBeTrue()
        ->and($clerk->can('create', OrderReturn::class))->toBeTrue();
});
