<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Blog\BlogHtmlSanitizer;
use App\Services\SiteShellData;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * @property Carbon|null $published_at
 * @property array<int, string>|null $tags
 */
#[Fillable([
    'blog_category_id',
    'author_id',
    'featured_video_id',
    'featured_playlist_id',
    'slug',
    'title',
    'excerpt',
    'body',
    'tags',
    'seo_title',
    'seo_description',
    'reading_time_minutes',
    'is_featured',
    'is_published',
    'published_at',
    'sort_order',
])]
class BlogPost extends Model implements HasMedia
{
    use HasTranslations;
    use InteractsWithMedia;

    /** @var list<string> */
    public array $translatable = [
        'title',
        'excerpt',
        'body',
        'seo_title',
        'seo_description',
    ];

    protected static function booted(): void
    {
        static::saving(static function (self $post): void {
            $sanitizer = app(BlogHtmlSanitizer::class);
            $rawBodies = $post->getTranslations('body');
            $longestBody = '';

            foreach ($rawBodies as $locale => $html) {
                $clean = $sanitizer->sanitize(is_string($html) ? $html : '');
                $post->setTranslation('body', $locale, $clean);
                if (mb_strlen($clean) > mb_strlen($longestBody)) {
                    $longestBody = $clean;
                }
            }

            $post->reading_time_minutes = $sanitizer->estimateReadingTime($longestBody);

            if ($post->is_published && $post->published_at === null) {
                $post->published_at = now();
            }
        });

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
            'blog_category_id' => 'integer',
            'author_id' => 'integer',
            'featured_video_id' => 'integer',
            'featured_playlist_id' => 'integer',
            'tags' => 'array',
            'reading_time_minutes' => 'integer',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<BlogCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'blog_category_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return BelongsTo<YoutubeVideo, $this>
     */
    public function featuredVideo(): BelongsTo
    {
        return $this->belongsTo(YoutubeVideo::class, 'featured_video_id');
    }

    /**
     * @return BelongsTo<YoutubePlaylist, $this>
     */
    public function featuredPlaylist(): BelongsTo
    {
        return $this->belongsTo(YoutubePlaylist::class, 'featured_playlist_id');
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'blog_post_product', 'blog_post_id', 'product_id')
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderBy('blog_post_product.sort_order');
    }

    /**
     * @return BelongsToMany<Service, $this>
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'blog_post_service', 'blog_post_id', 'service_id')
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderBy('blog_post_service.sort_order');
    }

    /**
     * Publicly visible iff published AND scheduled publication date has arrived AND category is active.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where(static function (Builder $nested): void {
                $nested->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            })
            ->whereHas('category', static fn (Builder $cat): Builder => $cat->where('is_active', true));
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
        return $query->orderBy('sort_order')->orderByDesc('published_at')->orderByDesc('id');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->nonQueued()
            ->fit(Fit::Crop, 320, 180)
            ->format('webp')
            ->quality(78);

        $this->addMediaConversion('card')
            ->nonQueued()
            ->fit(Fit::Crop, 640, 360)
            ->format('webp')
            ->quality(80);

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

        $url = $media->hasGeneratedConversion($conversion)
            ? $media->getUrl($conversion)
            : $media->getUrl();

        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) && $path !== '' ? $path : $url;
    }

    public function publicUrl(string $locale = 'ar'): string
    {
        $prefix = $locale === 'en' ? '/en' : '';

        return $prefix.'/blog/'.$this->slug;
    }

    public function localizedTitle(string $locale = 'ar'): string
    {
        $value = trim((string) $this->getTranslation('title', $locale, true));

        return $value !== '' ? $value : $this->slug;
    }
}
