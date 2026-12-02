<?php

declare(strict_types=1);

namespace App\Support;

final readonly class SeoViewModel
{
    /**
     * @param  list<string>  $jsonLdScripts
     */
    public function __construct(
        public string $title,
        public string $description,
        public string $robots,
        public ?string $canonicalUrl,
        public ?string $alternateArUrl,
        public ?string $alternateEnUrl,
        public ?string $xDefaultUrl,
        public string $ogType,
        public string $ogSiteName,
        public string $ogLocale,
        public string $ogAlternateLocale,
        public string $ogUrl,
        public string $ogImageUrl,
        public ?int $ogImageWidth,
        public ?int $ogImageHeight,
        public string $ogImageAlt,
        public array $jsonLdScripts,
        public ?string $ogVideoUrl = null,
    ) {}
}
