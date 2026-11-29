<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\JsonLdBuilder;
use App\Services\MaterialSymbolCatalog;
use App\Services\ProductPlaceholderResolver;
use App\Services\SeoMetaBuilder;
use App\Services\SiteShellData;
use App\Services\StoreCatalogFilterService;
use App\Services\WhatsAppLinkBuilder;
use App\Settings\StoreSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

// Only published products are ever listed or shown; anything else is 404.
// The public DTO never contains cost_price (see Product::publicDto).

final class ShopController extends Controller
{
    public function index(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        WhatsAppLinkBuilder $whatsapp,
        StoreSettings $storeSettings,
        StoreCatalogFilterService $filterService,
        ProductPlaceholderResolver $placeholderResolver,
    ): View {
        $locale = $this->resolveLocale();
        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();
        $homeUrl = $origin.($locale === 'en' ? '/en' : '/');
        $shopBasePath = $locale === 'en' ? '/en/shop' : '/shop';
        $shopUrl = $origin.$shopBasePath;
        $shopBaseUrl = url($shopBasePath);

        $filters = $filterService->parseFilters($request, $storeSettings->resolvedDefaultSort());
        $analysis = $filterService->analyze(
            $filters,
            $locale,
            $shopBaseUrl,
            $placeholderResolver,
            $storeSettings->hide_empty_categories,
        );

        $matchingIds = $analysis['matchingIds'];

        $products = Product::query()
            ->published()
            ->with('media', 'category.media')
            ->when(
                $matchingIds === [],
                static fn ($query) => $query->whereRaw('1 = 0'),
                static fn ($query) => $query->whereIn('id', $matchingIds),
            )
            ->when($filters['sort'] === 'price_asc', static fn ($query) => $query->orderByRaw('CASE WHEN sale_price IS NULL OR sale_price <= 0 THEN 1 ELSE 0 END ASC')->orderBy('sale_price')->orderBy('id'))
            ->when($filters['sort'] === 'price_desc', static fn ($query) => $query->orderByDesc('sale_price')->orderBy('id'))
            ->when($filters['sort'] === 'newest', static fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id'))
            ->when(
                $filters['sort'] === 'name_asc',
                static fn ($query) => $query->orderBy($locale === 'en' ? 'name->en' : 'name->ar')->orderBy('id'),
            )
            ->when(
                $filters['sort'] === 'default',
                static fn ($query) => $query->orderByDesc('is_featured')->ordered(),
            )
            ->paginate($storeSettings->resolvedPerPage())
            ->withQueryString();

        $items = $products->getCollection()->map(
            fn (Product $product): array => $product->publicDto(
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

        $heroTitle = $storeSettings->localizedValue(
            $storeSettings->hero_title,
            $locale,
            (string) __('ui.store_page_title', locale: $locale),
        );
        $heroSubtitle = $storeSettings->localizedValue(
            $storeSettings->hero_subtitle,
            $locale,
            (string) __('ui.store_page_subtitle', locale: $locale),
        );
        $heroBadge = $storeSettings->localizedValue(
            $storeSettings->hero_badge,
            $locale,
            (string) __('ui.store_hero_badge', locale: $locale),
        );

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $shopBasePath,
            baseUrl: $origin,
            pageTitle: $heroTitle,
            description: $heroSubtitle,
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
                $jsonLdBuilder->breadcrumbList([
                    ['name' => (string) __('ui.breadcrumb_home', locale: $locale), 'url' => $homeUrl],
                    ['name' => $heroTitle, 'url' => $shopUrl],
                ]),
            ],
        );

        $rawPresets = $storeSettings->price_presets !== []
            ? $storeSettings->price_presets
            : StoreSettings::defaultPricePresets();

        $pricePresets = [];
        foreach ($rawPresets as $preset) {
            $label = trim((string) ($locale === 'en' ? ($preset['label_en'] ?? '') : ($preset['label_ar'] ?? '')));
            if ($label === '') {
                $label = trim((string) ($preset['label_ar'] ?? $preset['label_en'] ?? ''));
            }
            if ($label === '') {
                continue;
            }

            $min = isset($preset['min_egp']) && is_numeric($preset['min_egp']) ? max(0, (int) $preset['min_egp']) : null;
            $max = isset($preset['max_egp']) && is_numeric($preset['max_egp']) ? max(0, (int) $preset['max_egp']) : null;

            $pricePresets[] = [
                'label' => $label,
                'min' => $min,
                'max' => $max,
                'active' => $filters['min_price'] === $min && $filters['max_price'] === $max,
                'url' => $filterService->buildUrl($shopBaseUrl, $filters, ['min_price' => $min, 'max_price' => $max]),
            ];
        }

        $rawTrustBadges = $storeSettings->trust_badges !== []
            ? $storeSettings->trust_badges
            : StoreSettings::defaultTrustBadges();

        $trustBadges = [];
        foreach ($rawTrustBadges as $badge) {
            $label = trim((string) ($locale === 'en' ? ($badge['label_en'] ?? '') : ($badge['label_ar'] ?? '')));
            if ($label === '') {
                $label = trim((string) ($badge['label_ar'] ?? $badge['label_en'] ?? ''));
            }
            if ($label === '') {
                continue;
            }

            $trustBadges[] = [
                'icon' => is_string($badge['icon'] ?? null) && $badge['icon'] !== '' ? $badge['icon'] : 'check_circle',
                'label' => $label,
            ];
        }

        $filterBlocks = $storeSettings->activeFilterBlocks();
        $showFilters = $storeSettings->show_filters_sidebar && $filterBlocks !== [];

        $storefront = $this->buildStorefrontConfig($storeSettings, [
            'heroBadge' => $heroBadge,
            'heroTitle' => $heroTitle,
            'heroSubtitle' => $heroSubtitle,
            'trustBadges' => $trustBadges,
            'filterBlocks' => $filterBlocks,
            'showFilters' => $showFilters,
        ]);

        $usedIcons = array_merge(
            array_map(static fn (array $c): string => (string) $c['icon'], $analysis['categories']),
            array_map(static fn (array $b): string => (string) $b['icon'], $trustBadges),
            array_map(static fn (array $p): string => $p['placeholder']['icon'], $items),
        );

        return view('shop.index', [
            'shell' => $shell,
            'locale' => $locale,
            'shopBaseUrl' => $shopBaseUrl,
            'storefront' => $storefront,
            'loadMaterialSymbolsFont' => MaterialSymbolCatalog::needsFontForIcons($usedIcons),
            'categories' => $analysis['categories'],
            'brands' => $analysis['brands'],
            'quickSpecs' => $analysis['quickSpecs'],
            'priceBounds' => $analysis['priceBounds'],
            'pricePresets' => $pricePresets,
            'totalPublished' => $analysis['totalPublished'],
            'totalMatching' => $products->total(),
            'activeFilterCount' => $analysis['activeFilterCount'],
            'activeChips' => $analysis['activeChips'],
            'filters' => $filters,
            'filterService' => $filterService,
            'products' => $items,
            'paginator' => $products,
            'selectedCategory' => $filters['category'],
            'search' => $filters['q'],
            'sort' => $filters['sort'],
            'seo' => $seo,
        ]);
    }

    public function show(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        WhatsAppLinkBuilder $whatsapp,
        StoreSettings $storeSettings,
        string $slug,
    ): View {
        $locale = $this->resolveLocale();
        $version = SiteShellData::contentVersion();

        /** @var list<string> $validSlugs */
        $validSlugs = Cache::remember(
            'tiqnia.store_product_slugs.v'.$version,
            now()->addMinutes(30),
            static fn (): array => Product::query()
                ->published()
                ->pluck('slug')
                ->values()
                ->all(),
        );

        if (! in_array($slug, $validSlugs, true)) {
            abort(404);
        }

        $product = Product::query()
            ->published()
            ->with('media', 'category.media')
            ->where('slug', $slug)
            ->firstOrFail();

        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();
        $homeUrl = $origin.($locale === 'en' ? '/en' : '/');
        $shopBasePath = $locale === 'en' ? '/en/shop' : '/shop';
        $shopUrl = $origin.$shopBasePath;
        $productUrl = $origin.$product->publicUrl($locale);

        $dto = $product->publicDto(
            $locale,
            $storeSettings->low_stock_threshold,
            $storeSettings->enable_whatsapp_inquiry
                ? $whatsapp->forProduct(
                    (string) $product->getTranslation('name', $locale, true),
                    $productUrl,
                    $locale,
                )
                : '',
            'hero',
        );

        $gallery = $product->galleryImages();
        $mediaSlides = [];
        $ownHeroCover = $product->coverUrl('hero');
        if ($ownHeroCover !== null) {
            $mediaSlides[] = [
                'thumb' => $product->coverUrl('thumb') ?? $ownHeroCover,
                'full' => $ownHeroCover,
                'alt' => $dto['name'],
            ];
        }
        foreach ($gallery as $index => $galleryImage) {
            $mediaSlides[] = [
                'thumb' => $galleryImage['thumb'],
                'full' => $galleryImage['full'],
                'alt' => $dto['name'].' ('.($index + 2).')',
            ];
        }

        $relatedProducts = $storeSettings->show_related_products
            ? Product::query()
                ->published()
                ->with('media', 'category.media')
                ->where('product_category_id', $product->product_category_id)
                ->where('id', '!=', $product->id)
                ->orderByDesc('is_featured')
                ->ordered()
                ->limit(4)
                ->get()
                ->map(
                    fn (Product $related): array => $related->publicDto(
                        $locale,
                        $storeSettings->low_stock_threshold,
                        $storeSettings->enable_whatsapp_inquiry
                            ? $whatsapp->forProduct(
                                (string) $related->getTranslation('name', $locale, true),
                                $origin.$related->publicUrl($locale),
                                $locale,
                            )
                            : '',
                    ),
                )
                ->all()
            : [];

        $customSeoTitle = trim((string) $product->getTranslation('seo_title', $locale, false));
        $customSeoDescription = trim((string) $product->getTranslation('seo_description', $locale, false));

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $product->publicUrl($locale),
            baseUrl: $origin,
            seoTitle: $customSeoTitle !== '' ? $customSeoTitle : null,
            pageTitle: $dto['name'].' | '.$shell->companyName,
            description: $customSeoDescription !== ''
                ? $customSeoDescription
                : ($dto['description'] !== '' ? $dto['description'] : (string) __('ui.store_page_subtitle', locale: $locale)),
            ogImagePath: $product->coverUrl('hero'),
            ogImageAlt: $dto['name'],
            ogType: 'product',
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
                $jsonLdBuilder->product($product, $shell, $origin, $locale),
                $jsonLdBuilder->breadcrumbList([
                    ['name' => (string) __('ui.breadcrumb_home', locale: $locale), 'url' => $homeUrl],
                    ['name' => (string) __('ui.store_page_title', locale: $locale), 'url' => $shopUrl],
                    ['name' => $dto['name'], 'url' => $productUrl],
                ]),
            ],
        );

        $usedIcons = array_merge(
            [$dto['placeholder']['icon']],
            array_map(static fn (array $p): string => $p['placeholder']['icon'], $relatedProducts),
        );

        return view('shop.show', [
            'shell' => $shell,
            'locale' => $locale,
            'product' => $dto,
            'gallery' => $gallery,
            'mediaSlides' => $mediaSlides,
            'relatedProducts' => $relatedProducts,
            'storefront' => $this->buildStorefrontConfig($storeSettings),
            'loadMaterialSymbolsFont' => MaterialSymbolCatalog::needsFontForIcons($usedIcons),
            'shopBaseUrl' => url($shopBasePath),
            'seo' => $seo,
        ]);
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function buildStorefrontConfig(StoreSettings $storeSettings, array $extra = []): array
    {
        return array_merge([
            'enableCart' => $storeSettings->enable_cart,
            'enableWhatsapp' => $storeSettings->enable_whatsapp_inquiry,
            'showHeroBanner' => $storeSettings->show_hero_banner,
            'showHeroSearch' => $storeSettings->show_hero_search,
            'showTrustBadges' => $storeSettings->show_trust_badges,
            'showCategoryStrip' => $storeSettings->show_category_strip,
            'sidebarPosition' => $storeSettings->sidebar_position === 'end' ? 'end' : 'start',
            'desktopColumns' => $storeSettings->resolvedDesktopColumns(),
            'cardStyle' => $storeSettings->resolvedCardStyle(),
            'placeholderStyle' => $storeSettings->resolvedPlaceholderStyle(),
            'showCardBrandBadge' => $storeSettings->show_card_brand_badge,
            'showCardSku' => $storeSettings->show_card_sku,
            'showCardStockBadge' => $storeSettings->show_card_stock_badge,
            'showRelatedProducts' => $storeSettings->show_related_products,
        ], $extra);
    }
}
