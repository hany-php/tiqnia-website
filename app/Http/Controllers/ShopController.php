<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\JsonLdBuilder;
use App\Services\SeoMetaBuilder;
use App\Services\SiteShellData;
use App\Services\WhatsAppLinkBuilder;
use App\Settings\StoreSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

// Target path in repo: app/Http/Controllers/ShopController.php
// Pattern copied from App\Http\Controllers\ServiceController (index/show,
// 30-minute cached DTOs keyed by content version + locale, SeoMetaBuilder
// + JsonLdBuilder, resolveLocale(), view('shop.index' | 'shop.show')).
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
    ): View {
        $locale = $this->resolveLocale();
        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();
        $homeUrl = $origin.($locale === 'en' ? '/en' : '/');
        $shopUrl = $origin.($locale === 'en' ? '/en/shop' : '/shop');

        $categorySlug = $request->query('category');
        $search = is_string($request->query('q')) ? trim((string) $request->query('q')) : '';
        $sort = in_array($request->query('sort'), ['price_asc', 'price_desc', 'newest'], true)
            ? (string) $request->query('sort')
            : 'default';

        $categorySlug = is_string($categorySlug) && preg_match('/^[a-z0-9-]+$/', $categorySlug) === 1
            ? $categorySlug
            : null;

        /** @var list<array{slug: string, name: string}> $categories */
        $categories = Cache::remember(
            'tiqnia.store_categories_dto.v'.SiteShellData::contentVersion().'.'.$locale,
            now()->addMinutes(30),
            static fn (): array => ProductCategory::query()
                ->active()
                ->ordered()
                ->get()
                ->map(static fn (ProductCategory $category): array => [
                    'slug' => $category->slug,
                    'name' => (string) $category->getTranslation('name', $locale, true),
                ])
                ->values()
                ->all(),
        );

        $escapedSearch = $search !== ''
            ? str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search)
            : '';

        $products = Product::query()
            ->published()
            ->with('media', 'category')
            ->when($categorySlug !== null, static fn ($query) => $query->whereHas(
                'category',
                static fn ($q) => $q->where('slug', $categorySlug),
            ))
            ->when($escapedSearch !== '', static fn ($query) => $query->where(
                static fn ($nested) => $nested
                    ->where('name->ar', 'like', '%'.$escapedSearch.'%')
                    ->orWhere('name->en', 'like', '%'.$escapedSearch.'%'),
            ))
            ->when($sort === 'price_asc', static fn ($query) => $query->orderBy('sale_price'))
            ->when($sort === 'price_desc', static fn ($query) => $query->orderByDesc('sale_price'))
            ->when($sort === 'newest', static fn ($query) => $query->orderByDesc('created_at'))
            ->when($sort === 'default', static fn ($query) => $query->ordered())
            ->paginate(24)
            ->withQueryString();

        $items = $products->getCollection()->map(
            fn (Product $product): array => $product->publicDto(
                $locale,
                $storeSettings->low_stock_threshold,
                $whatsapp->forProduct(
                    (string) $product->getTranslation('name', $locale, true),
                    $origin.$product->publicUrl($locale),
                    $locale,
                ),
            ),
        )->all();

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $locale === 'en' ? '/en/shop' : '/shop',
            baseUrl: $origin,
            pageTitle: (string) __('ui.store_page_title', locale: $locale),
            description: (string) __('ui.store_page_subtitle', locale: $locale),
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
                $jsonLdBuilder->breadcrumbList([
                    ['name' => (string) __('ui.breadcrumb_home', locale: $locale), 'url' => $homeUrl],
                    ['name' => (string) __('ui.store_page_title', locale: $locale), 'url' => $shopUrl],
                ]),
            ],
        );

        return view('shop.index', [
            'shell' => $shell,
            'locale' => $locale,
            'categories' => $categories,
            'products' => $items,
            'paginator' => $products,
            'selectedCategory' => $categorySlug,
            'search' => $search,
            'sort' => $sort,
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
            ->with('media', 'category')
            ->where('slug', $slug)
            ->firstOrFail();

        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();
        $homeUrl = $origin.($locale === 'en' ? '/en' : '/');
        $shopUrl = $origin.($locale === 'en' ? '/en/shop' : '/shop');
        $productUrl = $origin.$product->publicUrl($locale);

        $dto = $product->publicDto(
            $locale,
            $storeSettings->low_stock_threshold,
            $whatsapp->forProduct(
                (string) $product->getTranslation('name', $locale, true),
                $productUrl,
                $locale,
            ),
        );

        $gallery = $product->getMedia('images')
            ->skip(1)
            ->map(static function ($media): array {
                $thumbUrl = $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl();
                $heroUrl = $media->hasGeneratedConversion('hero') ? $media->getUrl('hero') : $media->getUrl();

                $thumbPath = parse_url($thumbUrl, PHP_URL_PATH);
                $heroPath = parse_url($heroUrl, PHP_URL_PATH);

                return [
                    'thumb' => is_string($thumbPath) && $thumbPath !== '' ? $thumbPath : $thumbUrl,
                    'full' => is_string($heroPath) && $heroPath !== '' ? $heroPath : $heroUrl,
                ];
            })
            ->values()
            ->all();

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $product->publicUrl($locale),
            baseUrl: $origin,
            pageTitle: $dto['name'].' | '.$shell->companyName,
            description: $dto['description'] !== '' ? $dto['description'] : (string) __('ui.store_page_subtitle', locale: $locale),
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

        return view('shop.show', [
            'shell' => $shell,
            'locale' => $locale,
            'product' => $dto,
            'gallery' => $gallery,
            'seo' => $seo,
        ]);
    }
}
