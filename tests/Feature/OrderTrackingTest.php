<?php

declare(strict_types=1);

use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\SiteLinkCatalog;
use Spatie\Honeypot\ProtectAgainstSpam;

it('tracks orders safely by reference, phone, or tracking number without leaking PII and links from navbar and footer', function (): void {
    $this->withoutMiddleware(ProtectAgainstSpam::class);

    $order = Order::query()->create([
        'reference' => 'TQ-TRK789',
        'customer_name' => 'Secret Customer Name',
        'customer_phone' => '01099887711',
        'customer_email' => 'secret-track@example.com',
        'delivery_address' => 'Secret Street Address 42',
        'fulfilment' => FulfilmentMethod::TahtaDelivery,
        'status' => OrderStatus::OutForDelivery,
        'carrier_name' => 'Bosta',
        'tracking_number' => 'BST-998877',
        'shipped_at' => now(),
        'subtotal' => 20000,
        'delivery_fee' => 3000,
        'total' => 23000,
        'locale' => 'ar',
    ]);

    // Public pages link to track-order, warranty, and bundles.
    $page = $this->get('/track-order')->assertOk();
    $page->assertSee(__('ui.track_order_page_title'))
        ->assertSee('data-testid="navbar-track-order-link"', false)
        ->assertSee('data-testid="footer-track-order-link"', false)
        ->assertSee('data-testid="footer-warranty-link"', false)
        ->assertSee('data-testid="footer-bundles-link"', false);

    // Lookup by exact order reference shows masked ref + status + tracking + verify link, ZERO PII.
    $byRef = $this->post('/track-order', ['query' => 'TQ-TRK789'])->assertOk();
    $byRef->assertSee('TQ-***789')
        ->assertSee('Bosta')
        ->assertSee('BST-998877')
        ->assertSee('/order/TQ-TRK789')
        ->assertDontSee('ui.')
        ->assertDontSee('Secret Customer Name')
        ->assertDontSee('secret-track@example.com')
        ->assertDontSee('Secret Street Address 42');

    // Lookup by phone finds the order with normalized +20 prefix, masked ref, ZERO tracking/PII leak.
    $byPhone = $this->post('/track-order', ['query' => '+20 10 9988 7711'])->assertOk();
    $byPhone->assertSee('TQ-***789')
        ->assertSee($order->status->getLabel())
        ->assertDontSee('Secret Customer Name')
        ->assertDontSee('Secret Street Address 42')
        ->assertDontSee('BST-998877');

    // Lookup by courier tracking number works case-insensitively with ZERO PII.
    $byTracking = $this->post('/track-order', ['query' => 'bst-998877'])->assertOk();
    $byTracking->assertSee('TQ-***789')
        ->assertSee('Bosta')
        ->assertDontSee('Secret Customer Name');

    // English route works cleanly.
    $this->get('/en/track-order')
        ->assertOk()
        ->assertSee('Track Your Order');

    // SiteLinkCatalog exposes /track-order, /warranty, and /bundles under core.
    $coreLinks = SiteLinkCatalog::optionsForType('core', 'ar');
    expect($coreLinks)->toHaveKey('/track-order')
        ->and($coreLinks)->toHaveKey('/warranty')
        ->and($coreLinks)->toHaveKey('/bundles');
});

it('rate limits public order tracking lookups', function (): void {
    $this->withoutMiddleware(ProtectAgainstSpam::class);

    for ($i = 0; $i < 10; $i++) {
        $this->post('/track-order', ['query' => 'TQ-NONE0'.$i]);
    }

    $this->post('/track-order', ['query' => 'TQ-OVER01'])
        ->assertStatus(429);
});
