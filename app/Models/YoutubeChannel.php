<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\SiteShellData;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * @property Carbon|null $last_synced_at
 */
#[Fillable([
    'youtube_channel_id',
    'handle',
    'url',
    'slug',
    'title',
    'description',
    'seo_title',
    'seo_description',
    'uploads_playlist_id',
    'subscriber_count',
    'video_count',
    'last_synced_at',
    'is_published',
    'is_featured',
    'sort_order',
])]
class YoutubeChannel extends Model implements HasMedia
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
        // Owner decision #29: deleting a channel deletes all its videos and cleans up every Media file.
        static::deleting(static function (self $channel): void {
            $channel->videos()->with('media')->each(static function (YoutubeVideo $video): void {
                $video->delete();
            });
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
            'subscriber_count' => 'integer',
            'video_count' => 'integer',
            'last_synced_at' => 'datetime',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<YoutubeVideo, $this>
     */
    public function videos(): HasMany
    {
        return $this->hasMany(YoutubeVideo::class, 'channel_id');
    }

    /**
     * @return HasMany<YoutubeDiscoveredVideo, $this>
     */
    public function discoveredVideos(): HasMany
    {
        return $this->hasMany(YoutubeDiscoveredVideo::class, 'channel_id');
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
        $this->addMediaCollection('avatar')->singleFile();
        $this->addMediaCollection('banner')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->nonQueued()
            ->fit(Fit::Crop, 200, 200)
            ->format('webp')
            ->quality(80);

        $this->addMediaConversion('card')
            ->nonQueued()
            ->fit(Fit::Crop, 480, 480)
            ->format('webp')
            ->quality(80);

        $this->addMediaConversion('banner')
            ->nonQueued()
            ->fit(Fit::Crop, 1280, 360)
            ->format('webp')
            ->quality(80);
    }

    public function avatarUrl(string $conversion = 'card'): ?string
    {
        $media = $this->getFirstMedia('avatar');

        return $media !== null ? $this->relativeMediaUrl($media, $conversion) : null;
    }

    public function bannerUrl(string $conversion = 'banner'): ?string
    {
        $media = $this->getFirstMedia('banner');

        return $media !== null ? $this->relativeMediaUrl($media, $conversion) : null;
    }

    public function publicUrl(string $locale = 'ar'): string
    {
        $prefix = $locale === 'en' ? '/en' : '';

        return $prefix.'/videos/channels/'.$this->slug;
    }

    public function localizedTitle(string $locale = 'ar'): string
    {
        $value = trim((string) $this->getTranslation('title', $locale, true));

        return $value !== '' ? $value : $this->youtube_channel_id;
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
