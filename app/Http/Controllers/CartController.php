<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UpdateCartRequest;
use App\Models\Product;
use App\Services\CartService;
use App\Services\JsonLdBuilder;
use App\Services\SeoMetaBuilder;
use App\Services\SiteShellData;
use App\Services\WhatsAppLinkBuilder;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

// Target path in repo: app/Http/Controllers/CartController.php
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
    ): View {
        $locale = $this->resolveLocale();
        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();
        $homeUrl = $origin.($locale === 'en' ? '/en' : '/');
        $shopUrl = $origin.($locale === 'en' ? '/en/shop' : '/shop');

        $lines = array_map(static fn (array $line): array => [
            'product' => $line['product'],
            'name' => (string) $line['product']->getTranslation('name', $locale, true),
            'cover' => $line['product']->coverUrl('thumb'),
            'url' => $line['product']->publicUrl($locale),
            'quantity' => $line['quantity'],
            'unitPrice' => $line['unitPrice'],
            'formattedUnitPrice' => Money::format($line['unitPrice'], $locale),
            'lineTotal' => $line['lineTotal'],
            'formattedLineTotal' => Money::format($line['lineTotal'], $locale),
            'inStock' => $line['product']->stock_quantity >= $line['quantity'],
        ], $cart->pricedLines());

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

        return view('cart.index', [
            'shell' => $shell,
            'locale' => $locale,
            'lines' => $lines,
            'subtotal' => $cart->subtotal(),
            'formattedSubtotal' => Money::format($cart->subtotal(), $locale),
            'whatsappUrl' => $whatsapp->build((string) __('ui.store_whatsapp_cart_message', locale: $locale)),
            'seo' => $seo,
        ]);
    }

    public function add(Request $request, CartService $cart): RedirectResponse
    {
        $productId = (int) $request->input('product_id');
        $quantity = max(1, min(99, (int) $request->input('quantity', 1)));

        $product = Product::query()->published()->find($productId);
        $currentQuantity = $cart->lines()[$productId] ?? 0;

        if ($product === null || $product->stock_quantity < ($currentQuantity + $quantity)) {
            return redirect()->back()->withErrors([
                'cart' => __('ui.store_cart_out_of_stock'),
            ]);
        }

        $cart->add($productId, $quantity);

        return redirect()
            ->route($this->resolveLocale() === 'en' ? 'public.en.store.cart' : 'public.store.cart')
            ->with('cart_success', __('ui.store_cart_added'));
    }

    public function update(UpdateCartRequest $request, CartService $cart): RedirectResponse
    {
        $validated = $request->validated();
        $productId = (int) $validated['product_id'];
        $quantity = (int) $validated['quantity'];

        if ($quantity > 0) {
            $product = Product::query()->published()->find($productId);

            if ($product === null || $product->stock_quantity < $quantity) {
                return redirect()->back()->withErrors([
                    'cart' => __('ui.store_cart_out_of_stock'),
                ]);
            }
        }

        $cart->update($productId, $quantity);

        return redirect()->back();
    }

    public function remove(Request $request, CartService $cart): RedirectResponse
    {
        $cart->remove((int) $request->input('product_id'));

        return redirect()->back();
    }
}
