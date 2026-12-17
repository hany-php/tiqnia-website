<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Enums\CouponDiscountType;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Filament\Pages\ManageStoreSettings;
use App\Filament\Resources\CouponResource\Pages\CreateCoupon;
use App\Filament\Resources\CouponResource\Pages\ListCoupons;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\CouponService;
use App\Services\OrderPlacementService;
use App\Services\Reports\BusinessReportsService;
use App\Settings\StoreSettings;
use Database\Seeders\DatabaseSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Honeypot\EncryptedTime;

function couponTestHoneypot(): array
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
        'valid_from' => (string) EncryptedTime::create(now()->subSeconds(5)),
    ];
}

function createCouponTestProduct(int $salePrice = 100000, int $costPrice = 60000): Product
{
    $category = ProductCategory::query()->firstOrCreate(
        ['slug' => 'cameras'],
        ['name' => ['ar' => 'كاميرات', 'en' => 'Cameras'], 'sort_order' => 0, 'is_active' => true],
    );

    return Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'coupon-prod-'.uniqid(),
        'barcode' => 'CPN-'.uniqid(),
        'name' => ['ar' => 'منتج اختبار الكوبون', 'en' => 'Coupon Test Product'],
        'description' => ['ar' => 'وصف', 'en' => 'Desc'],
        'sale_price' => $salePrice,
        'cost_price' => $costPrice,
        'stock_quantity' => 50,
        'is_featured' => false,
        'is_published' => true,
        'sort_order' => 0,
    ]);
}

it('applies percentage coupon with max cap on merchandise subtotal only, never shipping fee, and updates reports accurately', function (): void {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();

    $product = createCouponTestProduct(100000, 60000); // 1,000 EGP sale, 600 EGP cost.
    $sohag = ShippingZone::query()->where('slug', 'sohag-centers')->firstOrFail(); // 50 EGP fee, free >= 2000 EGP.

    $coupon = Coupon::query()->create([
        'code' => 'save20',
        'name' => ['ar' => 'خصم 20%', 'en' => 'Save 20%'],
        'discount_type' => CouponDiscountType::Percent,
        'discount_value' => 20, // 20% of 1000 = 200 EGP, capped at 150 EGP.
        'max_discount' => 15000,
        'min_order_subtotal' => 50000,
        'max_uses' => 5,
        'max_uses_per_customer' => 2,
        'is_active' => true,
    ]);

    expect($coupon->code)->toBe('SAVE20');

    // Apply via cart coupon route.
    $this->withSession(['store.cart' => [$product->id => 1]])
        ->post('/cart/coupon', ['coupon_code' => ' save20 '])
        ->assertRedirect()
        ->assertSessionHas('store.coupon_code', 'SAVE20');

    $this->withSession(['store.cart' => [$product->id => 1], 'store.coupon_code' => 'SAVE20'])
        ->get('/checkout')
        ->assertOk()
        ->assertSee('SAVE20');

    // Checkout applies 150 EGP cap discount on 1000 EGP subtotal, plus 50 EGP shipping = 900 EGP total.
    $this->withSession(['store.cart' => [$product->id => 1], 'store.coupon_code' => 'SAVE20'])
        ->post('/checkout', array_merge(couponTestHoneypot(), [
            'name' => 'محمود حسن',
            'phone' => '01055443322',
            'fulfilment' => FulfilmentMethod::TahtaDelivery->value,
            'shipping_zone_id' => $sohag->id,
            'delivery_address' => 'جرجا',
            'consent' => '1',
            'discount_amount' => 99999, // Forged client param ignored.
        ]))
        ->assertRedirect();

    $order = Order::query()->latest('id')->firstOrFail();
    expect($order->coupon_id)->toBe($coupon->id)
        ->and($order->coupon_code)->toBe('SAVE20')
        ->and($order->subtotal)->toBe(100000)
        ->and($order->discount_amount)->toBe(15000)
        ->and($order->delivery_fee)->toBe(5000)
        ->and($order->total)->toBe(90000)
        ->and($coupon->fresh()->used_count)->toBe(1);

    // Mark delivered and check BusinessReportsService gross profit deducts coupon discount (850 - 600 = 250 EGP).
    $order->forceFill(['status' => OrderStatus::Delivered])->save();

    $report = app(BusinessReportsService::class)->build('today', null, null, true, 'ar');
    expect($report['sales']['delivered_discounts_piasters'])->toBe(15000)
        ->and($report['sales']['financial']['delivered_merchandise_piasters'])->toBe(85000)
        ->and($report['sales']['financial']['delivered_cogs_piasters'])->toBe(60000)
        ->and($report['sales']['financial']['gross_profit_piasters'])->toBe(25000);
});

it('enforces usage limits, min subtotal, expiry, uniform invalid messages, and restores usage once on cancel', function (): void {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();

    $product = createCouponTestProduct(40000, 20000);

    $limited = Coupon::query()->create([
        'code' => 'ONCEONLY',
        'name' => ['ar' => 'مرة واحدة', 'en' => 'Once'],
        'discount_type' => CouponDiscountType::Fixed,
        'discount_value' => 10000,
        'min_order_subtotal' => 30000,
        'max_uses' => 1,
        'max_uses_per_customer' => 1,
        'is_active' => true,
    ]);

    $expired = Coupon::query()->create([
        'code' => 'EXPIRED',
        'name' => ['ar' => 'منتهي', 'en' => 'Expired'],
        'discount_type' => CouponDiscountType::Fixed,
        'discount_value' => 5000,
        'expires_at' => now()->subDay(),
        'is_active' => true,
    ]);

    // Expired vs unknown give identical non-enumerable message.
    $this->withSession(['store.cart' => [$product->id => 1]])
        ->post('/cart/coupon', ['coupon_code' => 'EXPIRED'])
        ->assertSessionHasErrors('coupon_code');

    $this->withSession(['store.cart' => [$product->id => 1]])
        ->post('/cart/coupon', ['coupon_code' => 'DOESNOTEXIST'])
        ->assertSessionHasErrors('coupon_code');

    // First order succeeds and uses the only slot.
    $placement = app(OrderPlacementService::class);
    $order = $placement->place([
        'name' => 'سارة أحمد',
        'phone' => '01011112222',
        'fulfilment' => FulfilmentMethod::Pickup,
        'coupon_code' => 'ONCEONLY',
        'locale' => 'ar',
    ], [$product->id => 1]);

    expect($limited->fresh()->used_count)->toBe(1)
        ->and($order->total)->toBe(30000);

    // Second checkout attempt with exhausted code fails cleanly.
    $this->withSession(['store.cart' => [$product->id => 1], 'store.coupon_code' => 'ONCEONLY'])
        ->post('/checkout', array_merge(couponTestHoneypot(), [
            'name' => 'عميل آخر',
            'phone' => '01033334444',
            'fulfilment' => FulfilmentMethod::Pickup->value,
            'consent' => '1',
        ]))
        ->assertSessionHasErrors('coupon_code');

    // Cancelling the order restores coupon usage exactly once, even if cancel() is called twice.
    $placement->cancel($order);
    $placement->cancel($order->fresh());

    expect($limited->fresh()->used_count)->toBe(0);
});

it('enforces coupons.* default-deny permissions in Filament', function (): void {
    $this->seed(DatabaseSeeder::class);

    $coupon = Coupon::query()->create([
        'code' => 'ADMIN10',
        'name' => ['ar' => 'خصم', 'en' => 'Discount'],
        'discount_type' => CouponDiscountType::Percent,
        'discount_value' => 10,
        'is_active' => true,
    ]);

    $noPerm = User::factory()->withoutPermissions()->create();
    $this->actingAs($noPerm)
        ->get('/admin/coupons')
        ->assertForbidden();

    $viewer = User::factory()->withPermissions([AdminPermission::CouponsView])->create();
    $this->actingAs($viewer);
    Livewire::test(ListCoupons::class)->assertOk();
    expect($viewer->can('create', Coupon::class))->toBeFalse()
        ->and($viewer->can('update', $coupon))->toBeFalse()
        ->and($viewer->can('delete', $coupon))->toBeFalse();
});

it('configures coupon code prefix in StoreSettings, auto-generates unique codes, and saves product-scoped coupons in Filament', function (): void {
    $this->seed(DatabaseSeeder::class);

    $productA = createCouponTestProduct(50000, 30000);
    $productB = createCouponTestProduct(70000, 40000);

    $admin = User::factory()->withPermissions(AdminPermission::cases())->create();
    $this->actingAs($admin);

    // 1. Update coupon prefix in ManageStoreSettings.
    Livewire::test(ManageStoreSettings::class)
        ->fillForm(['coupon_code_prefix' => 'tahta-'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(StoreSettings::class)->resolvedCouponPrefix())->toBe('TAHTA-');

    // 2. Service generates unique codes honoring prefix (and empty prefix fallback).
    $generated = app(CouponService::class)->generateUniqueCode();
    expect($generated)->toStartWith('TAHTA-')
        ->and(strlen($generated))->toBeGreaterThan(strlen('TAHTA-'));

    // 3. CreateCoupon pre-fills an auto-generated code and supports regenerating + product scoping.
    $component = Livewire::test(CreateCoupon::class);
    $initialCode = (string) $component->get('data.code');
    expect($initialCode)->toStartWith('TAHTA-');

    $component->callAction(TestAction::make('generateCouponCode')->schemaComponent('code', schema: 'form'));
    $regeneratedCode = (string) $component->get('data.code');
    expect($regeneratedCode)->toStartWith('TAHTA-')
        ->and($regeneratedCode)->not->toBe($initialCode);

    $component
        ->fillForm([
            'code' => $regeneratedCode,
            'name' => 'خصم خاص لمنتج محدد',
            'discount_type' => CouponDiscountType::Percent->value,
            'discount_value' => 20,
            'min_order_subtotal' => 0,
            'applies_to_all_products' => false,
            'products' => [$productA->id],
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    /** @var Coupon $saved */
    $saved = Coupon::query()->where('code', $regeneratedCode)->firstOrFail();
    expect($saved->applies_to_all_products)->toBeFalse()
        ->and($saved->products()->pluck('products.id')->all())->toBe([$productA->id]);
});

it('scopes product-specific coupons strictly to eligible cart items for discount and minimum subtotal checks', function (): void {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();

    $eligible = createCouponTestProduct(20000, 10000);   // 200 EGP
    $other = createCouponTestProduct(100000, 60000);     // 1000 EGP

    // Requires 300 EGP worth of eligible items and gives 10% off ONLY eligible items.
    $scoped = Coupon::query()->create([
        'code' => 'TARGET10',
        'name' => ['ar' => 'خصم منتج محدد', 'en' => 'Targeted 10%'],
        'discount_type' => CouponDiscountType::Percent,
        'discount_value' => 10,
        'min_order_subtotal' => 30000, // 300 EGP
        'applies_to_all_products' => false,
        'is_active' => true,
    ]);
    $scoped->products()->sync([$eligible->id]);

    // 1. Cart with ONLY non-eligible product is rejected.
    $this->withSession(['store.cart' => [$other->id => 1]])
        ->post('/cart/coupon', ['coupon_code' => 'TARGET10'])
        ->assertSessionHasErrors('coupon_code');

    // 2. Cart with 1x eligible (200 EGP) + 1x other (1000 EGP) = 1200 EGP total,
    //    but eligible subtotal is 200 EGP (< 300 EGP min) -> rejected!
    $this->withSession(['store.cart' => [$eligible->id => 1, $other->id => 1]])
        ->post('/cart/coupon', ['coupon_code' => 'TARGET10'])
        ->assertSessionHasErrors('coupon_code');

    // 3. Cart with 2x eligible (400 EGP >= 300 EGP min) + 1x other (1000 EGP) = 1400 EGP total.
    //    10% discount applies ONLY to the 400 EGP eligible subtotal -> 40 EGP (4000 piasters), NOT 140 EGP.
    $this->withSession(['store.cart' => [$eligible->id => 2, $other->id => 1]])
        ->post('/cart/coupon', ['coupon_code' => 'TARGET10'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('store.coupon_code', 'TARGET10');

    // Checkout places order cleanly with exact scoped discount (1400 - 40 = 1360 EGP = 136000 piasters).
    $this->withSession(['store.cart' => [$eligible->id => 2, $other->id => 1], 'store.coupon_code' => 'TARGET10'])
        ->post('/checkout', array_merge(couponTestHoneypot(), [
            'name' => 'أحمد علي',
            'phone' => '01099887766',
            'fulfilment' => FulfilmentMethod::Pickup->value,
            'consent' => '1',
        ]))
        ->assertRedirect();

    $order = Order::query()->latest('id')->firstOrFail();
    expect($order->coupon_id)->toBe($scoped->id)
        ->and($order->subtotal)->toBe(140000)
        ->and($order->discount_amount)->toBe(4000)
        ->and($order->total)->toBe(136000);
});
