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
        $sku = $product->barcode !== null && trim($product->barcode) !== '' ? trim($product->barcode) : null;
        $resolvedCover = $product->resolvedCover($coverConversion);

        return [
            'id' => $product->id,
            'slug' => $product->slug,
            'sku' => $sku,
            'name' => (string) $product->getTranslation('name', $locale, true),
            'description' => (string) $product->getTranslation('description', $locale, true),
            'salePrice' => $product->sale_price,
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
