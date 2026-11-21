<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\BlockBackground;
use App\Enums\PageBlockType;

final readonly class PageViewModel
{
    /**
     * @param  array<int, array{
     *     type: PageBlockType,
     *     view: string,
     *     background: BlockBackground,
     *     anchorId: ?string,
     *     data: array<string, mixed>
     * }>  $sections
     */
    public function __construct(
        public string $slug,
        public string $title,
        public ?string $seoTitle,
        public ?string $seoDescription,
        public bool $isPublished,
        public bool $isPreview,
        public array $sections,
    ) {}
}
