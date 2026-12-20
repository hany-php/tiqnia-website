<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PageBlockType;
use App\Models\Product;
use App\Models\Service;
use App\Models\YoutubeVideo;
use App\Support\Money;
use App\Support\PageViewModel;
use App\Support\SiteShellViewModel;

final class JsonLdBuilder
{
    /**
     * @return array<string, mixed>
     */
    public function localBusiness(SiteShellViewModel $shell, string $baseUrl, string $locale): array
    {
        $origin = rtrim($baseUrl, '/');
        $telephone = $this->resolveTelephone($shell);
        $sameAs = array_values(array_filter(
            array_map(static fn (array $item): string => $item['url'], $shell->socialLinks),
            static fn (string $url): bool => $url !== '',
        ));

        $schemaLogoPath = $shell->logoUrl === '/images/brand/logo.svg'
            ? '/images/brand/logo.png'
            : $shell->logoUrl;

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => ['LocalBusiness', 'ProfessionalService'],
            '@id' => $origin.'/#organization',
            'name' => $shell->companyName,
            'description' => $shell->tagline,
            'url' => $origin,
            'telephone' => $telephone,
            'image' => $origin.'/images/brand/og-default.png',
            'logo' => $origin.'/'.ltrim($schemaLogoPath, '/'),
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $shell->address,
                'addressLocality' => $locale === 'ar' ? 'طهطا' : 'Tahta',
                'addressRegion' => $locale === 'ar' ? 'سوهاج' : 'Sohag',
                'addressCountry' => 'EG',
            ],
            'areaServed' => ['Tahta', 'Sohag', 'Egypt'],
            'openingHoursSpecification' => [
                [
                    '@type' => 'OpeningHoursSpecification',
                    'dayOfWeek' => [
                        'Saturday',
                        'Sunday',
                        'Monday',
                        'Tuesday',
                        'Wednesday',
                        'Thursday',
                    ],
                    'opens' => '10:00',
                    'closes' => '22:00',
                ],
            ],
        ];

        if ($sameAs !== []) {
            $schema['sameAs'] = $sameAs;
        }

        return $schema;
    }

    /**
     * @return array<string, mixed>
     */
    public function service(Service $service, SiteShellViewModel $shell, string $baseUrl, string $locale): array
    {
        $title = trim((string) $service->getTranslation('title', $locale, true));
        $description = trim((string) ($service->getTranslation('seo_description', $locale, true)
            ?: $service->getTranslation('short_description', $locale, true)));

        return $this->serviceData(
            title: $title,
            description: $description,
            publicPath: $service->publicUrl($locale),
            coverPath: $service->coverUrl('hero'),
            shell: $shell,
            baseUrl: $baseUrl,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function serviceData(
        string $title,
        string $description,
        string $publicPath,
        ?string $coverPath,
        SiteShellViewModel $shell,
        string $baseUrl,
    ): array {
        $origin = rtrim($baseUrl, '/');
        $cleanDescription = trim($description);

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => $title,
            'serviceType' => $title,
            'description' => $cleanDescription !== '' ? $cleanDescription : $shell->tagline,
            'url' => $origin.$publicPath,
            'provider' => [
                '@id' => $origin.'/#organization',
            ],
            'areaServed' => ['Tahta', 'Sohag', 'Egypt'],
        ];

        if ($coverPath !== null && $coverPath !== '') {
            $schema['image'] = $origin.'/'.ltrim($coverPath, '/');
        }

        return $schema;
    }

    /**
     * Public Product schema (never exposes cost_price or internal notes).
     *
     * @return array<string, mixed>
     */
    public function product(Product $product, SiteShellViewModel $shell, string $baseUrl, string $locale): array
    {
        $origin = rtrim($baseUrl, '/');
        $name = trim((string) $product->getTranslation('name', $locale, true));
        $description = trim((string) $product->getTranslation('description', $locale, true));
        $coverPath = $product->coverUrl('hero');

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $name,
            'description' => $description !== '' ? $description : $shell->tagline,
            'url' => $origin.$product->publicUrl($locale),
            'offers' => [
                '@type' => 'Offer',
                'priceCurrency' => 'EGP',
                'price' => number_format(Money::toEgp($product->sale_price), 2, '.', ''),
                'availability' => $product->isOutOfStock()
                    ? 'https://schema.org/OutOfStock'
                    : 'https://schema.org/InStock',
                'url' => $origin.$product->publicUrl($locale),
                'seller' => [
                    '@id' => $origin.'/#organization',
                ],
            ],
        ];

        if ($product->barcode !== null && $product->barcode !== '') {
            $schema['sku'] = $product->barcode;
        }

        if ($coverPath !== null && $coverPath !== '') {
            $schema['image'] = $origin.'/'.ltrim($coverPath, '/');
        }

        $reviewsCount = max(0, (int) $product->approved_reviews_count);
        $reviewsAvg = round((float) $product->approved_reviews_avg, 2);

        if ($reviewsCount > 0 && $reviewsAvg > 0) {
            $schema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => number_format($reviewsAvg, 2, '.', ''),
                'reviewCount' => $reviewsCount,
                'bestRating' => 5,
                'worstRating' => 1,
            ];

            $latestApproved = $product->relationLoaded('approvedReviews')
                ? $product->approvedReviews->take(5)
                : $product->approvedReviews()->limit(5)->get();

            $reviewNodes = [];
            foreach ($latestApproved as $review) {
                $node = [
                    '@type' => 'Review',
                    'author' => [
                        '@type' => 'Person',
                        'name' => $review->author_name,
                    ],
                    'datePublished' => ($review->created_at ?? now())->toDateString(),
                    'reviewBody' => $review->body,
                    'reviewRating' => [
                        '@type' => 'Rating',
                        'ratingValue' => $review->rating,
                        'bestRating' => 5,
                        'worstRating' => 1,
                    ],
                ];

                if ($review->title !== null && $review->title !== '') {
                    $node['name'] = $review->title;
                }

                $reviewNodes[] = $node;
            }

            if ($reviewNodes !== []) {
                $schema['review'] = $reviewNodes;
            }
        }

        return $schema;
    }

    /**
     * @return array<string, mixed>
     */
    public function videoObject(YoutubeVideo $video, SiteShellViewModel $shell, string $baseUrl, string $locale): array
    {
        $origin = rtrim($baseUrl, '/');
        $title = $video->localizedTitle($locale);
        $rawDesc = trim((string) $video->getTranslation('description', $locale, true));
        $description = $rawDesc !== '' ? $rawDesc : $title;
        $thumbPath = $video->thumbnailUrl('hero') ?? $video->thumbnailUrl('card') ?? SeoMetaBuilder::DEFAULT_OG_IMAGE_PATH;
        $thumbnailUrl = str_starts_with($thumbPath, 'http') ? $thumbPath : $origin.'/'.ltrim($thumbPath, '/');
        $uploadDate = ($video->published_at ?? $video->created_at ?? now())->toIso8601String();

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'VideoObject',
            'name' => $title,
            'description' => $description,
            'thumbnailUrl' => [$thumbnailUrl],
            'uploadDate' => $uploadDate,
            'embedUrl' => $video->youtubeEmbedUrl(),
            'contentUrl' => $video->youtubeWatchUrl(),
            'url' => $origin.$video->publicUrl($locale),
            'publisher' => [
                '@id' => $origin.'/#organization',
            ],
        ];

        $duration = $video->isoDuration();
        if ($duration !== null) {
            $schema['duration'] = $duration;
        }

        return $schema;
    }

    /**
     * @param  list<array{name: string, url: string}>  $items
     * @return array<string, mixed>
     */
    public function videoCollectionPage(string $name, string $description, string $url, array $items): array
    {
        $listElements = [];
        $position = 1;

        foreach ($items as $item) {
            $itemName = trim($item['name']);
            $itemUrl = trim($item['url']);
            if ($itemName === '' || $itemUrl === '') {
                continue;
            }

            $listElements[] = [
                '@type' => 'ListItem',
                'position' => $position,
                'name' => $itemName,
                'url' => $itemUrl,
            ];
            $position++;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $name,
            'description' => $description,
            'url' => $url,
            'mainEntity' => [
                '@type' => 'ItemList',
                'itemListElement' => $listElements,
            ],
        ];
    }

    /**
     * @param  list<array{name: string, url: string}>  $items
     * @return array<string, mixed>|null
     */
    public function breadcrumbList(array $items): ?array
    {
        $elements = [];
        $position = 1;

        foreach ($items as $item) {
            $name = trim($item['name']);
            $url = trim($item['url']);

            if ($name === '' || $url === '') {
                continue;
            }

            $elements[] = [
                '@type' => 'ListItem',
                'position' => $position,
                'name' => $name,
                'item' => $url,
            ];
            $position++;
        }

        if ($elements === []) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $elements,
        ];
    }

    /**
     * @param  list<array{question: string, answer: string}>  $faqs
     * @return array<string, mixed>|null
     */
    public function faqPage(array $faqs): ?array
    {
        $entities = [];

        foreach ($faqs as $faq) {
            $question = trim($faq['question']);
            $answer = trim($faq['answer']);

            if ($question === '' || $answer === '') {
                continue;
            }

            $entities[] = [
                '@type' => 'Question',
                'name' => $question,
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $answer,
                ],
            ];
        }

        if ($entities === []) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entities,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function pageSchemas(PageViewModel $page, SiteShellViewModel $shell, string $baseUrl, string $locale): array
    {
        $origin = rtrim($baseUrl, '/');
        $schemas = [
            $this->localBusiness($shell, $origin, $locale),
        ];

        if ($page->slug !== 'home') {
            $homeUrl = $origin.($locale === 'en' ? '/en' : '/');
            $pageUrl = $origin.($locale === 'en' ? '/en' : '').'/'.$page->slug;

            $breadcrumb = $this->breadcrumbList([
                ['name' => (string) __('ui.breadcrumb_home', locale: $locale), 'url' => $homeUrl],
                ['name' => $page->title, 'url' => $pageUrl],
            ]);

            if ($breadcrumb !== null) {
                $schemas[] = $breadcrumb;
            }
        }

        $faqItems = [];
        foreach ($page->sections as $section) {
            if ($section['type'] !== PageBlockType::FaqAccordion) {
                continue;
            }

            $rawItems = $section['data']['items'] ?? null;
            if (! is_array($rawItems)) {
                continue;
            }

            foreach ($rawItems as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $question = is_string($item['question'] ?? null) ? $item['question'] : '';
                $answer = is_string($item['answer'] ?? null) ? $item['answer'] : '';

                if ($question !== '' && $answer !== '') {
                    $faqItems[] = ['question' => $question, 'answer' => $answer];
                }
            }
        }

        $faqSchema = $this->faqPage($faqItems);
        if ($faqSchema !== null) {
            $schemas[] = $faqSchema;
        }

        return $schemas;
    }

    /**
     * @param  array{
     *     title: string,
     *     seoDescription: string,
     *     coverHeroUrl: string,
     *     url: string,
     *     publishedAtIso: ?string,
     *     updatedAtIso: ?string,
     *     authorName: string,
     *     categoryName: string,
     * }  $post
     * @return array<string, mixed>
     */
    public function blogArticle(array $post, SiteShellViewModel $shell, string $baseUrl, string $locale): array
    {
        $origin = rtrim($baseUrl, '/');
        $imageUrl = str_starts_with($post['coverHeroUrl'], 'http')
            ? $post['coverHeroUrl']
            : $origin.'/'.ltrim($post['coverHeroUrl'], '/');

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'TechArticle',
            'headline' => $post['title'],
            'description' => $post['seoDescription'],
            'image' => [$imageUrl],
            'inLanguage' => $locale,
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $origin.$post['url'],
            ],
            'author' => [
                '@type' => 'Organization',
                'name' => $post['authorName'],
                'url' => $origin,
            ],
            'publisher' => [
                '@type' => 'Organization',
                '@id' => $origin.'/#organization',
                'name' => $shell->companyName,
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => $origin.'/images/brand/logo.png',
                ],
            ],
        ];

        if ($post['categoryName'] !== '') {
            $schema['articleSection'] = $post['categoryName'];
        }

        if ($post['publishedAtIso'] !== null) {
            $schema['datePublished'] = $post['publishedAtIso'];
        }

        if ($post['updatedAtIso'] !== null) {
            $schema['dateModified'] = $post['updatedAtIso'];
        }

        return $schema;
    }

    /**
     * @param  array<string, mixed>  $schema
     */
    public function encode(array $schema): string
    {
        return json_encode(
            $schema,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR,
        );
    }

    private function resolveTelephone(SiteShellViewModel $shell): string
    {
        if (preg_match('/wa\.me\/(\d+)/', $shell->whatsappHref, $matches) === 1) {
            return '+'.$matches[1];
        }

        return $shell->phone;
    }
}
