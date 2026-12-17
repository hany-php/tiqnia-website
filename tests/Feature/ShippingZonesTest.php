<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Enums\FulfilmentMethod;
use App\Filament\Resources\OrderResource\Pages\CreateOrder;
use App\Filament\Resources\ShippingZoneResource\Pages\ListShippingZones;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ShippingZone;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Honeypot\EncryptedTime;

function shippingZoneHoneypot(): array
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

function createShippingTestProduct(int $salePricePiasters = 50000): Product
{
    $category = ProductCategory::query()->firstOrCreate(
        ['slug' => 'cameras'],
        ['name' => ['ar' => 'كاميرات', 'en' => 'Cameras'], 'sort_order' => 0, 'is_active' => true],
    );

    return Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'shipping-test-cam-'.uniqid(),
        'barcode' => 'SHP-'.uniqid(),
        'name' => ['ar' => 'كاميرا اختبار الشحن', 'en' => 'Shipping Test Camera'],
        'description' => ['ar' => 'وصف', 'en' => 'Description'],
        'sale_price' => $salePricePiasters,
        'cost_price' => (int) ($salePricePiasters * 0.7),
        'stock_quantity' => 20,
        'is_featured' => false,
        'is_published' => true,
        'sort_order' => 0,
    ]);
}

it('seeds default shipping zones and calculates server-side zone fees and free-shipping thresholds', function (): void {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();

    $sohag = ShippingZone::query()->where('slug', 'sohag-centers')->firstOrFail();
    expect($sohag->fee)->toBe(5000)
        ->and($sohag->free_shipping_threshold)->toBe(200000);

    // Case 1: Subtotal 500 EGP (< 2,000 EGP threshold) => 50 EGP delivery fee charged.
    $cheapProduct = createShippingTestProduct(50000);
    $this->withSession(['store.cart' => [$cheapProduct->id => 1]])
        ->post('/checkout', array_merge(shippingZoneHoneypot(), [
            'name' => 'أحمد علي',
            'phone' => '01012345678',
            'fulfilment' => FulfilmentMethod::TahtaDelivery->value,
            'shipping_zone_id' => $sohag->id,
            'delivery_address' => 'جرجا - شارع المحطة',
            'consent' => '1',
            'delivery_fee' => 0, // Forged client parameter must be ignored.
        ]))
        ->assertRedirect();

    $order1 = Order::query()->latest('id')->firstOrFail();
    expect($order1->shipping_zone_id)->toBe($sohag->id)
        ->and($order1->shipping_zone_name)->toBe('مراكز محافظة سوهاج')
        ->and($order1->delivery_fee)->toBe(5000)
        ->and($order1->total)->toBe(55000);

    // Verify order page renders shipping zone name after phone verification.
    $this->post('/order/'.$order1->reference.'/verify', ['phone' => '01012345678'])
        ->assertRedirect('/order/'.$order1->reference);

    $this->get('/order/'.$order1->reference)
        ->assertOk()
        ->assertSee('مراكز محافظة سوهاج');

    // Case 2: Subtotal 2,500 EGP (>= 2,000 EGP threshold) => Free shipping applied automatically.
    $expensiveProduct = createShippingTestProduct(250000);
    $this->withSession(['store.cart' => [$expensiveProduct->id => 1]])
        ->post('/checkout', array_merge(shippingZoneHoneypot(), [
            'name' => 'أحمد علي',
            'phone' => '01012345678',
            'fulfilment' => FulfilmentMethod::TahtaDelivery->value,
            'shipping_zone_id' => $sohag->id,
            'delivery_address' => 'جرجا - شارع المحطة',
            'consent' => '1',
        ]))
        ->assertRedirect();

    $order2 = Order::query()->latest('id')->firstOrFail();
    expect($order2->delivery_fee)->toBe(0)
        ->and($order2->total)->toBe(250000);

    // Case 3: Pickup ignores shipping zone fee and keeps delivery_fee = 0.
    $this->withSession(['store.cart' => [$cheapProduct->id => 1]])
        ->post('/checkout', array_merge(shippingZoneHoneypot(), [
            'name' => 'أحمد علي',
            'phone' => '01012345678',
            'fulfilment' => FulfilmentMethod::Pickup->value,
            'shipping_zone_id' => $sohag->id,
            'consent' => '1',
        ]))
        ->assertRedirect();

    $order3 = Order::query()->latest('id')->firstOrFail();
    expect($order3->shipping_zone_id)->toBeNull()
        ->and($order3->shipping_zone_name)->toBeNull()
        ->and($order3->delivery_fee)->toBe(0)
        ->and($order3->total)->toBe(50000);
});

it('rejects inactive or unknown shipping zones on checkout', function (): void {
    $this->seed(DatabaseSeeder::class);
    $product = createShippingTestProduct(50000);

    $inactive = ShippingZone::query()->create([
        'slug' => 'disabled-zone',
        'name' => ['ar' => 'منطقة معطلة', 'en' => 'Disabled Zone'],
        'fee' => 10000,
        'is_active' => false,
        'sort_order' => 99,
    ]);

    $this->withSession(['store.cart' => [$product->id => 1]])
        ->post('/checkout', array_merge(shippingZoneHoneypot(), [
            'name' => 'أحمد علي',
            'phone' => '01012345678',
            'fulfilment' => FulfilmentMethod::TahtaDelivery->value,
            'shipping_zone_id' => $inactive->id,
            'delivery_address' => 'العنوان',
            'consent' => '1',
        ]))
        ->assertSessionHasErrors('shipping_zone_id');

    expect(Order::query()->count())->toBe(0);
});

it('enforces shipping_zones.* default-deny permissions and allows manual admin order with zone', function (): void {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();

    $product = createShippingTestProduct(30000);
    $otherGov = ShippingZone::query()->where('slug', 'other-governorates')->firstOrFail();

    $noPerm = User::factory()->withoutPermissions()->create();
    $this->actingAs($noPerm)
        ->get('/admin/shipping-zones')
        ->assertForbidden();

    $viewer = User::factory()->withPermissions([AdminPermission::ShippingZonesView])->create();
    $this->actingAs($viewer);
    Livewire::test(ListShippingZones::class)->assertOk();
    expect($viewer->can('create', ShippingZone::class))->toBeFalse()
        ->and($viewer->can('update', $otherGov))->toBeFalse()
        ->and($viewer->can('delete', $otherGov))->toBeFalse();

    $orderMaker = User::factory()->withPermissions([
        AdminPermission::OrdersView,
        AdminPermission::OrdersCreate,
    ])->create();
    $this->actingAs($orderMaker);

    Livewire::test(CreateOrder::class)
        ->fillForm([
            'name' => 'طلب هاتف مع شحن',
            'phone' => '01099887766',
            'fulfilment' => FulfilmentMethod::TahtaDelivery->value,
            'shipping_zone_id' => $otherGov->id,
            'delivery_address' => 'القاهرة - مدينة نصر',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $manualOrder = Order::query()->latest('id')->firstOrFail();
    expect($manualOrder->shipping_zone_id)->toBe($otherGov->id)
        ->and($manualOrder->delivery_fee)->toBe(9500)
        ->and($manualOrder->total)->toBe(39500);
});
