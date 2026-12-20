<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Models\AbandonedCart;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Spatie\Honeypot\ProtectAgainstSpam;

it('requires explicit consent and phone or email, stores only item IDs, and deletes matching reminders on checkout', function (): void {
    $this->withoutMiddleware(ProtectAgainstSpam::class);

    $category = ProductCategory::query()->create([
        'slug' => 'abd-cat',
        'name' => ['ar' => 'إكسسوارات', 'en' => 'Accessories'],
        'is_active' => true,
    ]);
    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'abd-prod',
        'name' => ['ar' => 'ماوس لاسلكي', 'en' => 'Wireless Mouse'],
        'sale_price' => 15000,
        'stock_quantity' => 5,
        'is_published' => true,
    ]);

    app(CartService::class)->add($product->id, 2);

    // Missing consent is rejected.
    $this->post('/checkout/remind', [
        'contact_phone' => '01011223344',
    ])->assertSessionHasErrors('consent');

    // Missing both phone and email is rejected.
    $this->post('/checkout/remind', [
        'consent' => '1',
    ])->assertSessionHasErrors('abandoned_cart');

    expect(AbandonedCart::query()->count())->toBe(0);

    // Opt-in succeeds and stores only product IDs and quantities (no prices).
    $this->post('/checkout/remind', [
        'customer_name' => 'سارة أحمد',
        'contact_phone' => '01011223344',
        'contact_email' => 'Sara@Example.com',
        'consent' => '1',
    ])->assertRedirect()
        ->assertSessionHas('abandoned_cart_saved');

    $saved = AbandonedCart::query()->first();
    expect($saved)->not->toBeNull()
        ->and($saved->contact_email)->toBe('sara@example.com')
        ->and($saved->cart_items)->toBe([$product->id => 2])
        ->and($saved->totalItemsCount())->toBe(2)
        ->and($saved->consent_accepted_at)->not->toBeNull()
        ->and($saved->whatsappUrl('تقنية'))->toStartWith('https://wa.me/201011223344?text=');

    // Placing an order with matching email/phone deletes the reminder.
    $this->post('/checkout', [
        'name' => 'سارة أحمد',
        'phone' => '+20 10 1122 3344',
        'email' => 'sara@example.com',
        'fulfilment' => 'pickup',
        'consent' => '1',
    ])->assertRedirect();

    expect(AbandonedCart::query()->count())->toBe(0);
});

it('prunes expired abandoned carts and enforces default-deny policy', function (): void {
    $expired = AbandonedCart::query()->create([
        'contact_phone' => '01000000001',
        'cart_items' => [1 => 1],
        'locale' => 'ar',
        'consent_accepted_at' => now()->subDays(31),
        'expires_at' => now()->subDay(),
    ]);

    $fresh = AbandonedCart::query()->create([
        'contact_phone' => '01000000002',
        'cart_items' => [2 => 1],
        'locale' => 'ar',
        'consent_accepted_at' => now(),
        'expires_at' => now()->addDays(29),
    ]);

    Artisan::call('abandoned-carts:prune');

    expect(AbandonedCart::query()->find($expired->id))->toBeNull()
        ->and(AbandonedCart::query()->find($fresh->id))->not->toBeNull();

    $zeroUser = User::factory()->create(['permissions' => [], 'is_super_admin' => false]);
    $viewer = User::factory()->create([
        'permissions' => [AdminPermission::AbandonedCartsView->value],
        'is_super_admin' => false,
    ]);
    $editor = User::factory()->create([
        'permissions' => [
            AdminPermission::AbandonedCartsView->value,
            AdminPermission::AbandonedCartsUpdate->value,
            AdminPermission::AbandonedCartsDelete->value,
        ],
        'is_super_admin' => false,
    ]);

    expect(Gate::forUser($zeroUser)->allows('viewAny', AbandonedCart::class))->toBeFalse()
        ->and(Gate::forUser($zeroUser)->allows('view', $fresh))->toBeFalse()
        ->and(Gate::forUser($viewer)->allows('viewAny', AbandonedCart::class))->toBeTrue()
        ->and(Gate::forUser($viewer)->allows('update', $fresh))->toBeFalse()
        ->and(Gate::forUser($viewer)->allows('delete', $fresh))->toBeFalse()
        ->and(Gate::forUser($editor)->allows('update', $fresh))->toBeTrue()
        ->and(Gate::forUser($editor)->allows('delete', $fresh))->toBeTrue();
});
