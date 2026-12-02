<?php

declare(strict_types=1);

namespace App\Services\Youtube\Data;

final readonly class YoutubeChannelVideosResult
{
    /**
     * @param  list<YoutubeVideoData>  $videos
     */
    public function __construct(
        public string $channelId,
        public array $videos,
        public string $source,
        public bool $truncated,
    ) {}
}
