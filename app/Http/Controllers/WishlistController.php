<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\JsonLdBuilder;
use App\Services\ProductPresenter;
use App\Services\SeoMetaBuilder;
use App\Services\SiteShellData;
use App\Services\WhatsAppLinkBuilder;
use App\Services\WishlistService;
use App\Settings\StoreSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class WishlistController extends Controller
{
    public function index(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        WhatsAppLinkBuilder $whatsapp,
        StoreSettings $storeSettings,
        WishlistService $wishlistService,
        ProductPresenter $productPresenter,
    ): View {
        $locale = $this->resolveLocale();
        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();

        $items = $wishlistService->products()->map(
            static fn (Product $product): array => $productPresenter->publicDto(
                $product,
                $locale,
                $storeSettings->low_stock_threshold,
                $storeSettings->enable_whatsapp_inquiry
                    ? $whatsapp->forProduct(
                        (string) $product->getTranslation('name', $locale, true),
                        $origin.$product->publicUrl($locale),
                        $locale,
                    )
                    : '',
            ),
        )->all();

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $locale === 'en' ? '/en/wishlist' : '/wishlist',
            baseUrl: $origin,
            pageTitle: (string) __('ui.wishlist_title', locale: $locale),
            description: (string) __('ui.wishlist_subtitle', locale: $locale),
            noIndex: true,
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
            ],
        );

        return view('wishlist.index', [
            'shell' => $shell,
            'locale' => $locale,
            'items' => $items,
            'storefront' => [
                'enableCart' => $storeSettings->enable_cart,
                'enableWhatsapp' => $storeSettings->enable_whatsapp_inquiry,
                'cardStyle' => $storeSettings->resolvedCardStyle(),
                'placeholderStyle' => $storeSettings->resolvedPlaceholderStyle(),
                'showCardBrandBadge' => $storeSettings->show_card_brand_badge,
                'showCardSku' => $storeSettings->show_card_sku,
                'showCardStockBadge' => $storeSettings->show_card_stock_badge,
            ],
            'seo' => $seo,
        ]);
    }

    public function toggle(Request $request, WishlistService $wishlistService): RedirectResponse|JsonResponse
    {
        $locale = $this->resolveLocale();
        $productId = (int) $request->input('product_id');

        if ($productId <= 0 || ! Product::query()->published()->whereKey($productId)->exists()) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false], 404);
            }

            abort(404);
        }

        $added = $wishlistService->toggle($productId);
        $count = $wishlistService->count();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'wishlisted' => $added,
                'count' => $count,
                'label' => (string) __($added ? 'ui.wishlist_remove_label' : 'ui.wishlist_add_label', locale: $locale),
                'message' => (string) __($added ? 'ui.wishlist_added' : 'ui.wishlist_removed', locale: $locale),
            ]);
        }

        return redirect()
            ->back()
            ->with('wishlist_status', __($added ? 'ui.wishlist_added' : 'ui.wishlist_removed'));
    }
}
