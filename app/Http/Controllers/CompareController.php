<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CompareService;
use App\Services\JsonLdBuilder;
use App\Services\ProductPresenter;
use App\Services\SeoMetaBuilder;
use App\Services\SiteShellData;
use App\Services\WhatsAppLinkBuilder;
use App\Settings\StoreSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class CompareController extends Controller
{
    public function index(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        WhatsAppLinkBuilder $whatsapp,
        StoreSettings $storeSettings,
        CompareService $compareService,
        ProductPresenter $productPresenter,
    ): View {
        $locale = $this->resolveLocale();
        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();

        $items = $compareService->products()->map(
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
        )->values()->all();

        $specLabels = $compareService->specLabels($items);

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $locale === 'en' ? '/en/compare' : '/compare',
            baseUrl: $origin,
            pageTitle: (string) __('ui.compare_title', locale: $locale),
            description: (string) __('ui.compare_subtitle', locale: $locale),
            noIndex: true,
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
            ],
        );

        return view('shop.compare', [
            'shell' => $shell,
            'locale' => $locale,
            'items' => $items,
            'specLabels' => $specLabels,
            'compareService' => $compareService,
            'enableCart' => $storeSettings->enable_cart,
            'seo' => $seo,
        ]);
    }

    public function toggle(Request $request, CompareService $compareService): RedirectResponse|JsonResponse
    {
        $locale = $this->resolveLocale();
        $productId = (int) $request->input('product_id');

        if ($productId <= 0 || ! Product::query()->published()->whereKey($productId)->exists()) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false], 404);
            }

            abort(404);
        }

        $result = $compareService->toggle($productId);

        $message = match (true) {
            $result['limitReached'] => (string) __('ui.compare_limit_reached', ['max' => CompareService::MAX_ITEMS], $locale),
            $result['comparing'] => (string) __('ui.compare_added', locale: $locale),
            default => (string) __('ui.compare_removed', locale: $locale),
        };

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => ! $result['limitReached'],
                'comparing' => $result['comparing'],
                'limitReached' => $result['limitReached'],
                'count' => $result['count'],
                'label' => (string) __($result['comparing'] ? 'ui.compare_remove_label' : 'ui.compare_add_label', locale: $locale),
                'compareUrl' => $locale === 'en' ? '/en/compare' : '/compare',
                'openLabel' => (string) __('ui.compare_open_btn', ['count' => $result['count']], $locale),
                'message' => $message,
            ], $result['limitReached'] ? 422 : 200);
        }

        return redirect()
            ->back()
            ->with($result['limitReached'] ? 'compare_error' : 'compare_status', $message);
    }

    public function clear(CompareService $compareService): RedirectResponse
    {
        $compareService->clear();

        return redirect()
            ->route($this->resolveLocale() === 'en' ? 'public.en.store.compare' : 'public.store.compare')
            ->with('compare_status', __('ui.compare_cleared'));
    }
}
