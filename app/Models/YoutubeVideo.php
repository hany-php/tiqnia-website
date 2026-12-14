<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\YoutubeDiscoveryStatus;
use App\Services\SiteShellData;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Schema;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * @property Carbon|null $published_at
 * @property Carbon|null $synced_at
 */
#[Fillable([
    'channel_id',
    'youtube_video_id',
    'youtube_url',
    'slug',
    'title',
    'description',
    'seo_title',
    'seo_description',
    'published_at',
    'duration_seconds',
    'is_short',
    'is_published',
    'is_featured',
    'sort_order',
    'synced_at',
])]
class YoutubeVideo extends Model implements HasMedia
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
        static::saved(static function (self $video): void {
            if (Schema::hasTable('youtube_discovered_videos') && $video->youtube_video_id !== '') {
                YoutubeDiscoveredVideo::query()
                    ->where('youtube_video_id', $video->youtube_video_id)
                    ->where('status', '!=', YoutubeDiscoveryStatus::Imported->value)
                    ->update(['status' => YoutubeDiscoveryStatus::Imported->value]);
            }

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
            'channel_id' => 'integer',
            'published_at' => 'datetime',
            'duration_seconds' => 'integer',
            'is_short' => 'boolean',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
            'synced_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<YoutubeChannel, $this>
     */
    public function channel(): BelongsTo
    {
        return $this->belongsTo(YoutubeChannel::class, 'channel_id');
    }

    /**
     * @return BelongsToMany<YoutubePlaylist, $this>
     */
    public function playlists(): BelongsToMany
    {
        return $this->belongsToMany(YoutubePlaylist::class, 'youtube_playlist_video', 'video_id', 'playlist_id')
            ->withPivot(['id', 'sort_order'])
            ->withTimestamps();
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where(static function (Builder $nested): void {
                $nested->whereNull('channel_id')
                    ->orWhereHas('channel', static fn (Builder $channelQuery): Builder => $channelQuery->where('is_published', true));
            });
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

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeExcludingShorts(Builder $query, bool $hideShorts): Builder
    {
        return $hideShorts ? $query->where('is_short', false) : $query;
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('thumbnail')->singleFile();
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

    public function thumbnailUrl(string $conversion = 'card'): ?string
    {
        $media = $this->getFirstMedia('thumbnail');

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

        return $prefix.'/videos/'.$this->slug;
    }

    public function youtubeWatchUrl(): string
    {
        return 'https://www.youtube.com/watch?v='.$this->youtube_video_id;
    }

    public function youtubeEmbedUrl(): string
    {
        return 'https://www.youtube-nocookie.com/embed/'.$this->youtube_video_id;
    }

    public function localizedTitle(string $locale = 'ar'): string
    {
        $value = trim((string) $this->getTranslation('title', $locale, true));

        return $value !== '' ? $value : $this->youtube_video_id;
    }

    public function formattedDuration(): ?string
    {
        $seconds = $this->duration_seconds;
        if ($seconds === null || $seconds <= 0) {
            return null;
        }

        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        if ($hours > 0) {
            return sprintf('%d:%02d:%02d', $hours, $minutes, $secs);
        }

        return sprintf('%d:%02d', $minutes, $secs);
    }

    public function isoDuration(): ?string
    {
        $seconds = $this->duration_seconds;
        if ($seconds === null || $seconds <= 0) {
            return null;
        }

        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        return 'PT'
            .($hours > 0 ? $hours.'H' : '')
            .($minutes > 0 ? $minutes.'M' : '')
            .($secs > 0 || ($hours === 0 && $minutes === 0) ? $secs.'S' : '');
    }
}
