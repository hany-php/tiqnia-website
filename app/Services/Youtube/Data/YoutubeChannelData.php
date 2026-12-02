<?php

declare(strict_types=1);

namespace App\Services\Youtube\Data;

final readonly class YoutubeChannelData
{
    public function __construct(
        public string $channelId,
        public string $title,
        public string $description,
        public ?string $handle,
        public string $url,
        public ?string $avatarUrl,
        public ?string $bannerUrl,
        public ?string $uploadsPlaylistId,
        public ?int $subscriberCount,
        public ?int $videoCount,
    ) {}
}
