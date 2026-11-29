<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\MaterialSymbolCatalog;
use App\Services\SiteShellData;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

#[Fillable([
    'project_category_id',
    'service_id',
    'slug',
    'placeholder_icon',
    'title',
    'summary',
    'challenge',
    'solution',
    'results',
    'location',
    'seo_title',
    'seo_description',
    'completed_year',
    'is_sample',
    'is_featured',
    'is_published',
    'sort_order',
])]
class Project extends Model implements HasMedia
{
    use HasTranslations;
    use InteractsWithMedia;

    /** @var list<string> */
    public array $translatable = [
        'title',
        'summary',
        'challenge',
        'solution',
        'results',
        'location',
        'seo_title',
        'seo_description',
    ];

    protected static function booted(): void
    {
        static::saved(static function (): void {
            SiteShellData::flushCache();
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
            'project_category_id' => 'integer',
            'service_id' => 'integer',
            'completed_year' => 'integer',
            'is_sample' => 'boolean',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ProjectCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProjectCategory::class, 'project_category_id');
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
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
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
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
        $this->addMediaCollection('gallery');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->nonQueued()
            ->fit(Fit::Crop, 400, 300)
            ->format('webp')
            ->quality(78);

        $this->addMediaConversion('card')
            ->nonQueued()
            ->fit(Fit::Crop, 640, 420)
            ->format('webp')
            ->quality(78);

        $this->addMediaConversion('hero')
            ->nonQueued()
            ->fit(Fit::Contain, 1200, 800)
            ->format('webp')
            ->quality(80);
    }

    public function coverUrl(string $conversion = 'card'): ?string
    {
        $media = $this->getFirstMedia('cover');

        if ($media === null) {
            return null;
        }

        return $this->relativeMediaUrl($media, $conversion);
    }

    /**
     * Resolves the best available public cover URL following priority:
     * 1. Project's own cover image (or first gallery image)
     * 2. Project category's uploaded cover image
     * 3. Null (renders Material Symbol icon placeholder)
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

        $firstGallery = $this->getFirstMedia('gallery');
        if ($firstGallery !== null) {
            return [
                'url' => $this->relativeMediaUrl($firstGallery, $conversion),
                'isCategoryFallback' => false,
            ];
        }

        return [
            'url' => null,
            'isCategoryFallback' => false,
        ];
    }

    public function resolvedIcon(): string
    {
        $manual = MaterialSymbolCatalog::sanitize($this->placeholder_icon);
        if ($manual !== null) {
            return $manual;
        }

        $categoryManual = MaterialSymbolCatalog::sanitize($this->category?->placeholder_icon);
        if ($categoryManual !== null) {
            return $categoryManual;
        }

        $serviceIcon = MaterialSymbolCatalog::sanitize($this->service?->icon);
        if ($serviceIcon !== null) {
            return $serviceIcon;
        }

        if ($this->category !== null) {
            return $this->category->resolvedIcon();
        }

        return ProjectCategory::inferIconFromText(
            $this->slug.' '.(string) $this->getTranslation('title', 'ar', false).' '.(string) $this->getTranslation('title', 'en', false),
        );
    }

    /**
     * @return list<string>
     */
    public function galleryUrls(string $conversion = 'hero'): array
    {
        $urls = [];

        foreach ($this->getMedia('gallery') as $media) {
            $urls[] = $this->relativeMediaUrl($media, $conversion);
        }

        return $urls;
    }

    public function publicUrl(string $locale = 'ar'): string
    {
        return ($locale === 'ar' ? '' : '/'.$locale).'/portfolio/'.$this->slug;
    }

    private function relativeMediaUrl(Media $media, string $conversion): string
    {
        $url = $media->hasGeneratedConversion($conversion)
            ? $media->getUrl($conversion)
            : $media->getUrl();

        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) && $path !== '' ? $path : $url;
    }
}
