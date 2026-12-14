<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\YoutubeDiscoveryStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property Carbon|null $published_at
 * @property Carbon $discovered_at
 * @property YoutubeDiscoveryStatus $status
 */
#[Fillable([
    'channel_id',
    'youtube_video_id',
    'title',
    'description',
    'thumbnail_url',
    'published_at',
    'duration_seconds',
    'is_short',
    'status',
    'discovered_at',
])]
class YoutubeDiscoveredVideo extends Model
{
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
            'status' => YoutubeDiscoveryStatus::class,
            'discovered_at' => 'datetime',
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
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', YoutubeDiscoveryStatus::Pending->value);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('published_at')->orderByDesc('discovered_at')->orderByDesc('id');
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
}
