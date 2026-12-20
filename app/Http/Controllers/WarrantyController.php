<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\WarrantyLookupRequest;
use App\Services\JsonLdBuilder;
use App\Services\SeoMetaBuilder;
use App\Services\SiteShellData;
use App\Services\WarrantyLookupService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class WarrantyController extends Controller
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
            canonicalPath: $locale === 'en' ? '/en/warranty' : '/warranty',
            baseUrl: $origin,
            pageTitle: (string) __('ui.warranty_page_title', locale: $locale),
            description: (string) __('ui.warranty_page_subtitle', locale: $locale),
            noIndex: true,
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
            ],
        );

        return view('warranty.index', [
            'shell' => $shell,
            'locale' => $locale,
            'seo' => $seo,
            'searched' => false,
            'results' => [],
            'activeMode' => 'serial',
        ]);
    }

    public function lookup(
        WarrantyLookupRequest $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        WarrantyLookupService $warrantyService,
    ): View {
        $locale = $this->resolveLocale();
        $validated = $request->validated();
        $mode = (string) $validated['mode'];

        $results = $mode === 'order'
            ? $warrantyService->lookupByOrderAndPhone(
                (string) $validated['reference'],
                (string) $validated['phone'],
                $locale,
            )
            : $warrantyService->lookupBySerial(
                (string) $validated['serial_number'],
                $locale,
            );

        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $locale === 'en' ? '/en/warranty' : '/warranty',
            baseUrl: $origin,
            pageTitle: (string) __('ui.warranty_page_title', locale: $locale),
            description: (string) __('ui.warranty_page_subtitle', locale: $locale),
            noIndex: true,
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
            ],
        );

        return view('warranty.index', [
            'shell' => $shell,
            'locale' => $locale,
            'seo' => $seo,
            'searched' => true,
            'results' => $results,
            'activeMode' => $mode,
        ]);
    }
}
