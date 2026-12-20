<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductReview;
use App\Models\User;
use App\Services\JsonLdBuilder;
use App\Services\SiteShellData;
use Illuminate\Support\Facades\Hash;
use Spatie\Honeypot\ProtectAgainstSpam;

function makePhase14Category(): ProductCategory
{
    return ProductCategory::query()->create([
        'slug' => 'cameras-p14-'.uniqid(),
        'name' => ['ar' => 'كاميرات مراقبة', 'en' => 'Security Cameras'],
        'is_active' => true,
        'sort_order' => 1,
    ]);
}

function makePhase14Product(ProductCategory $category, array $overrides = []): Product
{
    return Product::query()->create(array_merge([
        'product_category_id' => $category->id,
        'slug' => 'prod-'.uniqid(),
        'name' => ['ar' => 'كاميرا داهوا 5 ميجا', 'en' => 'Dahua 5MP Camera'],
        'description' => ['ar' => 'وصف المنتج التجريبي', 'en' => 'Sample product description'],
        'sale_price' => 100000, // 1000.00 EGP
        'cost_price' => 77777, // Secret cost price (must never appear in HTML)
        'stock_quantity' => 10,
        'is_published' => true,
        'sort_order' => 1,
    ], $overrides));
}

it('displays active compare-at discounts and flash countdown, hides expired discounts, and never leaks cost_price', function (): void {
    $category = makePhase14Category();

    $onSale = makePhase14Product($category, [
        'slug' => 'flash-camera',
        'sale_price' => 80000,
        'compare_at_price' => 100000,
        'sale_ends_at' => now()->addHours(12),
        'warranty_months' => 24,
        'cost_price' => 456789,
    ]);

    $otherCategory = makePhase14Category();
    $expiredSale = makePhase14Product($otherCategory, [
        'slug' => 'expired-camera',
        'sale_price' => 80000,
        'compare_at_price' => 100000,
        'sale_ends_at' => now()->subHour(),
    ]);

    expect($onSale->hasActiveDiscount())->toBeTrue()
        ->and($onSale->discountPercent())->toBe(20)
        ->and($onSale->hasFlashCountdown())->toBeTrue()
        ->and($expiredSale->hasActiveDiscount())->toBeFalse()
        ->and($expiredSale->discountPercent())->toBe(0)
        ->and($expiredSale->hasFlashCountdown())->toBeFalse();

    $response = $this->get('/shop/flash-camera')->assertOk();
    $response->assertSee('-20%')
        ->assertSee('data-tiqnia-countdown', false)
        ->assertSee('24')
        ->assertDontSee('456789')
        ->assertDontSee('4567.89');

    $this->get('/shop/expired-camera')
        ->assertOk()
        ->assertDontSee('-20%')
        ->assertDontSee('data-tiqnia-countdown', false);
});

it('keeps submitted reviews pending until approved, escapes XSS, computes verified buyer server-side, and emits JSON-LD ratings', function (): void {
    $category = makePhase14Category();
    $product = makePhase14Product($category, ['slug' => 'reviewed-cam']);

    $customer = Customer::query()->create([
        'name' => 'Verified Buyer',
        'phone' => '01012345678',
        'email' => 'buyer@example.com',
        'password' => Hash::make('Secret123!'),
        'is_active' => true,
        'preferred_locale' => 'ar',
    ]);

    $order = Order::query()->create([
        'reference' => 'TQ-REV123',
        'customer_id' => $customer->id,
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'fulfilment' => FulfilmentMethod::Pickup,
        'status' => OrderStatus::Delivered,
        'subtotal' => 100000,
        'delivery_fee' => 0,
        'total' => 100000,
        'locale' => 'ar',
    ]);
    $order->items()->create([
        'product_id' => $product->id,
        'product_name' => 'كاميرا داهوا 5 ميجا',
        'product_slug' => $product->slug,
        'quantity' => 1,
        'unit_price' => 100000,
        'line_total' => 100000,
    ]);

    $this->actingAs($customer, 'customer')
        ->withoutMiddleware(ProtectAgainstSpam::class)
        ->post('/shop/'.$product->slug.'/reviews', [
            'author_name' => 'أحمد علي',
            'rating' => 5,
            'title' => 'ممتازة جداً',
            'body' => 'جودة الصورة ممتازة <script>alert(1)</script> وأنصح بها بشدة.',
            // Tampered fields must be ignored server-side:
            'is_approved' => true,
            'is_verified_buyer' => false,
        ])
        ->assertRedirect();

    $review = ProductReview::query()->firstOrFail();
    expect($review->is_approved)->toBeFalse()
        ->and($review->is_verified_buyer)->toBeTrue()
        ->and($review->ip_hash)->not->toBeNull();

    $product->refresh();
    expect($product->approved_reviews_count)->toBe(0);

    // Hidden while pending
    $this->get('/shop/'.$product->slug)
        ->assertOk()
        ->assertDontSee('ممتازة جداً');

    // Approve + reply updates product rating aggregates & renders escaped HTML
    $review->forceFill([
        'is_approved' => true,
        'admin_reply' => 'شكراً لتقييمك الكريم!',
    ])->save();

    $product->refresh();
    expect($product->approved_reviews_count)->toBe(1)
        ->and((float) $product->approved_reviews_avg)->toBe(5.0);

    $this->get('/shop/'.$product->slug)
        ->assertOk()
        ->assertSee('ممتازة جداً')
        ->assertSee('شكراً لتقييمك الكريم!')
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertSee('"aggregateRating"', false);

    $shell = app(SiteShellData::class)->build('ar', '/shop/'.$product->slug);
    $schema = app(JsonLdBuilder::class)->product($product, $shell, 'http://localhost:8080', 'ar');
    expect($schema['aggregateRating']['reviewCount'])->toBe(1)
        ->and($schema['aggregateRating']['ratingValue'])->toBe('5.00')
        ->and($schema['review'])->toHaveCount(1);

    // Non-buyer cannot forge verified buyer flag
    auth('customer')->logout();
    $this->withoutMiddleware(ProtectAgainstSpam::class)
        ->post('/shop/'.$product->slug.'/reviews', [
            'author_name' => 'Guest User',
            'rating' => 3,
            'body' => 'تجربة متوسطة ولكن الشحن جيد عموماً.',
            'is_verified_buyer' => true,
        ])
        ->assertRedirect();

    $guestReview = ProductReview::query()->where('author_name', 'Guest User')->firstOrFail();
    expect($guestReview->is_verified_buyer)->toBeFalse()
        ->and($guestReview->is_approved)->toBeFalse();
});

it('enforces default-deny policy on ProductReview', function (): void {
    $zeroUser = User::factory()->create(['permissions' => [], 'is_super_admin' => false]);
    $moderator = User::factory()->create([
        'permissions' => [AdminPermission::ProductReviewsView->value, AdminPermission::ProductReviewsUpdate->value],
        'is_super_admin' => false,
    ]);

    $category = makePhase14Category();
    $product = makePhase14Product($category);
    $review = ProductReview::query()->create([
        'product_id' => $product->id,
        'author_name' => 'Reviewer',
        'rating' => 4,
        'body' => 'Good product overall with solid build.',
    ]);

    expect($zeroUser->can('viewAny', ProductReview::class))->toBeFalse()
        ->and($zeroUser->can('update', $review))->toBeFalse()
        ->and($zeroUser->can('delete', $review))->toBeFalse()
        ->and($moderator->can('viewAny', ProductReview::class))->toBeTrue()
        ->and($moderator->can('update', $review))->toBeTrue()
        ->and($moderator->can('delete', $review))->toBeFalse()
        ->and($moderator->can('create', ProductReview::class))->toBeFalse();
});
