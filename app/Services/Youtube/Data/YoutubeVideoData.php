<?php

declare(strict_types=1);

namespace App\Services\Youtube\Data;

use Carbon\CarbonImmutable;

final readonly class YoutubeVideoData
{
    public function __construct(
        public string $videoId,
        public ?string $channelId,
        public string $title,
        public string $description,
        public ?string $thumbnailUrl,
        public ?CarbonImmutable $publishedAt,
        public ?int $durationSeconds,
        public bool $isShort,
    ) {}
}
