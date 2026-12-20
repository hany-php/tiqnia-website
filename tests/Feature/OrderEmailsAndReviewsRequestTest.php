<?php

declare(strict_types=1);

use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Mail\OrderReviewRequestMail;
use App\Mail\OrderStatusChangedMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\OrderCustomerMailer;
use App\Services\OrderPlacementService;
use Illuminate\Support\Facades\Mail;

it('sends status change email once per transition and skips orders without email', function (): void {
    Mail::fake();

    $orderWithEmail = Order::query()->create([
        'reference' => 'TQ-EML001',
        'customer_name' => 'أحمد علي',
        'customer_phone' => '01012345678',
        'customer_email' => 'customer@example.com',
        'fulfilment' => FulfilmentMethod::Pickup,
        'status' => OrderStatus::New,
        'subtotal' => 10000,
        'delivery_fee' => 0,
        'total' => 10000,
        'locale' => 'ar',
    ]);

    $orderNoEmail = Order::query()->create([
        'reference' => 'TQ-EML002',
        'customer_name' => 'عميل بدون بريد',
        'customer_phone' => '01012345679',
        'customer_email' => null,
        'fulfilment' => FulfilmentMethod::Pickup,
        'status' => OrderStatus::New,
        'subtotal' => 10000,
        'delivery_fee' => 0,
        'total' => 10000,
        'locale' => 'ar',
    ]);

    $placement = app(OrderPlacementService::class);
    $placement->confirm($orderWithEmail);
    $placement->confirm($orderNoEmail);

    Mail::assertSent(OrderStatusChangedMail::class, 1);
    Mail::assertSent(OrderStatusChangedMail::class, static fn (OrderStatusChangedMail $mail): bool => $mail->hasTo('customer@example.com') && $mail->order->status === OrderStatus::Confirmed);

    // Updating to OutForDelivery fires again with tracking info.
    $orderWithEmail->fresh()->forceFill([
        'carrier_name' => 'Bosta',
        'tracking_number' => 'BST-77',
        'status' => OrderStatus::OutForDelivery,
    ])->save();

    Mail::assertSent(OrderStatusChangedMail::class, 2);
});

it('dispatches post-delivery review requests only once after 3 days', function (): void {
    Mail::fake();

    $category = ProductCategory::query()->create([
        'slug' => 'rev-req-cat',
        'name' => ['ar' => 'منتجات', 'en' => 'Products'],
        'is_active' => true,
    ]);
    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'rev-req-prod',
        'name' => ['ar' => 'سماعة بلوتوث', 'en' => 'Bluetooth Headset'],
        'sale_price' => 25000,
        'stock_quantity' => 5,
        'is_published' => true,
    ]);

    $eligible = Order::query()->create([
        'reference' => 'TQ-RRQ001',
        'customer_name' => 'Eligible Buyer',
        'customer_phone' => '01099887766',
        'customer_email' => 'eligible@example.com',
        'fulfilment' => FulfilmentMethod::Pickup,
        'status' => OrderStatus::Delivered,
        'delivered_at' => now()->subDays(4),
        'subtotal' => 25000,
        'delivery_fee' => 0,
        'total' => 25000,
        'locale' => 'ar',
    ]);
    $eligible->items()->create([
        'product_id' => $product->id,
        'product_name' => 'سماعة بلوتوث',
        'product_slug' => $product->slug,
        'quantity' => 1,
        'unit_price' => 25000,
        'line_total' => 25000,
    ]);

    $tooRecent = Order::query()->create([
        'reference' => 'TQ-RRQ002',
        'customer_name' => 'Recent Buyer',
        'customer_phone' => '01099887755',
        'customer_email' => 'recent@example.com',
        'fulfilment' => FulfilmentMethod::Pickup,
        'status' => OrderStatus::Delivered,
        'delivered_at' => now()->subDay(),
        'subtotal' => 25000,
        'delivery_fee' => 0,
        'total' => 25000,
        'locale' => 'ar',
    ]);
    $tooRecent->items()->create([
        'product_id' => $product->id,
        'product_name' => 'سماعة بلوتوث',
        'product_slug' => $product->slug,
        'quantity' => 1,
        'unit_price' => 25000,
        'line_total' => 25000,
    ]);

    $mailer = app(OrderCustomerMailer::class);
    expect($mailer->dispatchPendingReviewRequests())->toBe(1);
    expect($mailer->dispatchPendingReviewRequests())->toBe(0); // Idempotent

    Mail::assertSent(OrderReviewRequestMail::class, 1);
    Mail::assertSent(OrderReviewRequestMail::class, static fn (OrderReviewRequestMail $mail): bool => $mail->hasTo('eligible@example.com'));
    expect($eligible->fresh()->review_requested_at)->not->toBeNull()
        ->and($tooRecent->fresh()->review_requested_at)->toBeNull();
});
