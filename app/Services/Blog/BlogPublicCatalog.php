<?php

declare(strict_types=1);

namespace App\Services\Blog;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Services\SeoMetaBuilder;
use App\Settings\BlogSettings;
use Illuminate\Support\Str;

final class BlogPublicCatalog
{
    public function __construct(
        private readonly BlogHtmlSanitizer $sanitizer,
        private readonly BlogSettings $settings,
    ) {}

    /**
     * @return array{
     *     id: int,
     *     slug: string,
     *     name: string,
     *     description: string,
     *     seoTitle: string,
     *     seoDescription: string,
     *     icon: string,
     *     url: string,
     *     postsCount: int,
     * }
     */
    public function categoryDto(BlogCategory $category, string $locale, ?int $publishedPostsCount = null): array
    {
        $name = $category->localizedName($locale);
        $description = trim((string) $category->getTranslation('description', $locale, true));
        $seoTitle = trim((string) $category->getTranslation('seo_title', $locale, true));
        $rawSeoDesc = trim((string) $category->getTranslation('seo_description', $locale, true));
        $excerpt = $description !== '' ? Str::limit(preg_replace('/\s+/', ' ', $description) ?? $description, 160) : '';

        $countAttr = $category->getAttribute('published_posts_count');
        $resolvedCount = $publishedPostsCount ?? (is_numeric($countAttr) ? (int) $countAttr : 0);

        return [
            'id' => $category->id,
            'slug' => $category->slug,
            'name' => $name,
            'description' => $description,
            'seoTitle' => $seoTitle,
            'seoDescription' => $rawSeoDesc !== '' ? $rawSeoDesc : ($excerpt !== '' ? $excerpt : $name),
            'icon' => is_string($category->icon) && trim($category->icon) !== '' ? trim($category->icon) : 'article',
            'url' => $category->publicUrl($locale),
            'postsCount' => $resolvedCount,
        ];
    }

    /**
     * @return array{
     *     id: int,
     *     slug: string,
     *     title: string,
     *     excerpt: string,
     *     bodyHtml: string,
     *     toc: list<array{id: string, text: string, level: int}>,
     *     tags: list<string>,
     *     seoTitle: string,
     *     seoDescription: string,
     *     coverUrl: string,
     *     coverHeroUrl: string,
     *     url: string,
     *     readingTimeMinutes: int,
     *     publishedAtIso: ?string,
     *     publishedAtHuman: ?string,
     *     updatedAtIso: ?string,
     *     authorName: string,
     *     categoryName: string,
     *     categorySlug: string,
     *     categoryUrl: string,
     *     isFeatured: bool,
     * }
     */
    public function postDto(BlogPost $post, string $locale, bool $withRenderedBody = false): array
    {
        $title = $post->localizedTitle($locale);
        $rawExcerpt = trim((string) $post->getTranslation('excerpt', $locale, true));
        $rawBody = (string) $post->getTranslation('body', $locale, true);
        $seoTitle = trim((string) $post->getTranslation('seo_title', $locale, true));
        $rawSeoDesc = trim((string) $post->getTranslation('seo_description', $locale, true));

        $rendered = $withRenderedBody
            ? $this->sanitizer->renderWithToc($rawBody)
            : ['html' => '', 'toc' => []];

        $plainFallback = trim(preg_replace('/\s+/', ' ', strip_tags($rawBody)) ?? '');
        $excerpt = $rawExcerpt !== '' ? $rawExcerpt : Str::limit($plainFallback, 160);
        $resolvedSeoDesc = $rawSeoDesc !== '' ? $rawSeoDesc : ($excerpt !== '' ? $excerpt : $title);

        $coverCard = $post->coverUrl('card') ?? SeoMetaBuilder::DEFAULT_OG_IMAGE_PATH;
        $coverHero = $post->coverUrl('hero') ?? $post->coverUrl('card') ?? SeoMetaBuilder::DEFAULT_OG_IMAGE_PATH;

        $authorName = ($this->settings->show_author_name && $post->author !== null && trim($post->author->name) !== '')
            ? trim($post->author->name)
            : (string) __('ui.blog_default_author', locale: $locale);

        $category = $post->category;
        $categoryName = $category !== null ? $category->localizedName($locale) : '';
        $categorySlug = $category !== null ? $category->slug : '';
        $categoryUrl = $category !== null ? $category->publicUrl($locale) : ($locale === 'en' ? '/en/blog' : '/blog');

        $tags = [];
        if (is_array($post->tags)) {
            foreach ($post->tags as $tag) {
                $trimmed = trim($tag);
                if ($trimmed !== '') {
                    $tags[] = $trimmed;
                }
            }
        }

        $publishedAt = $post->published_at ?? $post->created_at;

        return [
            'id' => $post->id,
            'slug' => $post->slug,
            'title' => $title,
            'excerpt' => $excerpt,
            'bodyHtml' => $rendered['html'],
            'toc' => $rendered['toc'],
            'tags' => array_values(array_unique($tags)),
            'seoTitle' => $seoTitle,
            'seoDescription' => $resolvedSeoDesc,
            'coverUrl' => $coverCard,
            'coverHeroUrl' => $coverHero,
            'url' => $post->publicUrl($locale),
            'readingTimeMinutes' => max(1, (int) $post->reading_time_minutes),
            'publishedAtIso' => $publishedAt?->toIso8601String(),
            'publishedAtHuman' => $publishedAt?->format('Y-m-d'),
            'updatedAtIso' => $post->updated_at?->toIso8601String(),
            'authorName' => $authorName,
            'categoryName' => $categoryName,
            'categorySlug' => $categorySlug,
            'categoryUrl' => $categoryUrl,
            'isFeatured' => $post->is_featured,
        ];
    }
}
