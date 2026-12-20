<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\FulfilmentMethod;
use App\Http\Requests\StoreOrderRequest;
use App\Models\AbandonedCart;
use App\Models\Customer;
use App\Models\ShippingZone;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\JsonLdBuilder;
use App\Services\OrderPlacementService;
use App\Services\SeoMetaBuilder;
use App\Services\SiteShellData;
use App\Services\StoreCouponInvalidException;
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
        CouponService $couponService,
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
        $subtotal = $cart->subtotal();

        $appliedCouponCode = $cart->appliedCouponCode();
        $activeCouponCode = null;
        $discountAmount = 0;

        if ($appliedCouponCode !== null && $subtotal > 0) {
            $eval = $couponService->evaluate(
                rawCode: $appliedCouponCode,
                subtotalPiasters: $subtotal,
                customerId: $customer?->id,
                phone: $customer?->phone,
                locale: $locale,
                lineAmounts: $cart->lineAmounts(),
            );

            if ($eval['valid']) {
                $activeCouponCode = $appliedCouponCode;
                $discountAmount = $eval['discount'];
            } else {
                $cart->clearCouponCode();
            }
        }

        $netSubtotal = max(0, $subtotal - $discountAmount);

        $shippingZones = ShippingZone::query()
            ->active()
            ->ordered()
            ->get()
            ->map(static function (ShippingZone $zone) use ($locale, $subtotal): array {
                $baseFee = max(0, $zone->fee);
                $effectiveFee = $zone->calculateFee($subtotal);
                $threshold = $zone->free_shipping_threshold;

                return [
                    'id' => $zone->id,
                    'slug' => $zone->slug,
                    'name' => (string) $zone->getTranslation('name', $locale, true),
                    'estimatedDelivery' => trim((string) $zone->getTranslation('estimated_delivery', $locale, true)),
                    'baseFee' => $baseFee,
                    'effectiveFee' => $effectiveFee,
                    'freeThreshold' => $threshold,
                    'formattedBaseFee' => $baseFee > 0 ? Money::format($baseFee, $locale) : (string) __('ui.store_delivery_free', locale: $locale),
                    'formattedEffectiveFee' => $effectiveFee > 0 ? Money::format($effectiveFee, $locale) : (string) __('ui.store_delivery_free', locale: $locale),
                    'formattedThreshold' => $threshold !== null && $threshold > 0 ? Money::format($threshold, $locale) : null,
                    'isFreeByThreshold' => $baseFee > 0 && $effectiveFee === 0,
                ];
            })
            ->values()
            ->all();

        $defaultZone = $shippingZones[0] ?? null;
        $initialDeliveryFee = $storeSettings->tahta_delivery_fee > 0 && $defaultZone === null
            ? $storeSettings->tahta_delivery_fee
            : ($defaultZone['effectiveFee'] ?? $storeSettings->tahta_delivery_fee);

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
            'bundleLines' => $cart->pricedBundleLines(),
            'subtotal' => $subtotal,
            'formattedSubtotal' => Money::format($subtotal, $locale),
            'appliedCouponCode' => $activeCouponCode,
            'discountAmount' => $discountAmount,
            'formattedDiscountAmount' => Money::format($discountAmount, $locale),
            'netSubtotal' => $netSubtotal,
            'formattedNetSubtotal' => Money::format($netSubtotal, $locale),
            'deliveryFee' => $initialDeliveryFee,
            'formattedDeliveryFee' => $initialDeliveryFee > 0
                ? Money::format($initialDeliveryFee, $locale)
                : (string) __('ui.store_delivery_free', locale: $locale),
            'shippingZones' => $shippingZones,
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
        $couponCode = isset($validated['coupon_code']) && is_string($validated['coupon_code']) && trim($validated['coupon_code']) !== ''
            ? trim($validated['coupon_code'])
            : $cart->appliedCouponCode();

        try {
            $order = $placementService->place([
                'name' => trim((string) $validated['name']),
                'phone' => trim((string) $validated['phone']),
                'email' => isset($validated['email']) && is_string($validated['email']) && trim($validated['email']) !== ''
                    ? trim($validated['email'])
                    : null,
                'customer_id' => $customer?->id,
                'fulfilment' => FulfilmentMethod::from((string) $validated['fulfilment']),
                'shipping_zone_id' => isset($validated['shipping_zone_id']) && is_numeric($validated['shipping_zone_id'])
                    ? (int) $validated['shipping_zone_id']
                    : null,
                'coupon_code' => $couponCode,
                'delivery_address' => isset($validated['delivery_address']) && is_string($validated['delivery_address'])
                    ? trim($validated['delivery_address'])
                    : null,
                'notes' => isset($validated['notes']) && is_string($validated['notes'])
                    ? trim($validated['notes'])
                    : null,
                'locale' => $locale,
            ], $cart->lines(), $cart->bundleLines());
        } catch (StoreOutOfStockException) {
            return redirect()
                ->route($locale === 'en' ? 'public.en.store.cart' : 'public.store.cart')
                ->withErrors(['cart' => __('ui.store_checkout_out_of_stock')]);
        } catch (StoreCouponInvalidException $exception) {
            $cart->clearCouponCode();

            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['coupon_code' => __($exception->messageKey, $exception->replace)]);
        }

        $cart->clear();
        $this->clearMatchingAbandonedCarts(
            trim((string) $validated['phone']),
            isset($validated['email']) && is_string($validated['email']) ? trim($validated['email']) : null,
        );

        return redirect()
            ->route($locale === 'en' ? 'public.en.store.order.show' : 'public.store.order.show', [
                'reference' => $order->reference,
            ])
            ->with('order_placed', $order->reference);
    }

    private function clearMatchingAbandonedCarts(string $phone, ?string $email): void
    {
        $normalizedEmail = $email !== null && $email !== '' ? mb_strtolower($email) : null;
        $phoneDigits = preg_replace('/\D+/', '', $phone) ?? '';
        $phoneVariants = array_values(array_filter(array_unique([
            $phone,
            $phoneDigits,
            str_starts_with($phoneDigits, '20') && strlen($phoneDigits) === 12 ? '0'.substr($phoneDigits, 2) : null,
            str_starts_with($phoneDigits, '0') && strlen($phoneDigits) === 11 ? '2'.$phoneDigits : null,
        ]), static fn (?string $value): bool => $value !== null && $value !== ''));

        if ($normalizedEmail === null && $phoneVariants === []) {
            return;
        }

        AbandonedCart::query()
            ->where(static function ($query) use ($normalizedEmail, $phoneVariants): void {
                if ($normalizedEmail !== null) {
                    $query->orWhere('contact_email', $normalizedEmail);
                }
                if ($phoneVariants !== []) {
                    $query->orWhereIn('contact_phone', $phoneVariants);
                }
            })
            ->delete();
    }
}
