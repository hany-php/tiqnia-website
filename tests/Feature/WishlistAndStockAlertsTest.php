<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Enums\FulfilmentMethod;
use App\Filament\Resources\StockAlertResource\Pages\ListStockAlerts;
use App\Mail\BackInStockMail;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\StockAlert;
use App\Models\User;
use App\Services\OrderPlacementService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Honeypot\EncryptedTime;

function stockAlertHoneypot(): array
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

function createWishlistTestProduct(int $stock = 5): Product
{
    $category = ProductCategory::query()->firstOrCreate(
        ['slug' => 'cameras'],
        ['name' => ['ar' => 'كاميرات', 'en' => 'Cameras'], 'sort_order' => 0, 'is_active' => true],
    );

    return Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'wish-prod-'.uniqid(),
        'barcode' => 'WSH-'.uniqid(),
        'name' => ['ar' => 'كاميرا مفضلة', 'en' => 'Wishlist Camera'],
        'description' => ['ar' => 'وصف', 'en' => 'Desc'],
        'sale_price' => 45000,
        'cost_price' => 30000,
        'stock_quantity' => $stock,
        'is_featured' => false,
        'is_published' => true,
        'sort_order' => 0,
    ]);
}

it('toggles wishlist for guests via AJAX, merges into customer DB on login, and enforces noindex', function (): void {
    $this->seed(DatabaseSeeder::class);
    $product = createWishlistTestProduct(5);

    // Guest AJAX toggle adds item to session wishlist.
    $this->postJson('/wishlist/toggle', ['product_id' => $product->id])
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'wishlisted' => true,
            'count' => 1,
        ]);

    $this->get('/wishlist')
        ->assertOk()
        ->assertSee('كاميرا مفضلة')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    // Logging in merges guest wishlist into customer_wishlists table.
    $customer = Customer::query()->create([
        'name' => 'عميل مفضلة',
        'phone' => '01099112233',
        'email' => 'wish@example.com',
        'password' => 'SecretPass123!',
        'is_active' => true,
        'consent_accepted_at' => now(),
    ]);

    $this->post('/account/login', array_merge(stockAlertHoneypot(), [
        'login' => 'wish@example.com',
        'password' => 'SecretPass123!',
    ]))->assertRedirect('/account');

    expect($customer->wishlistItems()->where('product_id', $product->id)->exists())->toBeTrue();

    $this->actingAs($customer, 'customer')
        ->get('/account/wishlist')
        ->assertOk()
        ->assertSee('كاميرا مفضلة');
});

it('subscribes to back-in-stock alerts, notifies once when restocked or order cancelled, and supports unsubscribe', function (): void {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();

    $outProduct = createWishlistTestProduct(0);
    $inStockProduct = createWishlistTestProduct(3);

    // In-stock product page does not render back-in-stock box, and rejects subscription.
    $this->get('/shop/'.$inStockProduct->slug)
        ->assertOk()
        ->assertDontSee('data-testid="back-in-stock-box"', false);
    $this->post('/stock-alerts', array_merge(stockAlertHoneypot(), [
        'product_id' => $inStockProduct->id,
        'email' => 'alert@example.com',
        'consent' => '1',
    ]))->assertSessionHasErrors('product_id');

    // Out-of-stock product page renders back-in-stock box; valid submission saves alert.
    $this->get('/shop/'.$outProduct->slug)
        ->assertOk()
        ->assertSee('data-testid="back-in-stock-box"', false);

    $this->from('/shop/'.$outProduct->slug)
        ->post('/stock-alerts', array_merge(stockAlertHoneypot(), [
            'product_id' => $outProduct->id,
            'email' => 'Alert@Example.com ',
            'consent' => '1',
        ]))
        ->assertRedirect('/shop/'.$outProduct->slug)
        ->assertSessionHas('stock_alert_success');

    $alert = StockAlert::query()->where('product_id', $outProduct->id)->firstOrFail();
    expect($alert->email)->toBe('alert@example.com')
        ->and($alert->notified_at)->toBeNull();

    // Restocking product from 0 -> 5 triggers BackInStockMail once.
    $outProduct->forceFill(['stock_quantity' => 5])->save();

    Mail::assertSent(BackInStockMail::class, 1);
    expect($alert->fresh()->notified_at)->not->toBeNull();

    // Updating stock again (5 -> 8) does not resend already-notified alert.
    $outProduct->forceFill(['stock_quantity' => 8])->save();
    Mail::assertSent(BackInStockMail::class, 1);

    // Order cancellation restoring last item from 0 -> 1 also triggers pending alert!
    $lastItemProduct = createWishlistTestProduct(1);
    $order = app(OrderPlacementService::class)->place([
        'name' => 'عميل',
        'phone' => '01012340000',
        'fulfilment' => FulfilmentMethod::Pickup,
        'locale' => 'en',
    ], [$lastItemProduct->id => 1]);

    expect($lastItemProduct->fresh()->stock_quantity)->toBe(0);

    $this->post('/en/stock-alerts', array_merge(stockAlertHoneypot(), [
        'product_id' => $lastItemProduct->id,
        'email' => 'second@example.com',
        'consent' => '1',
    ]))->assertRedirect();

    app(OrderPlacementService::class)->cancel($order);
    Mail::assertSent(BackInStockMail::class, 2);

    // Unsubscribe link deletes alert cleanly.
    $secondAlert = StockAlert::query()->where('email', 'second@example.com')->firstOrFail();
    $this->get('/en/stock-alerts/unsubscribe/'.$secondAlert->unsubscribe_token)
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    expect(StockAlert::query()->whereKey($secondAlert->id)->exists())->toBeFalse();
});

it('enforces stock_alerts.* default-deny permissions in Filament', function (): void {
    $this->seed(DatabaseSeeder::class);

    $noPerm = User::factory()->withoutPermissions()->create();
    $this->actingAs($noPerm)
        ->get('/admin/stock-alerts')
        ->assertForbidden();

    $viewer = User::factory()->withPermissions([AdminPermission::StockAlertsView])->create();
    $this->actingAs($viewer);
    Livewire::test(ListStockAlerts::class)->assertOk();
    expect($viewer->can('create', StockAlert::class))->toBeFalse();
});
