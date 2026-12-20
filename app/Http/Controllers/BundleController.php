<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ProductBundle;
use App\Services\CartService;
use App\Services\JsonLdBuilder;
use App\Services\SeoMetaBuilder;
use App\Services\SiteShellData;
use App\Settings\StoreSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class BundleController extends Controller
{
    public function index(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
    ): View {
        $locale = $this->resolveLocale();
        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();
        $homeUrl = $origin.($locale === 'en' ? '/en' : '/');
        $bundlesPath = $locale === 'en' ? '/en/bundles' : '/bundles';

        $bundles = ProductBundle::query()
            ->published()
            ->with(['media', 'items.product.media'])
            ->orderByDesc('is_featured')
            ->ordered()
            ->paginate(12);

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $bundlesPath,
            baseUrl: $origin,
            pageTitle: (string) __('ui.bundles_page_title', locale: $locale),
            description: (string) __('ui.bundles_page_subtitle', locale: $locale),
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
                $jsonLdBuilder->breadcrumbList([
                    ['name' => (string) __('ui.breadcrumb_home', locale: $locale), 'url' => $homeUrl],
                    ['name' => (string) __('ui.bundles_page_title', locale: $locale), 'url' => $origin.$bundlesPath],
                ]),
            ],
        );

        return view('bundles.index', [
            'shell' => $shell,
            'locale' => $locale,
            'bundles' => $bundles,
            'seo' => $seo,
        ]);
    }

    public function show(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        StoreSettings $storeSettings,
        string $slug,
    ): View {
        $locale = $this->resolveLocale();
        $bundle = ProductBundle::query()
            ->published()
            ->with(['media', 'items.product.media'])
            ->where('slug', $slug)
            ->firstOrFail();

        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();
        $homeUrl = $origin.($locale === 'en' ? '/en' : '/');
        $bundlesPath = $locale === 'en' ? '/en/bundles' : '/bundles';
        $title = (string) $bundle->getTranslation('name', $locale, true);
        $description = trim((string) $bundle->getTranslation('description', $locale, true));

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $bundle->publicUrl($locale),
            baseUrl: $origin,
            pageTitle: $title.' | '.$shell->companyName,
            description: $description !== '' ? $description : (string) __('ui.bundles_page_subtitle', locale: $locale),
            ogImagePath: $bundle->coverUrl('hero'),
            ogImageAlt: $title,
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
                $jsonLdBuilder->breadcrumbList([
                    ['name' => (string) __('ui.breadcrumb_home', locale: $locale), 'url' => $homeUrl],
                    ['name' => (string) __('ui.bundles_page_title', locale: $locale), 'url' => $origin.$bundlesPath],
                    ['name' => $title, 'url' => $origin.$bundle->publicUrl($locale)],
                ]),
            ],
        );

        return view('bundles.show', [
            'shell' => $shell,
            'locale' => $locale,
            'bundle' => $bundle,
            'title' => $title,
            'description' => $description,
            'effectiveStock' => $bundle->effectiveStock(),
            'enableCart' => $storeSettings->enable_cart,
            'seo' => $seo,
        ]);
    }

    public function addToCart(Request $request, CartService $cart, string $slug): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $bundle = ProductBundle::query()
            ->published()
            ->with('items.product')
            ->where('slug', $slug)
            ->firstOrFail();

        $quantity = max(1, min(20, (int) $request->input('quantity', 1)));
        $currentQty = $cart->bundleLines()[$bundle->id] ?? 0;

        if ($bundle->effectiveStock() < ($currentQty + $quantity)) {
            return redirect()
                ->back()
                ->withErrors(['cart' => __('ui.store_cart_out_of_stock')]);
        }

        $cart->addBundle($bundle->id, $quantity);

        return redirect()
            ->route($locale === 'en' ? 'public.en.store.cart' : 'public.store.cart')
            ->with('cart_success', __('ui.bundle_added_to_cart'));
    }

    public function updateCart(Request $request, CartService $cart): RedirectResponse
    {
        $bundleId = (int) $request->input('bundle_id');
        $quantity = max(0, min(20, (int) $request->input('quantity', 0)));

        if ($quantity > 0) {
            $bundle = ProductBundle::query()->published()->with('items.product')->find($bundleId);
            if ($bundle === null || $bundle->effectiveStock() < $quantity) {
                return redirect()->back()->withErrors(['cart' => __('ui.store_cart_out_of_stock')]);
            }
        }

        $cart->updateBundle($bundleId, $quantity);

        return redirect()->back();
    }

    public function removeFromCart(Request $request, CartService $cart): RedirectResponse
    {
        $cart->removeBundle((int) $request->input('bundle_id'));

        return redirect()
            ->back()
            ->with('cart_success', __('ui.store_cart_item_removed'));
    }
}
