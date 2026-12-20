<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\FlushesContentCache;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

#[Fillable([
    'slug',
    'name',
    'description',
    'bundle_price',
    'is_featured',
    'is_published',
    'sort_order',
])]
class ProductBundle extends Model implements HasMedia
{
    use FlushesContentCache;
    use HasTranslations;
    use InteractsWithMedia;

    /** @var list<string> */
    public array $translatable = [
        'name',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bundle_price' => 'integer', // Piasters.
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<ProductBundleItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ProductBundleItem::class)->orderBy('id');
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

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')->singleFile();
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
        $media = $this->getFirstMedia('cover');

        if ($media === null) {
            foreach ($this->items as $item) {
                $fallback = $item->product?->coverUrl($conversion);
                if ($fallback !== null) {
                    return $fallback;
                }
            }

            return null;
        }

        $url = $media->hasGeneratedConversion($conversion)
            ? $media->getUrl($conversion)
            : $media->getUrl();

        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) && $path !== '' ? $path : $url;
    }

    /**
     * Returns all images representing this bundle (custom cover first if uploaded,
     * followed by each component product's cover image, deduplicated by URL).
     *
     * @return list<array{url: string, thumb: string, alt: string}>
     */
    public function galleryImages(string $locale = 'ar'): array
    {
        $slides = [];
        $seen = [];
        $bundleTitle = (string) $this->getTranslation('name', $locale, true);

        $customMedia = $this->getFirstMedia('cover');
        if ($customMedia !== null) {
            $heroRaw = $customMedia->hasGeneratedConversion('hero') ? $customMedia->getUrl('hero') : $customMedia->getUrl();
            $thumbRaw = $customMedia->hasGeneratedConversion('thumb') ? $customMedia->getUrl('thumb') : $heroRaw;
            $heroPath = parse_url($heroRaw, PHP_URL_PATH);
            $thumbPath = parse_url($thumbRaw, PHP_URL_PATH);
            $url = is_string($heroPath) && $heroPath !== '' ? $heroPath : $heroRaw;
            $thumb = is_string($thumbPath) && $thumbPath !== '' ? $thumbPath : $thumbRaw;
            $slides[] = ['url' => $url, 'thumb' => $thumb, 'alt' => $bundleTitle];
            $seen[$url] = true;
        }

        $items = $this->relationLoaded('items') ? $this->items : $this->items()->with('product.media')->get();
        foreach ($items as $item) {
            $product = $item->product;
            if ($product === null) {
                continue;
            }

            $heroUrl = $product->coverUrl('hero');
            if ($heroUrl === null || isset($seen[$heroUrl])) {
                continue;
            }

            $thumbUrl = $product->coverUrl('thumb') ?? $heroUrl;
            $slides[] = [
                'url' => $heroUrl,
                'thumb' => $thumbUrl,
                'alt' => (string) $product->getTranslation('name', $locale, true),
            ];
            $seen[$heroUrl] = true;
        }

        return $slides;
    }

    /**
     * Returns images for compact bundle cards: single custom cover when uploaded,
     * otherwise up to $limit distinct component product images for a collage grid.
     *
     * @return array{isCustomCover: bool, images: list<array{url: string, alt: string}>, extraCount: int}
     */
    public function cardImages(string $locale = 'ar', int $limit = 4): array
    {
        $bundleTitle = (string) $this->getTranslation('name', $locale, true);
        $customMedia = $this->getFirstMedia('cover');

        if ($customMedia !== null) {
            $raw = $customMedia->hasGeneratedConversion('card') ? $customMedia->getUrl('card') : $customMedia->getUrl();
            $path = parse_url($raw, PHP_URL_PATH);

            return [
                'isCustomCover' => true,
                'images' => [['url' => is_string($path) && $path !== '' ? $path : $raw, 'alt' => $bundleTitle]],
                'extraCount' => 0,
            ];
        }

        $all = [];
        $seen = [];
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->with('product.media')->get();

        foreach ($items as $item) {
            $product = $item->product;
            if ($product === null) {
                continue;
            }

            $url = $product->coverUrl('card');
            if ($url === null || isset($seen[$url])) {
                continue;
            }

            $all[] = [
                'url' => $url,
                'alt' => (string) $product->getTranslation('name', $locale, true),
            ];
            $seen[$url] = true;
        }

        $safeLimit = max(1, $limit);
        $total = count($all);

        return [
            'isCustomCover' => false,
            'images' => array_slice($all, 0, $safeLimit),
            'extraCount' => max(0, $total - $safeLimit),
        ];
    }

    public function publicUrl(string $locale = 'ar'): string
    {
        return ($locale === 'ar' ? '' : '/'.$locale).'/bundles/'.$this->slug;
    }

    public function effectiveStock(): int
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->with('product')->get();

        if ($items->isEmpty()) {
            return 0;
        }

        $minSets = null;

        foreach ($items as $item) {
            $product = $item->product;
            $qty = max(1, (int) $item->quantity);

            if ($product === null || ! $product->is_published || $product->stock_quantity < $qty) {
                return 0;
            }

            $sets = intdiv($product->stock_quantity, $qty);
            $minSets = $minSets === null ? $sets : min($minSets, $sets);
        }

        return max(0, $minSets ?? 0);
    }

    public function componentsTotal(): int
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->with('product')->get();
        $total = 0;

        foreach ($items as $item) {
            if ($item->product === null) {
                continue;
            }

            $total += $item->product->sale_price * max(1, (int) $item->quantity);
        }

        return $total;
    }

    public function savingsAmount(): int
    {
        return max(0, $this->componentsTotal() - $this->bundle_price);
    }

    public function savingsPercent(): int
    {
        $componentsTotal = $this->componentsTotal();
        $savings = $this->savingsAmount();

        if ($componentsTotal <= 0 || $savings <= 0) {
            return 0;
        }

        return max(1, min(99, (int) round(($savings / $componentsTotal) * 100)));
    }

    public function formattedBundlePrice(string $locale = 'ar'): string
    {
        return Money::format($this->bundle_price, $locale);
    }

    public function formattedComponentsTotal(string $locale = 'ar'): string
    {
        return Money::format($this->componentsTotal(), $locale);
    }

    public function formattedSavingsAmount(string $locale = 'ar'): string
    {
        return Money::format($this->savingsAmount(), $locale);
    }
}
