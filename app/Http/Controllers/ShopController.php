<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductReview;
use App\Services\JsonLdBuilder;
use App\Services\MaterialSymbolCatalog;
use App\Services\ProductPlaceholderResolver;
use App\Services\ProductPresenter;
use App\Services\SeoMetaBuilder;
use App\Services\SiteShellData;
use App\Services\StoreCatalogFilterService;
use App\Services\StorefrontPageBuilder;
use App\Services\WhatsAppLinkBuilder;
use App\Settings\StoreSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

// Only published products are ever listed or shown; anything else is 404.
// The public DTO never contains cost_price (see ProductPresenter::publicDto).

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
        ProductPresenter $productPresenter,
        StorefrontPageBuilder $pageBuilder,
    ): View {
        $locale = $this->resolveLocale();
        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();
        $homeUrl = $origin.($locale === 'en' ? '/en' : '/');
        $shopBasePath = $locale === 'en' ? '/en/shop' : '/shop';
        $shopUrl = $origin.$shopBasePath;
        $shopBaseUrl = url($shopBasePath);

        $filters = $filterService->parseFilterValues(
            $request->query(),
            $storeSettings->resolvedDefaultSort(),
        );
        $analysis = $filterService->analyze(
            $filters,
            $locale,
            $shopBaseUrl,
            $placeholderResolver,
            $storeSettings->hide_empty_categories,
        );

        $products = Product::query()
            ->published()
            ->with('media', 'category.media')
            ->tap(static function ($query) use ($filterService, $filters): void {
                $filterService->applyFiltersToQuery($query, $filters);
            })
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
            fn (Product $product): array => $productPresenter->publicDto(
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

        $heroTitle = $storeSettings->localizedValue($storeSettings->hero_title, $locale, (string) __('ui.store_page_title', locale: $locale));
        $heroSubtitle = $storeSettings->localizedValue($storeSettings->hero_subtitle, $locale, (string) __('ui.store_page_subtitle', locale: $locale));
        $heroBadge = $storeSettings->localizedValue($storeSettings->hero_badge, $locale, (string) __('ui.store_hero_badge', locale: $locale));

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

        $pricePresets = $pageBuilder->pricePresets($locale, $shopBaseUrl, $filters);
        $trustBadges = $pageBuilder->trustBadges($locale);
        $filterBlocks = $storeSettings->activeFilterBlocks();

        $storefront = $pageBuilder->storefrontConfig([
            'heroBadge' => $heroBadge,
            'heroTitle' => $heroTitle,
            'heroSubtitle' => $heroSubtitle,
            'trustBadges' => $trustBadges,
            'filterBlocks' => $filterBlocks,
            'showFilters' => $storeSettings->show_filters_sidebar && $filterBlocks !== [],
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
        ProductPresenter $productPresenter,
        StorefrontPageBuilder $pageBuilder,
        string $slug,
    ): View {
        $locale = $this->resolveLocale();
        $version = SiteShellData::contentVersion();

        /** @var list<string> $validSlugs */
        $validSlugs = Cache::remember(
            'tiqnia.store_product_slugs.v'.$version,
            now()->addMinutes(30),
            static fn (): array => Product::query()->published()->pluck('slug')->values()->all(),
        );

        if (! in_array($slug, $validSlugs, true)) {
            abort(404);
        }

        $product = Product::query()
            ->published()
            ->with(['media', 'category.media', 'approvedReviews' => static fn ($query) => $query->limit(20)])
            ->where('slug', $slug)
            ->firstOrFail();

        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();
        $homeUrl = $origin.($locale === 'en' ? '/en' : '/');
        $shopBasePath = $locale === 'en' ? '/en/shop' : '/shop';
        $productUrl = $origin.$product->publicUrl($locale);

        $dto = $productPresenter->publicDto(
            $product,
            $locale,
            $storeSettings->low_stock_threshold,
            $storeSettings->enable_whatsapp_inquiry
                ? $whatsapp->forProduct((string) $product->getTranslation('name', $locale, true), $productUrl, $locale)
                : '',
            'hero',
        );

        $gallery = $product->galleryImages();
        $mediaSlides = $pageBuilder->productMediaSlides($product, $dto['name'], $gallery);
        $relatedProducts = $pageBuilder->relatedProductDtos($product, $locale, $origin);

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
                    ['name' => (string) __('ui.store_page_title', locale: $locale), 'url' => $origin.$shopBasePath],
                    ['name' => $dto['name'], 'url' => $productUrl],
                ]),
            ],
        );

        $usedIcons = array_merge(
            [$dto['placeholder']['icon']],
            array_map(static fn (array $p): string => $p['placeholder']['icon'], $relatedProducts),
        );

        $authCustomer = Auth::guard('customer')->user();
        $prefillReviewAuthor = $authCustomer instanceof Customer ? $authCustomer->name : '';

        $reviews = $product->approvedReviews->map(static fn (ProductReview $review): array => [
            'id' => $review->id,
            'authorName' => $review->author_name,
            'rating' => $review->rating,
            'title' => $review->title,
            'body' => $review->body,
            'isVerifiedBuyer' => (bool) $review->is_verified_buyer,
            'adminReply' => $review->admin_reply,
            'repliedAt' => $review->replied_at?->toDateString(),
            'createdAt' => $review->created_at?->toDateString(),
        ])->values()->all();

        return view('shop.show', [
            'shell' => $shell,
            'locale' => $locale,
            'product' => $dto,
            'gallery' => $gallery,
            'mediaSlides' => $mediaSlides,
            'relatedProducts' => $relatedProducts,
            'reviews' => $reviews,
            'prefillReviewAuthor' => $prefillReviewAuthor,
            'storefront' => $pageBuilder->storefrontConfig(),
            'loadMaterialSymbolsFont' => MaterialSymbolCatalog::needsFontForIcons($usedIcons),
            'shopBaseUrl' => url($shopBasePath),
            'seo' => $seo,
        ]);
    }
}
