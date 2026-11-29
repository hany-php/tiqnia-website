<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\MaterialSymbolCatalog;
use App\Services\SiteShellData;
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
    'title',
    'short_description',
    'full_description',
    'icon',
    'features',
    'benefits',
    'process_steps',
    'cta_label',
    'seo_title',
    'seo_description',
    'is_published',
    'sort_order',
])]
class Service extends Model implements HasMedia
{
    use HasTranslations;
    use InteractsWithMedia;

    /** @var list<string> */
    public array $translatable = [
        'title',
        'short_description',
        'full_description',
        'features',
        'benefits',
        'process_steps',
        'cta_label',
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
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<Project, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /**
     * @return HasMany<Faq, $this>
     */
    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class);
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
        $this->addMediaCollection('gallery');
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
            return null;
        }

        return $this->relativeMediaUrl($media, $conversion);
    }

    public function resolvedCover(string $conversion = 'card'): ?string
    {
        $own = $this->coverUrl($conversion);
        if ($own !== null) {
            return $own;
        }

        $firstGallery = $this->getFirstMedia('gallery');

        return $firstGallery !== null ? $this->relativeMediaUrl($firstGallery, $conversion) : null;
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

    public function resolvedIcon(): string
    {
        $sanitized = MaterialSymbolCatalog::sanitize($this->icon);
        if ($sanitized !== null) {
            return $sanitized;
        }

        $inferred = ProjectCategory::inferIconFromText(
            $this->slug.' '.(string) $this->getTranslation('title', 'ar', false).' '.(string) $this->getTranslation('title', 'en', false),
        );

        return $inferred !== 'work' ? $inferred : 'devices';
    }

    public function publicUrl(string $locale = 'ar'): string
    {
        return ($locale === 'ar' ? '' : '/'.$locale).'/services/'.$this->slug;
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
