<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\JsonLdBuilder;
use App\Services\OrderTrackingService;
use App\Services\SeoMetaBuilder;
use App\Services\SiteShellData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class OrderTrackingController extends Controller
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

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $locale === 'en' ? '/en/track-order' : '/track-order',
            baseUrl: $origin,
            pageTitle: (string) __('ui.track_order_page_title', locale: $locale),
            description: (string) __('ui.track_order_page_subtitle', locale: $locale),
            noIndex: true,
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
            ],
        );

        return view('orders.track', [
            'shell' => $shell,
            'locale' => $locale,
            'seo' => $seo,
            'searched' => false,
            'query' => '',
            'results' => [],
            'lookupMode' => 'none',
        ]);
    }

    public function lookup(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        OrderTrackingService $trackingService,
    ): View {
        $locale = $this->resolveLocale();
        $validated = $request->validate([
            'query' => ['required', 'string', 'min:4', 'max:100'],
        ]);

        $query = trim((string) $validated['query']);
        $lookup = $trackingService->lookup($query, $locale);

        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $locale === 'en' ? '/en/track-order' : '/track-order',
            baseUrl: $origin,
            pageTitle: (string) __('ui.track_order_page_title', locale: $locale),
            description: (string) __('ui.track_order_page_subtitle', locale: $locale),
            noIndex: true,
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
            ],
        );

        return view('orders.track', [
            'shell' => $shell,
            'locale' => $locale,
            'seo' => $seo,
            'searched' => true,
            'query' => $query,
            'results' => $lookup['results'],
            'lookupMode' => $lookup['mode'],
        ]);
    }
}
