<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\SiteShellData;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

#[Fillable([
    'slug',
    'title',
    'description',
    'seo_title',
    'seo_description',
    'is_published',
    'is_featured',
    'sort_order',
])]
class YoutubePlaylist extends Model implements HasMedia
{
    use HasTranslations;
    use InteractsWithMedia;

    /** @var list<string> */
    public array $translatable = [
        'title',
        'description',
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
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Deleting a playlist detaches pivot records via cascadeOnDelete and NEVER deletes underlying videos.
     *
     * @return BelongsToMany<YoutubeVideo, $this>
     */
    public function videos(): BelongsToMany
    {
        return $this->belongsToMany(YoutubeVideo::class, 'youtube_playlist_video', 'playlist_id', 'video_id')
            ->withPivot(['id', 'sort_order'])
            ->withTimestamps()
            ->orderBy('youtube_playlist_video.sort_order')
            ->orderBy('youtube_playlist_video.id');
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

        return $prefix.'/videos/playlists/'.$this->slug;
    }

    public function localizedTitle(string $locale = 'ar'): string
    {
        $value = trim((string) $this->getTranslation('title', $locale, true));

        return $value !== '' ? $value : $this->slug;
    }
}
