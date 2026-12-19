<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;
use App\Settings\StoreSettings;

final class StorefrontPageBuilder
{
    public function __construct(
        private readonly StoreSettings $storeSettings,
        private readonly StoreCatalogFilterService $filterService,
        private readonly ProductPresenter $productPresenter,
        private readonly WhatsAppLinkBuilder $whatsapp,
    ) {}

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    public function storefrontConfig(array $extra = []): array
    {
        return array_merge([
            'enableCart' => $this->storeSettings->enable_cart,
            'enableWhatsapp' => $this->storeSettings->enable_whatsapp_inquiry,
            'showHeroBanner' => $this->storeSettings->show_hero_banner,
            'showHeroSearch' => $this->storeSettings->show_hero_search,
            'showTrustBadges' => $this->storeSettings->show_trust_badges,
            'showCategoryStrip' => $this->storeSettings->show_category_strip,
            'sidebarPosition' => $this->storeSettings->sidebar_position === 'end' ? 'end' : 'start',
            'desktopColumns' => $this->storeSettings->resolvedDesktopColumns(),
            'cardStyle' => $this->storeSettings->resolvedCardStyle(),
            'placeholderStyle' => $this->storeSettings->resolvedPlaceholderStyle(),
            'showCardBrandBadge' => $this->storeSettings->show_card_brand_badge,
            'showCardSku' => $this->storeSettings->show_card_sku,
            'showCardStockBadge' => $this->storeSettings->show_card_stock_badge,
            'showRelatedProducts' => $this->storeSettings->show_related_products,
        ], $extra);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{label: string, min: ?int, max: ?int, active: bool, url: string}>
     */
    public function pricePresets(string $locale, string $shopBaseUrl, array $filters): array
    {
        $rawPresets = $this->storeSettings->price_presets !== []
            ? $this->storeSettings->price_presets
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
                'url' => $this->filterService->buildUrl($shopBaseUrl, $filters, ['min_price' => $min, 'max_price' => $max]),
            ];
        }

        return $pricePresets;
    }

    /**
     * @return list<array{icon: string, label: string}>
     */
    public function trustBadges(string $locale): array
    {
        $rawTrustBadges = $this->storeSettings->trust_badges !== []
            ? $this->storeSettings->trust_badges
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

        return $trustBadges;
    }

    /**
     * @param  list<array{thumb: string, full: string}>  $gallery
     * @return list<array{thumb: string, full: string, alt: string}>
     */
    public function productMediaSlides(Product $product, string $productName, array $gallery): array
    {
        $mediaSlides = [];
        $ownHeroCover = $product->coverUrl('hero');
        if ($ownHeroCover !== null) {
            $mediaSlides[] = [
                'thumb' => $product->coverUrl('thumb') ?? $ownHeroCover,
                'full' => $ownHeroCover,
                'alt' => $productName,
            ];
        }

        foreach ($gallery as $index => $galleryImage) {
            $mediaSlides[] = [
                'thumb' => $galleryImage['thumb'],
                'full' => $galleryImage['full'],
                'alt' => $productName.' ('.($index + 2).')',
            ];
        }

        return $mediaSlides;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function relatedProductDtos(Product $product, string $locale, string $origin): array
    {
        if (! $this->storeSettings->show_related_products) {
            return [];
        }

        return Product::query()
            ->published()
            ->with('media', 'category.media')
            ->where('product_category_id', $product->product_category_id)
            ->where('id', '!=', $product->id)
            ->orderByDesc('is_featured')
            ->ordered()
            ->limit(4)
            ->get()
            ->map(
                fn (Product $related): array => $this->productPresenter->publicDto(
                    $related,
                    $locale,
                    $this->storeSettings->low_stock_threshold,
                    $this->storeSettings->enable_whatsapp_inquiry
                        ? $this->whatsapp->forProduct(
                            (string) $related->getTranslation('name', $locale, true),
                            $origin.$related->publicUrl($locale),
                            $locale,
                        )
                        : '',
                ),
            )
            ->all();
    }
}
