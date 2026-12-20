<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UpdateCartRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\JsonLdBuilder;
use App\Services\MaterialSymbolCatalog;
use App\Services\ProductPlaceholderResolver;
use App\Services\SeoMetaBuilder;
use App\Services\SiteShellData;
use App\Services\WhatsAppLinkBuilder;
use App\Settings\StoreSettings;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Thin controller: HTTP binding + responses only. Totals come from
// CartService::subtotal(), which re-prices from the database.

final class CartController extends Controller
{
    public function index(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        WhatsAppLinkBuilder $whatsapp,
        CartService $cart,
        CouponService $couponService,
        StoreSettings $storeSettings,
        ProductPlaceholderResolver $placeholderResolver,
    ): View {
        $locale = $this->resolveLocale();
        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();
        $homeUrl = $origin.($locale === 'en' ? '/en' : '/');
        $shopUrl = $origin.($locale === 'en' ? '/en/shop' : '/shop');

        $pricedLines = $cart->pricedLines();

        $lines = array_map(static function (array $line) use ($locale, $placeholderResolver): array {
            /** @var Product $product */
            $product = $line['product'];
            $resolvedCover = $product->resolvedCover('thumb');

            return [
                'product' => $product,
                'name' => (string) $product->getTranslation('name', $locale, true),
                'categoryName' => (string) $product->category?->getTranslation('name', $locale, true),
                'sku' => $product->barcode !== null && trim($product->barcode) !== '' ? trim($product->barcode) : null,
                'cover' => $resolvedCover['url'],
                'coverIsCategoryFallback' => $resolvedCover['isCategoryFallback'],
                'placeholder' => $placeholderResolver->forProduct($product),
                'url' => $product->publicUrl($locale),
                'quantity' => $line['quantity'],
                'maxQuantity' => min(99, max(1, $product->stock_quantity)),
                'unitPrice' => $line['unitPrice'],
                'formattedUnitPrice' => Money::format($line['unitPrice'], $locale),
                'lineTotal' => $line['lineTotal'],
                'formattedLineTotal' => Money::format($line['lineTotal'], $locale),
                'inStock' => $product->stock_quantity >= $line['quantity'],
            ];
        }, $pricedLines);

        $subtotal = $cart->subtotal();
        $totalBundleSavings = 0;
        $bundleLines = array_map(static function (array $bLine) use ($locale, &$totalBundleSavings): array {
            $bundle = $bLine['bundle'];
            $qty = $bLine['quantity'];
            $originalTotalLine = $bundle->componentsTotal() * $qty;
            $savingsLine = $bundle->savingsAmount() * $qty;
            $totalBundleSavings += $savingsLine;

            $components = [];
            foreach ($bundle->items as $item) {
                if ($item->product === null) {
                    continue;
                }
                $componentQty = max(1, (int) $item->quantity) * $qty;
                $components[] = [
                    'name' => (string) $item->product->getTranslation('name', $locale, true),
                    'url' => $item->product->publicUrl($locale),
                    'thumb' => $item->product->coverUrl('thumb'),
                    'quantity' => $componentQty,
                    'formattedLineTotal' => Money::format($item->product->sale_price * $componentQty, $locale),
                ];
            }

            return [
                'bundle' => $bundle,
                'name' => (string) $bundle->getTranslation('name', $locale, true),
                'url' => $bundle->publicUrl($locale),
                'cover' => $bundle->coverUrl('thumb'),
                'quantity' => $qty,
                'maxQuantity' => min(20, max(1, $bLine['effectiveStock'])),
                'unitPrice' => $bLine['unitPrice'],
                'formattedUnitPrice' => Money::format($bLine['unitPrice'], $locale),
                'lineTotal' => $bLine['lineTotal'],
                'formattedLineTotal' => Money::format($bLine['lineTotal'], $locale),
                'originalLineTotal' => $originalTotalLine,
                'formattedOriginalLineTotal' => Money::format($originalTotalLine, $locale),
                'savingsLine' => $savingsLine,
                'formattedSavingsLine' => Money::format($savingsLine, $locale),
                'savingsPercent' => $bundle->savingsPercent(),
                'inStock' => $bLine['effectiveStock'] >= $qty,
                'componentsCount' => $bundle->items->count(),
                'components' => $components,
            ];
        }, $cart->pricedBundleLines());

        $itemCount = array_sum(array_map(static fn (array $l): int => $l['quantity'], $lines))
            + array_sum(array_map(
                static fn (array $b): int => array_sum(array_map(static fn (array $c): int => $c['quantity'], $b['components'])),
                $bundleLines,
            ));
        $deliveryFee = max(0, $storeSettings->tahta_delivery_fee);
        $formattedDeliveryFee = $deliveryFee === 0
            ? (string) __('ui.store_delivery_free', locale: $locale)
            : Money::format($deliveryFee, $locale);

        $authCustomer = Auth::guard('customer')->user();
        $customer = $authCustomer instanceof Customer && $authCustomer->is_active ? $authCustomer : null;

        $appliedCouponCode = $cart->appliedCouponCode();
        $discountAmount = 0;
        $couponNotice = null;
        $activeCouponCode = null;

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
                $couponNotice = (string) __($eval['errorKey'] ?? 'ui.store_coupon_invalid', $eval['errorReplace'], locale: $locale);
            }
        }

        $netSubtotal = max(0, $subtotal - $discountAmount);

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $locale === 'en' ? '/en/cart' : '/cart',
            baseUrl: $origin,
            pageTitle: (string) __('ui.store_cart_title', locale: $locale),
            description: (string) __('ui.store_cart_subtitle', locale: $locale),
            noIndex: true,
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
                $jsonLdBuilder->breadcrumbList([
                    ['name' => (string) __('ui.breadcrumb_home', locale: $locale), 'url' => $homeUrl],
                    ['name' => (string) __('ui.store_page_title', locale: $locale), 'url' => $shopUrl],
                    ['name' => (string) __('ui.store_cart_title', locale: $locale), 'url' => $origin.($locale === 'en' ? '/en/cart' : '/cart')],
                ]),
            ],
        );

        $usedIcons = array_map(static fn (array $l): string => $l['placeholder']['icon'], $lines);

        return view('cart.index', [
            'shell' => $shell,
            'locale' => $locale,
            'lines' => $lines,
            'bundleLines' => $bundleLines,
            'totalBundleSavings' => $totalBundleSavings,
            'formattedTotalBundleSavings' => Money::format($totalBundleSavings, $locale),
            'itemCount' => $itemCount,
            'subtotal' => $subtotal,
            'formattedSubtotal' => Money::format($subtotal, $locale),
            'appliedCouponCode' => $activeCouponCode,
            'discountAmount' => $discountAmount,
            'formattedDiscountAmount' => Money::format($discountAmount, $locale),
            'formattedNetSubtotal' => Money::format($netSubtotal, $locale),
            'couponNotice' => $couponNotice,
            'deliveryFee' => $deliveryFee,
            'formattedDeliveryFee' => $formattedDeliveryFee,
            'formattedEstimatedTotal' => Money::format($netSubtotal + $deliveryFee, $locale),
            'placeholderStyle' => $storeSettings->resolvedPlaceholderStyle(),
            'loadMaterialSymbolsFont' => MaterialSymbolCatalog::needsFontForIcons($usedIcons),
            'whatsappUrl' => $storeSettings->enable_whatsapp_inquiry
                ? $whatsapp->build((string) __('ui.store_whatsapp_cart_message', locale: $locale))
                : '',
            'seo' => $seo,
        ]);
    }

    public function add(Request $request, CartService $cart): RedirectResponse|JsonResponse
    {
        $locale = $this->resolveLocale();
        $productId = (int) $request->input('product_id');
        $quantity = max(1, min(99, (int) $request->input('quantity', 1)));

        $product = Product::query()->published()->find($productId);
        $currentQuantity = $cart->lines()[$productId] ?? 0;

        if ($product === null || $product->stock_quantity < ($currentQuantity + $quantity)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => (string) __('ui.store_cart_out_of_stock', locale: $locale),
                ], 422);
            }

            return redirect()->back()->withErrors([
                'cart' => __('ui.store_cart_out_of_stock'),
            ]);
        }

        $cart->add($productId, $quantity);
        $lines = $cart->lines();
        $itemCount = $cart->count();
        $productQuantity = (int) ($lines[$productId] ?? $quantity);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'itemCount' => $itemCount,
                'productQuantity' => $productQuantity,
                'message' => (string) __('ui.store_cart_added', locale: $locale),
                'floatingSummary' => (string) __('ui.store_floating_cart_summary', ['count' => $itemCount], locale: $locale),
                'productButtonLabel' => (string) __('ui.store_in_cart_add_more', ['count' => $productQuantity], locale: $locale),
                'viewCartLabel' => (string) __('ui.store_view_cart_btn', locale: $locale),
                'checkoutLabel' => (string) __('ui.store_checkout_button', locale: $locale),
                'cartUrl' => $locale === 'en' ? '/en/cart' : '/cart',
                'checkoutUrl' => $locale === 'en' ? '/en/checkout' : '/checkout',
            ]);
        }

        return redirect()
            ->route($locale === 'en' ? 'public.en.store.cart' : 'public.store.cart')
            ->with('cart_success', __('ui.store_cart_added'));
    }

    public function update(UpdateCartRequest $request, CartService $cart): RedirectResponse|JsonResponse
    {
        $locale = $this->resolveLocale();
        $validated = $request->validated();
        $productId = (int) $validated['product_id'];
        $quantity = (int) $validated['quantity'];

        if ($quantity > 0) {
            $product = Product::query()->published()->find($productId);

            if ($product === null || $product->stock_quantity < $quantity) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'ok' => false,
                        'message' => (string) __('ui.store_cart_out_of_stock', locale: $locale),
                    ], 422);
                }

                return redirect()->back()->withErrors([
                    'cart' => __('ui.store_cart_out_of_stock'),
                ]);
            }
        }

        $cart->update($productId, $quantity);
        $lines = $cart->lines();
        $itemCount = $cart->count();
        $productQuantity = (int) ($lines[$productId] ?? 0);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'productId' => $productId,
                'itemCount' => $itemCount,
                'productQuantity' => $productQuantity,
                'message' => (string) __($productQuantity > 0 ? 'ui.store_cart_qty_updated' : 'ui.store_cart_item_removed', locale: $locale),
                'floatingSummary' => $itemCount > 0
                    ? (string) __('ui.store_floating_cart_summary', ['count' => $itemCount], locale: $locale)
                    : '',
                'viewCartLabel' => (string) __('ui.store_view_cart_btn', locale: $locale),
                'checkoutLabel' => (string) __('ui.store_checkout_button', locale: $locale),
                'cartUrl' => $locale === 'en' ? '/en/cart' : '/cart',
                'checkoutUrl' => $locale === 'en' ? '/en/checkout' : '/checkout',
            ]);
        }

        return redirect()->back();
    }

    public function remove(Request $request, CartService $cart): RedirectResponse
    {
        $cart->remove((int) $request->input('product_id'));

        return redirect()
            ->back()
            ->with('cart_success', __('ui.store_cart_item_removed'));
    }

    public function clear(CartService $cart): RedirectResponse
    {
        $cart->clear();

        return redirect()
            ->route($this->resolveLocale() === 'en' ? 'public.en.store.cart' : 'public.store.cart')
            ->with('cart_success', __('ui.store_cart_cleared'));
    }

    public function applyCoupon(Request $request, CartService $cart, CouponService $couponService): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $rawCode = is_string($request->input('coupon_code')) ? $request->input('coupon_code') : '';
        $subtotal = $cart->subtotal();

        if ($subtotal <= 0) {
            return redirect()->back()->withErrors(['coupon_code' => __('ui.store_cart_empty')]);
        }

        $authCustomer = Auth::guard('customer')->user();
        $customer = $authCustomer instanceof Customer && $authCustomer->is_active ? $authCustomer : null;

        $eval = $couponService->evaluate(
            rawCode: $rawCode,
            subtotalPiasters: $subtotal,
            customerId: $customer?->id,
            phone: $customer?->phone,
            locale: $locale,
            lineAmounts: $cart->lineAmounts(),
        );

        if (! $eval['valid'] || $eval['coupon'] === null) {
            return redirect()
                ->back()
                ->withErrors(['coupon_code' => __($eval['errorKey'] ?? 'ui.store_coupon_invalid', $eval['errorReplace'])]);
        }

        $cart->applyCouponCode($eval['coupon']->code);

        return redirect()
            ->back()
            ->with('coupon_success', __('ui.store_coupon_applied', [
                'code' => $eval['coupon']->code,
                'amount' => Money::format($eval['discount'], $locale),
            ]));
    }

    public function removeCoupon(CartService $cart): RedirectResponse
    {
        $cart->clearCouponCode();

        return redirect()
            ->back()
            ->with('coupon_success', __('ui.store_coupon_removed'));
    }
}
