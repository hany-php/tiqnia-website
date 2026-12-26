<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\FlushesContentCache;
use App\Support\Money;
use App\Support\PosSyncContext;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

// Target path in repo: app/Models/Product.php
// Pattern copied from App\Models\Service (media conversions, coverUrl,
// publicUrl, scopes, FlushesContentCache trait).
//
// SECURITY: cost_price is admin-only. It is deliberately absent from
// ProductPresenter::publicDto(). Never add it to a public DTO, Blade view,
// sitemap entry, or JSON-LD block. A Pest test asserts it never appears in public HTML.

/**
 * @property Carbon|null $sale_ends_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable([
    'sync_uuid',
    'product_category_id',
    'slug',
    'barcode',
    'sku',
    'brand',
    'model',
    'name',
    'short_description',
    'description',
    'specs',
    'seo_title',
    'seo_description',
    'sale_price',
    'compare_at_price',
    'sale_ends_at',
    'cost_price',
    'stock_quantity',
    'min_stock',
    'track_serial',
    'warranty_months',
    'internal_note',
    'is_featured',
    'approved_reviews_count',
    'approved_reviews_avg',
    'placeholder_icon',
    'is_published',
    'sort_order',
    'version',
    'last_origin',
    'deleted_at',
])]
class Product extends Model implements HasMedia
{
    use FlushesContentCache;
    use HasTranslations;
    use InteractsWithMedia;
    use SoftDeletes;

    /** @var list<string> */
    public array $translatable = [
        'name',
        'short_description',
        'description',
        'specs',
        'seo_title',
        'seo_description',
    ];

    protected static function booted(): void
    {
        static::saving(static function (self $product): void {
            foreach (['barcode', 'sku', 'brand', 'model'] as $field) {
                $val = $product->getAttribute($field);
                if (is_string($val)) {
                    $trimmed = trim($val);
                    $product->setAttribute($field, $trimmed !== '' ? $trimmed : null);
                }
            }
        });

        static::creating(static function (self $product): void {
            if (! is_string($product->sync_uuid) || trim($product->sync_uuid) === '') {
                $product->sync_uuid = (string) Str::uuid();
            }

            if ((int) $product->version < 1) {
                $product->version = 1;
            }

            if (PosSyncContext::isPosOrigin()) {
                $product->last_origin = 'pos';
            } elseif (trim((string) $product->last_origin) === '') {
                $product->last_origin = 'website';
            }
        });

        static::updating(static function (self $product): void {
            if (PosSyncContext::isPosOrigin()) {
                return;
            }

            $ignored = [
                'stock_quantity',
                'approved_reviews_count',
                'approved_reviews_avg',
                'updated_at',
                'last_origin',
                'version',
            ];
            $dirty = array_diff(array_keys($product->getDirty()), $ignored);
            if ($dirty === []) {
                return;
            }

            $product->last_origin = 'website';
            $product->version = max(1, (int) $product->getOriginal('version', 1)) + 1;
        });

        static::forceDeleting(static function (self $product): bool {
            return ! OrderItem::query()->where('product_id', $product->id)->exists();
        });

        static::deleted(static function (self $product): void {
            if ($product->isForceDeleting() || PosSyncContext::isPosOrigin()) {
                return;
            }

            $nextVersion = max(1, (int) $product->version) + 1;
            $nowUtc = now('UTC');

            $product->newQueryWithoutScopes()
                ->whereKey($product->getKey())
                ->update([
                    'is_published' => false,
                    'last_origin' => 'website',
                    'version' => $nextVersion,
                    'updated_at' => $nowUtc,
                ]);

            $product->forceFill([
                'is_published' => false,
                'last_origin' => 'website',
                'version' => $nextVersion,
                'updated_at' => $nowUtc,
            ])->syncOriginalAttributes(['is_published', 'last_origin', 'version', 'updated_at']);
        });

        static::restored(static function (self $product): void {
            if (PosSyncContext::isPosOrigin()) {
                return;
            }

            $nextVersion = max(1, (int) $product->version) + 1;
            $nowUtc = now('UTC');

            $product->newQueryWithoutScopes()
                ->whereKey($product->getKey())
                ->update([
                    'last_origin' => 'website',
                    'version' => $nextVersion,
                    'updated_at' => $nowUtc,
                ]);

            $product->forceFill([
                'last_origin' => 'website',
                'version' => $nextVersion,
                'updated_at' => $nowUtc,
            ])->syncOriginalAttributes(['last_origin', 'version', 'updated_at']);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sale_price' => 'integer', // Piasters.
            'compare_at_price' => 'integer', // Piasters. Optional strikethrough price.
            'sale_ends_at' => 'datetime',
            'cost_price' => 'integer', // Piasters. Admin-only.
            'stock_quantity' => 'integer',
            'min_stock' => 'integer', // Admin-only POS threshold.
            'track_serial' => 'boolean', // Admin-only POS serial tracking flag.
            'warranty_months' => 'integer',
            'is_featured' => 'boolean',
            'approved_reviews_count' => 'integer',
            'approved_reviews_avg' => 'float',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
            'version' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ProductCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id')->withTrashed();
    }

    /**
     * @return HasMany<ProductReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    /**
     * @return HasMany<ProductReview, $this>
     */
    public function approvedReviews(): HasMany
    {
        return $this->hasMany(ProductReview::class)
            ->where('is_approved', true)
            ->latest('id');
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

    public function hasActiveDiscount(): bool
    {
        if ($this->compare_at_price === null || $this->sale_price <= 0) {
            return false;
        }

        if ($this->compare_at_price <= $this->sale_price) {
            return false;
        }

        if ($this->sale_ends_at !== null && $this->sale_ends_at->isPast()) {
            return false;
        }

        return true;
    }

    public function hasFlashCountdown(): bool
    {
        return $this->hasActiveDiscount()
            && $this->sale_ends_at !== null
            && $this->sale_ends_at->isFuture();
    }

    public function discountPercent(): int
    {
        if (! $this->hasActiveDiscount() || $this->compare_at_price === null || $this->compare_at_price <= 0) {
            return 0;
        }

        $percent = (int) round((($this->compare_at_price - $this->sale_price) / $this->compare_at_price) * 100);

        return max(1, min(99, $percent));
    }

    public function formattedCompareAtPrice(string $locale = 'ar'): ?string
    {
        if (! $this->hasActiveDiscount() || $this->compare_at_price === null) {
            return null;
        }

        return Money::format($this->compare_at_price, $locale);
    }

    /**
     * Returns cleaned structured product specifications for the requested locale.
     *
     * @return list<array{label: string, value: string}>
     */
    public function localizedSpecs(string $locale = 'ar'): array
    {
        $raw = $this->getTranslation('specs', $locale, true);

        if (! is_array($raw)) {
            return [];
        }

        $specs = [];
        foreach ($raw as $row) {
            if (! is_array($row)) {
                continue;
            }

            $rawLabel = $row['label'] ?? '';
            $rawValue = $row['value'] ?? '';
            $label = is_scalar($rawLabel) ? trim((string) $rawLabel) : '';
            $value = is_scalar($rawValue) ? trim((string) $rawValue) : '';

            if ($label === '' || $value === '') {
                continue;
            }

            $specs[] = [
                'label' => mb_substr($label, 0, 120),
                'value' => mb_substr($value, 0, 300),
            ];

            if (count($specs) >= 40) {
                break;
            }
        }

        return $specs;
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
}
