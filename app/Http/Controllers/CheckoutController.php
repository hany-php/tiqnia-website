<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\FulfilmentMethod;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Customer;
use App\Services\CartService;
use App\Services\JsonLdBuilder;
use App\Services\OrderPlacementService;
use App\Services\SeoMetaBuilder;
use App\Services\SiteShellData;
use App\Services\StoreOutOfStockException;
use App\Settings\StoreSettings;
use App\Support\Money;
use App\Support\TiqniaConfig;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Target path in repo: app/Http/Controllers/CheckoutController.php
// Pattern copied from App\Http\Controllers\ContactController (show +
// store, FormRequest, service does the work). The POST route carries
// ProtectAgainstSpam + throttle:store-checkout (see code/10-routes/).
// The controller never reads a price from the request.

final class CheckoutController extends Controller
{
    public function show(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        CartService $cart,
        StoreSettings $storeSettings,
    ): View|RedirectResponse {
        $locale = $this->resolveLocale();

        if ($cart->isEmpty()) {
            return redirect()
                ->route($locale === 'en' ? 'public.en.store.cart' : 'public.store.cart')
                ->withErrors(['cart' => __('ui.store_cart_empty')]);
        }

        $authCustomer = Auth::guard('customer')->user();
        $customer = $authCustomer instanceof Customer && $authCustomer->is_active ? $authCustomer : null;

        if ($storeSettings->enable_customer_accounts && ! $storeSettings->allow_guest_checkout && $customer === null) {
            return redirect()
                ->route($locale === 'en' ? 'public.en.account.login' : 'public.account.login')
                ->withErrors(['login' => __('ui.customer_login_required_for_checkout')]);
        }

        $defaultAddress = $customer?->defaultAddress()->first();

        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $locale === 'en' ? '/en/checkout' : '/checkout',
            baseUrl: $origin,
            pageTitle: (string) __('ui.store_checkout_title', locale: $locale),
            description: (string) __('ui.store_checkout_subtitle', locale: $locale),
            noIndex: true,
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
            ],
        );

        return view('checkout.show', [
            'shell' => $shell,
            'locale' => $locale,
            'lines' => $cart->pricedLines(),
            'subtotal' => $cart->subtotal(),
            'formattedSubtotal' => Money::format($cart->subtotal(), $locale),
            'deliveryFee' => $storeSettings->tahta_delivery_fee,
            'formattedDeliveryFee' => Money::format($storeSettings->tahta_delivery_fee, $locale),
            'turnstileSiteKey' => TiqniaConfig::turnstileSiteKey(),
            'customer' => $customer,
            'defaultAddress' => $defaultAddress,
            'customerAccountsEnabled' => $storeSettings->enable_customer_accounts,
            'seo' => $seo,
        ]);
    }

    public function store(
        StoreOrderRequest $request,
        CartService $cart,
        OrderPlacementService $placementService,
    ): RedirectResponse {
        $locale = $this->resolveLocale();

        if ($cart->isEmpty()) {
            return redirect()
                ->route($locale === 'en' ? 'public.en.store.cart' : 'public.store.cart')
                ->withErrors(['cart' => __('ui.store_cart_empty')]);
        }

        $storeSettings = app(StoreSettings::class);
        $authCustomer = Auth::guard('customer')->user();
        $customer = $authCustomer instanceof Customer && $authCustomer->is_active ? $authCustomer : null;

        if ($storeSettings->enable_customer_accounts && ! $storeSettings->allow_guest_checkout && $customer === null) {
            return redirect()
                ->route($locale === 'en' ? 'public.en.account.login' : 'public.account.login')
                ->withErrors(['login' => __('ui.customer_login_required_for_checkout')]);
        }

        $validated = $request->validated();

        try {
            $order = $placementService->place([
                'name' => trim((string) $validated['name']),
                'phone' => trim((string) $validated['phone']),
                'email' => isset($validated['email']) && is_string($validated['email']) && trim($validated['email']) !== ''
                    ? trim($validated['email'])
                    : null,
                'customer_id' => $customer?->id,
                'fulfilment' => FulfilmentMethod::from((string) $validated['fulfilment']),
                'delivery_address' => isset($validated['delivery_address']) && is_string($validated['delivery_address'])
                    ? trim($validated['delivery_address'])
                    : null,
                'notes' => isset($validated['notes']) && is_string($validated['notes'])
                    ? trim($validated['notes'])
                    : null,
                'locale' => $locale,
            ], $cart->lines());
        } catch (StoreOutOfStockException) {
            return redirect()
                ->route($locale === 'en' ? 'public.en.store.cart' : 'public.store.cart')
                ->withErrors(['cart' => __('ui.store_checkout_out_of_stock')]);
        }

        $cart->clear();

        return redirect()
            ->route($locale === 'en' ? 'public.en.store.order.show' : 'public.store.order.show', [
                'reference' => $order->reference,
            ])
            ->with('order_placed', $order->reference);
    }
}
