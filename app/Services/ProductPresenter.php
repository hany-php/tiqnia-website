<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;

final class ProductPresenter
{
    public function __construct(
        private readonly StoreCatalogFilterService $catalogFilterService,
        private readonly ProductPlaceholderResolver $placeholderResolver,
    ) {}

    /**
     * Build the public storefront DTO for a product without leaking admin-only POS columns.
     *
     * @return array{
     *     id: int,
     *     slug: string,
     *     sku: ?string,
     *     name: string,
     *     description: string,
     *     salePrice: int,
     *     compareAtPrice: ?int,
     *     hasActiveDiscount: bool,
     *     discountPercent: int,
     *     formattedCompareAtPrice: ?string,
     *     hasFlashCountdown: bool,
     *     saleEndsAtIso: ?string,
     *     warrantyMonths: ?int,
     *     reviewsCount: int,
     *     reviewsAvg: float,
     *     specs: list<array{label: string, value: string}>,
     *     hasPrice: bool,
     *     formattedSalePrice: string,
     *     stockQuantity: int,
     *     inStock: bool,
     *     lowStock: bool,
     *     isFeatured: bool,
     *     cover: ?string,
     *     coverIsCategoryFallback: bool,
     *     url: string,
     *     categorySlug: string,
     *     categoryName: string,
     *     brand: ?array{slug: string, badge: string, label: string},
     *     placeholder: array{archetype: string, icon: string, tone: string},
     *     whatsappUrl: string
     * }
     */
    public function publicDto(
        Product $product,
        string $locale,
        int $lowStockThreshold,
        string $whatsappUrl,
        string $coverConversion = 'card',
    ): array {
        $skuSource = $product->sku !== null && trim($product->sku) !== ''
            ? $product->sku
            : $product->barcode;
        $sku = $skuSource !== null && trim($skuSource) !== '' ? trim($skuSource) : null;
        $resolvedCover = $product->resolvedCover($coverConversion);
        $hasActiveDiscount = $product->hasActiveDiscount();
        $hasFlashCountdown = $product->hasFlashCountdown();

        return [
            'id' => $product->id,
            'slug' => $product->slug,
            'sku' => $sku,
            'name' => (string) $product->getTranslation('name', $locale, true),
            'description' => (string) $product->getTranslation('description', $locale, true),
            'salePrice' => $product->sale_price,
            'compareAtPrice' => $hasActiveDiscount ? $product->compare_at_price : null,
            'hasActiveDiscount' => $hasActiveDiscount,
            'discountPercent' => $product->discountPercent(),
            'formattedCompareAtPrice' => $product->formattedCompareAtPrice($locale),
            'hasFlashCountdown' => $hasFlashCountdown,
            'saleEndsAtIso' => $hasFlashCountdown ? $product->sale_ends_at?->toIso8601String() : null,
            'warrantyMonths' => $product->warranty_months !== null && $product->warranty_months > 0 ? $product->warranty_months : null,
            'reviewsCount' => max(0, (int) $product->approved_reviews_count),
            'reviewsAvg' => round(max(0.0, min(5.0, (float) $product->approved_reviews_avg)), 2),
            'specs' => $product->localizedSpecs($locale),
            'hasPrice' => $product->sale_price > 0,
            'formattedSalePrice' => $product->formattedSalePrice($locale),
            'stockQuantity' => $product->stock_quantity,
            'inStock' => ! $product->isOutOfStock(),
            'lowStock' => $product->isLowStock($lowStockThreshold),
            'isFeatured' => (bool) $product->is_featured,
            'cover' => $resolvedCover['url'],
            'coverIsCategoryFallback' => $resolvedCover['isCategoryFallback'],
            'url' => $product->publicUrl($locale),
            'categorySlug' => (string) ($product->category->slug ?? ''),
            'categoryName' => (string) $product->category?->getTranslation('name', $locale, true),
            'brand' => $this->catalogFilterService->detectBrandForProduct($product, $locale),
            'placeholder' => $this->placeholderResolver->forProduct($product),
            'whatsappUrl' => $whatsappUrl,
        ];
    }
}
