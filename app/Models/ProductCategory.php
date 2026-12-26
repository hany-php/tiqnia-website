<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\FlushesContentCache;
use App\Support\PosSyncContext;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable([
    'sync_uuid',
    'slug',
    'name',
    'sort_order',
    'is_active',
    'placeholder_icon',
    'version',
    'last_origin',
    'deleted_at',
])]
class ProductCategory extends Model implements HasMedia
{
    use FlushesContentCache;
    use HasTranslations;
    use InteractsWithMedia;
    use SoftDeletes;

    /** @var list<string> */
    public array $translatable = ['name'];

    protected static function booted(): void
    {
        static::creating(static function (self $category): void {
            if (! is_string($category->sync_uuid) || trim($category->sync_uuid) === '') {
                $category->sync_uuid = (string) Str::uuid();
            }

            if ((int) $category->version < 1) {
                $category->version = 1;
            }

            if (PosSyncContext::isPosOrigin()) {
                $category->last_origin = 'pos';
            } elseif (trim((string) $category->last_origin) === '') {
                $category->last_origin = 'website';
            }
        });

        static::updating(static function (self $category): void {
            if (PosSyncContext::isPosOrigin()) {
                return;
            }

            $dirty = array_diff(array_keys($category->getDirty()), ['updated_at', 'last_origin', 'version']);
            if ($dirty === []) {
                return;
            }

            $category->last_origin = 'website';
            $category->version = max(1, (int) $category->getOriginal('version', 1)) + 1;
        });

        static::forceDeleting(static function (self $category): bool {
            $hasOrderedProducts = OrderItem::query()
                ->whereHas('product', static function (Builder $query) use ($category): void {
                    $query->withTrashed()->where('product_category_id', $category->id);
                })
                ->exists();

            return ! $hasOrderedProducts;
        });

        static::deleted(static function (self $category): void {
            if ($category->isForceDeleting() || PosSyncContext::isPosOrigin()) {
                return;
            }

            $nextVersion = max(1, (int) $category->version) + 1;
            $nowUtc = now('UTC');

            $category->newQueryWithoutScopes()
                ->whereKey($category->getKey())
                ->update([
                    'is_active' => false,
                    'last_origin' => 'website',
                    'version' => $nextVersion,
                    'updated_at' => $nowUtc,
                ]);

            $category->forceFill([
                'is_active' => false,
                'last_origin' => 'website',
                'version' => $nextVersion,
                'updated_at' => $nowUtc,
            ])->syncOriginalAttributes(['is_active', 'last_origin', 'version', 'updated_at']);
        });

        static::restored(static function (self $category): void {
            if (PosSyncContext::isPosOrigin()) {
                return;
            }

            $nextVersion = max(1, (int) $category->version) + 1;
            $nowUtc = now('UTC');

            $category->newQueryWithoutScopes()
                ->whereKey($category->getKey())
                ->update([
                    'last_origin' => 'website',
                    'version' => $nextVersion,
                    'updated_at' => $nowUtc,
                ]);

            $category->forceFill([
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
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'version' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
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

    public function displayName(string $locale): string
    {
        if ($locale === 'en') {
            $rawEn = trim((string) $this->getTranslation('name', 'en', false));
            $looksRaw = $rawEn === ''
                || strtolower($rawEn) === strtolower($this->slug)
                || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)+$/', $rawEn) === 1
                || preg_match('/\p{Arabic}/u', $rawEn) === 1;

            if ($looksRaw) {
                return self::humanizeEnglishName($this->slug, $rawEn);
            }

            return $rawEn;
        }

        $localized = trim((string) $this->getTranslation('name', $locale, true));

        return $localized !== '' ? $localized : $this->slug;
    }

    public static function humanizeEnglishName(string $slug, string $rawEn = ''): string
    {
        $normalizedSlug = strtolower(trim($slug));

        $known = [
            'cctv-cameras' => 'CCTV Cameras',
            'cameras' => 'CCTV Cameras',
            'dvr' => 'DVR & Recorders',
            'dvr-nvr' => 'DVR & NVR Recorders',
            'mice-keyboards' => 'Mice & Keyboards',
            'desktop-hard-disks' => 'Desktop Hard Disks',
            'hard-disks' => 'Hard Disks',
            'laptops' => 'Laptops',
            'desktop-pcs' => 'Desktop PCs',
            'flash-drives' => 'Flash Drives',
            'memory-cards' => 'Memory Cards',
            'ram-desktop' => 'Desktop RAM',
            'desktop-ram' => 'Desktop RAM',
            'monitors' => 'Monitors',
            'kashyr' => 'Cashier & POS Systems',
            'cashier' => 'Cashier & POS Systems',
            'pos' => 'Cashier & POS Systems',
            'computer-accessories' => 'Computer Accessories',
            'accessories' => 'Computer Accessories',
        ];

        if (isset($known[$normalizedSlug])) {
            return $known[$normalizedSlug];
        }

        if (preg_match('/كاشير/u', $rawEn) === 1) {
            return 'Cashier & POS Systems';
        }

        $source = $normalizedSlug !== '' ? $normalizedSlug : strtolower(trim($rawEn));
        $parts = preg_split('/[-_\s]+/', $source) ?: [];
        $acronyms = [
            'cctv' => 'CCTV',
            'dvr' => 'DVR',
            'nvr' => 'NVR',
            'pc' => 'PC',
            'pcs' => 'PCs',
            'ram' => 'RAM',
            'ssd' => 'SSD',
            'hdd' => 'HDD',
            'usb' => 'USB',
            'pos' => 'POS',
            'hdmi' => 'HDMI',
            'vga' => 'VGA',
            'led' => 'LED',
            'ip' => 'IP',
        ];

        $words = [];
        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            $words[] = $acronyms[$part] ?? ucfirst($part);
        }

        return $words !== [] ? implode(' ', $words) : $slug;
    }

    public function coverUrl(string $conversion = 'card'): ?string
    {
        $media = $this->getFirstMedia('cover');

        if ($media === null) {
            return null;
        }

        $url = $media->hasGeneratedConversion($conversion)
            ? $media->getUrl($conversion)
            : $media->getUrl();

        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) && $path !== '' ? $path : $url;
    }
}
