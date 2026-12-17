<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\BackInStockAlertService;
use App\Services\ProductPlaceholderResolver;
use App\Services\SiteShellData;
use App\Services\StoreCatalogFilterService;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;
use Throwable;

// Target path in repo: app/Models/Product.php
// Pattern copied from App\Models\Service (media conversions, coverUrl,
// publicUrl, scopes, booted cache flush).
//
// SECURITY: cost_price is admin-only. It is deliberately absent from
// publicDto(). Never add it to a public DTO, Blade view, sitemap entry,
// or JSON-LD block. A Pest test asserts it never appears in public HTML.

#[Fillable([
    'product_category_id',
    'slug',
    'barcode',
    'name',
    'description',
    'seo_title',
    'seo_description',
    'sale_price',
    'cost_price',
    'stock_quantity',
    'min_stock',
    'track_serial',
    'internal_note',
    'is_featured',
    'placeholder_icon',
    'is_published',
    'sort_order',
])]
class Product extends Model implements HasMedia
{
    use HasTranslations;
    use InteractsWithMedia;

    /** @var list<string> */
    public array $translatable = [
        'name',
        'description',
        'seo_title',
        'seo_description',
    ];

    protected static function booted(): void
    {
        static::saving(static function (self $product): void {
            if (is_string($product->barcode)) {
                $trimmed = trim($product->barcode);
                $product->barcode = $trimmed !== '' ? $trimmed : null;
            }
        });

        static::saved(static function (): void {
            SiteShellData::flushCache();
        });

        static::updated(static function (self $product): void {
            $wasOutOfStock = $product->wasChanged('stock_quantity')
                && (int) $product->getOriginal('stock_quantity') <= 0;

            if ($wasOutOfStock && $product->is_published && $product->stock_quantity > 0) {
                try {
                    app(BackInStockAlertService::class)->notifyProductRestocked($product);
                } catch (Throwable) {
                    // Never allow stock-alert mail dispatch issues to fail a product or stock update.
                }
            }
        });

        static::deleted(static function (): void {
            SiteShellData::flushCache();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sale_price' => 'integer', // Piasters.
            'cost_price' => 'integer', // Piasters. Admin-only.
            'stock_quantity' => 'integer',
            'min_stock' => 'integer', // Admin-only POS threshold.
            'track_serial' => 'boolean', // Admin-only POS serial tracking flag.
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ProductCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('stock_quantity', '>', 0);
    }

    public function registerMediaCollections(): void
    {
        // Dedicated single primary cover image + multi-image gallery collection.
        $this->addMediaCollection('cover')->singleFile();
        $this->addMediaCollection('images');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->nonQueued()
            ->fit(Fit::Crop, 400, 300)
            ->format('webp')
            ->quality(80);

        $this->addMediaConversion('card')
            ->nonQueued()
            ->fit(Fit::Crop, 720, 480)
            ->format('webp')
            ->quality(82);

        $this->addMediaConversion('hero')
            ->nonQueued()
            ->fit(Fit::Contain, 1280, 720)
            ->format('webp')
            ->quality(82);
    }

    public function coverUrl(string $conversion = 'card'): ?string
    {
        $media = $this->getFirstMedia('cover') ?? $this->getFirstMedia('images');

        if ($media === null) {
            return null;
        }

        $url = $media->hasGeneratedConversion($conversion)
            ? $media->getUrl($conversion)
            : $media->getUrl();

        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) && $path !== '' ? $path : $url;
    }

    /**
     * Returns additional gallery images without duplicating the primary cover.
     *
     * @return list<array{thumb: string, full: string}>
     */
    public function galleryImages(): array
    {
        $hasDedicatedCover = $this->getFirstMedia('cover') !== null;
        $collection = $this->getMedia('images');
        $items = $hasDedicatedCover ? $collection : $collection->skip(1);

        return $items
            ->map(static function (Media $media): array {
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
    }

    public function publicUrl(string $locale = 'ar'): string
    {
        return ($locale === 'ar' ? '' : '/'.$locale).'/shop/'.$this->slug;
    }

    /** Sale price in EGP (display only — never use for arithmetic). */
    public function salePriceEgp(): float
    {
        return Money::toEgp($this->sale_price);
    }

    /** Formatted sale price, e.g. "520.00 ج.م" / "520.00 EGP". */
    public function formattedSalePrice(string $locale = 'ar'): string
    {
        return Money::format($this->sale_price, $locale);
    }

    public function isOutOfStock(): bool
    {
        return $this->stock_quantity <= 0;
    }

    public function effectiveMinStock(int $defaultThreshold): int
    {
        return $this->min_stock ?? $defaultThreshold;
    }

    public function isLowStock(int $threshold): bool
    {
        $effectiveThreshold = $this->effectiveMinStock($threshold);

        return $this->stock_quantity > 0 && $this->stock_quantity <= $effectiveThreshold;
    }

    /**
     * Resolves the best available public cover image URL following priority:
     * 1. Product's own uploaded image
     * 2. Category's default uploaded cover image
     * 3. Null (triggers category-aware Material/SVG placeholder artwork)
     *
     * @return array{url: ?string, isCategoryFallback: bool}
     */
    public function resolvedCover(string $conversion = 'card'): array
    {
        $ownCover = $this->coverUrl($conversion);

        if ($ownCover !== null) {
            return [
                'url' => $ownCover,
                'isCategoryFallback' => false,
            ];
        }

        $categoryCover = $this->category?->coverUrl($conversion);

        if ($categoryCover !== null) {
            return [
                'url' => $categoryCover,
                'isCategoryFallback' => true,
            ];
        }

        return [
            'url' => null,
            'isCategoryFallback' => false,
        ];
    }

    /**
     * The ONLY product data a public controller may pass to a view.
     * cost_price is intentionally absent.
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
    public function publicDto(string $locale, int $lowStockThreshold, string $whatsappUrl, string $coverConversion = 'card'): array
    {
        $sku = $this->barcode !== null && trim($this->barcode) !== '' ? trim($this->barcode) : null;
        $resolvedCover = $this->resolvedCover($coverConversion);

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'sku' => $sku,
            'name' => (string) $this->getTranslation('name', $locale, true),
            'description' => (string) $this->getTranslation('description', $locale, true),
            'salePrice' => $this->sale_price,
            'hasPrice' => $this->sale_price > 0,
            'formattedSalePrice' => $this->formattedSalePrice($locale),
            'stockQuantity' => $this->stock_quantity,
            'inStock' => ! $this->isOutOfStock(),
            'lowStock' => $this->isLowStock($lowStockThreshold),
            'isFeatured' => (bool) $this->is_featured,
            'cover' => $resolvedCover['url'],
            'coverIsCategoryFallback' => $resolvedCover['isCategoryFallback'],
            'url' => $this->publicUrl($locale),
            'categorySlug' => (string) ($this->category->slug ?? ''),
            'categoryName' => (string) $this->category?->getTranslation('name', $locale, true),
            'brand' => app(StoreCatalogFilterService::class)->detectBrandForProduct($this, $locale),
            'placeholder' => app(ProductPlaceholderResolver::class)->forProduct($this),
            'whatsappUrl' => $whatsappUrl,
        ];
    }
}
