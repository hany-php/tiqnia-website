<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\BlogPost;
use App\Services\Blog\BlogHtmlSanitizer;

final class BlogPostObserver
{
    public function __construct(
        private readonly BlogHtmlSanitizer $sanitizer,
    ) {}

    public function saving(BlogPost $post): void
    {
        $rawBodies = $post->getTranslations('body');
        $longestBody = '';

        foreach ($rawBodies as $locale => $html) {
            $clean = $this->sanitizer->sanitize(is_string($html) ? $html : '');
            $post->setTranslation('body', $locale, $clean);
            if (mb_strlen($clean) > mb_strlen($longestBody)) {
                $longestBody = $clean;
            }
        }

        $post->reading_time_minutes = $this->sanitizer->estimateReadingTime($longestBody);

        if ($post->is_published && $post->published_at === null) {
            $post->published_at = now();
        }
    }
}
