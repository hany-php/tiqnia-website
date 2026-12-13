<?php

declare(strict_types=1);

use App\Console\Commands\AnonymizeOldOrdersCommand;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Artisan;

it('renders bilingual return, exchange, and warranty policy pages and includes them in sitemap and checkout', function (): void {
    $this->seed(DatabaseSeeder::class);

    $this->get('/return-policy')
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('181')
        ->assertSee('14');

    $this->get('/en/return-policy')
        ->assertOk()
        ->assertSee('dir="ltr"', false)
        ->assertSee('Return, Exchange')
        ->assertSee('181');

    // Privacy policy discloses both contact inquiries (24m) and store orders (36m).
    $this->get('/privacy')
        ->assertOk()
        ->assertSee('36')
        ->assertSee('المتجر');

    $this->get('/en/privacy')
        ->assertOk()
        ->assertSee('36')
        ->assertSee('Store orders');

    // Sitemap includes /return-policy in both locales.
    $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
    expect($xml)
        ->toContain('/return-policy')
        ->toContain('/en/return-policy');

    // Checkout displays both Privacy Policy and Return Policy links.
    $category = ProductCategory::query()->create([
        'slug' => 'policy-test-cat',
        'name' => ['ar' => 'تصنيف اختبار', 'en' => 'Test Cat'],
        'is_visible' => true,
        'sort_order' => 1,
    ]);

    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'sku' => 'POL-001',
        'slug' => 'policy-test-product',
        'name' => ['ar' => 'جهاز اختبار', 'en' => 'Test Device'],
        'sale_price' => 150000,
        'stock_quantity' => 5,
        'is_published' => true,
    ]);

    $this->withSession(['store.cart' => [$product->id => 1]])
        ->get('/checkout')
        ->assertOk()
        ->assertSee('href="/privacy"', false)
        ->assertSee('href="/return-policy"', false)
        ->assertSee('data-testid="checkout-return-policy-link"', false);

    $this->withSession(['store.cart' => [$product->id => 1]])
        ->get('/en/checkout')
        ->assertOk()
        ->assertSee('href="/en/privacy"', false)
        ->assertSee('href="/en/return-policy"', false)
        ->assertSee('data-testid="checkout-return-policy-link"', false);
});

it('anonymizes personal contact fields only on old terminal orders while preserving accounting totals and active orders', function (): void {
    $oldDelivered = Order::query()->create([
        'reference' => 'TQ-OLD001',
        'customer_name' => 'أحمد قديم',
        'customer_phone' => '+201001112233',
        'customer_email' => 'old@example.com',
        'delivery_address' => 'شارع النيل، طهطا',
        'fulfilment' => FulfilmentMethod::TahtaDelivery,
        'status' => OrderStatus::Delivered,
        'subtotal' => 250000,
        'delivery_fee' => 3000,
        'total' => 253000,
        'locale' => 'ar',
    ]);
    Order::query()->whereKey($oldDelivered->id)->update(['created_at' => now()->subMonths(40)]);

    $oldOpen = Order::query()->create([
        'reference' => 'TQ-OPEN01',
        'customer_name' => 'عميل مفتوح',
        'customer_phone' => '+201009998877',
        'customer_email' => 'open@example.com',
        'delivery_address' => 'طهطا',
        'fulfilment' => FulfilmentMethod::Pickup,
        'status' => OrderStatus::Confirmed,
        'subtotal' => 100000,
        'delivery_fee' => 0,
        'total' => 100000,
        'locale' => 'ar',
    ]);
    Order::query()->whereKey($oldOpen->id)->update(['created_at' => now()->subMonths(40)]);

    $recentDelivered = Order::query()->create([
        'reference' => 'TQ-NEW001',
        'customer_name' => 'عميل حديث',
        'customer_phone' => '+201005556677',
        'customer_email' => 'recent@example.com',
        'delivery_address' => 'طهطا',
        'fulfilment' => FulfilmentMethod::Pickup,
        'status' => OrderStatus::Delivered,
        'subtotal' => 90000,
        'delivery_fee' => 0,
        'total' => 90000,
        'locale' => 'ar',
    ]);

    // Dry run must leave all records untouched.
    expect(Artisan::call('orders:anonymize-old', ['--months' => 36, '--dry-run' => true]))->toBe(0);
    expect($oldDelivered->fresh()?->customer_name)->toBe('أحمد قديم');

    // Real execution anonymizes only old terminal order, keeping financial totals intact.
    expect(Artisan::call('orders:anonymize-old', ['--months' => 36]))->toBe(0);

    $oldDelivered->refresh();
    $oldOpen->refresh();
    $recentDelivered->refresh();

    expect($oldDelivered->customer_name)->toBe(AnonymizeOldOrdersCommand::ANONYMIZED_NAME)
        ->and($oldDelivered->customer_phone)->toBe(AnonymizeOldOrdersCommand::ANONYMIZED_PHONE)
        ->and($oldDelivered->customer_email)->toBeNull()
        ->and($oldDelivered->delivery_address)->toBeNull()
        ->and($oldDelivered->reference)->toBe('TQ-OLD001')
        ->and($oldDelivered->total)->toBe(253000)
        ->and($oldOpen->customer_name)->toBe('عميل مفتوح')
        ->and($recentDelivered->customer_name)->toBe('عميل حديث');
});
