<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BlockBackground;
use App\Enums\PageBlockType;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use App\Support\PageViewModel;
use App\Support\TiqniaConfig;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

final class PageViewDataResolver
{
    /** @var Collection<int, Service>|null */
    private ?Collection $publishedServicesCache = null;

    public function __construct(
        private readonly SafeUrlValidator $urlValidator,
    ) {}

    public function resolvePublishedBySlug(string $slug, string $locale): ?PageViewModel
    {
        $resolvedLocale = in_array($locale, TiqniaConfig::locales(), true)
            ? $locale
            : TiqniaConfig::defaultLocale();

        $cacheKey = 'tiqnia.page_vm_arr.v'.SiteShellData::contentVersion().'.'.$slug.'.'.$resolvedLocale;

        /** @var array{
         *     found: bool,
         *     slug?: string,
         *     title?: string,
         *     seoTitle?: ?string,
         *     seoDescription?: ?string,
         *     isPublished?: bool,
         *     sections?: array<int, array{
         *         type: string,
         *         view: string,
         *         background: string,
         *         anchorId: ?string,
         *         data: array<string, mixed>
         *     }>
         * } $cached */
        $cached = Cache::remember(
            $cacheKey,
            now()->addMinutes(30),
            function () use ($slug, $resolvedLocale): array {
                if (! Schema::hasTable('pages')) {
                    return ['found' => false];
                }

                $page = Page::query()
                    ->published()
                    ->where('slug', $slug)
                    ->first();

                if ($page === null) {
                    return ['found' => false];
                }

                $vm = $this->resolve($page, $resolvedLocale, false);

                return [
                    'found' => true,
                    'slug' => $vm->slug,
                    'title' => $vm->title,
                    'seoTitle' => $vm->seoTitle,
                    'seoDescription' => $vm->seoDescription,
                    'isPublished' => $vm->isPublished,
                    'sections' => array_map(
                        static fn (array $section): array => [
                            'type' => $section['type']->value,
                            'view' => $section['view'],
                            'background' => $section['background']->value,
                            'anchorId' => $section['anchorId'],
                            'data' => $section['data'],
                        ],
                        $vm->sections,
                    ),
                ];
            },
        );

        if (! $cached['found']) {
            return null;
        }

        $sections = [];
        foreach ($cached['sections'] ?? [] as $section) {
            $type = PageBlockType::tryFrom($section['type']);
            if ($type === null) {
                continue;
            }

            $sections[] = [
                'type' => $type,
                'view' => $section['view'],
                'background' => BlockBackground::tryFromOrDefault($section['background']),
                'anchorId' => $section['anchorId'],
                'data' => $section['data'],
            ];
        }

        return new PageViewModel(
            slug: (string) ($cached['slug'] ?? $slug),
            title: (string) ($cached['title'] ?? ''),
            seoTitle: $cached['seoTitle'] ?? null,
            seoDescription: $cached['seoDescription'] ?? null,
            isPublished: (bool) ($cached['isPublished'] ?? true),
            isPreview: false,
            sections: $sections,
        );
    }

    public function resolve(Page $page, string $locale, bool $isPreview = false): PageViewModel
    {
        $this->publishedServicesCache = null;

        $resolvedLocale = in_array($locale, TiqniaConfig::locales(), true)
            ? $locale
            : TiqniaConfig::defaultLocale();

        $title = $this->localizedString($page, 'title', $resolvedLocale);
        $seoTitle = $this->localizedString($page, 'seo_title', $resolvedLocale);
        $seoDescription = $this->localizedString($page, 'seo_description', $resolvedLocale);

        $rawSections = $this->extractRawSections($page, $resolvedLocale);
        $sections = [];

        foreach ($rawSections as $rawBlock) {
            if (! is_array($rawBlock)) {
                continue;
            }

            $type = PageBlockType::tryFrom((string) ($rawBlock['type'] ?? ''));

            if ($type === null) {
                continue;
            }

            $rawData = is_array($rawBlock['data'] ?? null) ? $rawBlock['data'] : [];
            $normalizedData = $this->normalizeLocalizedData($rawData, $resolvedLocale);

            $isVisible = (bool) ($normalizedData['is_visible'] ?? $rawBlock['is_visible'] ?? true);

            if (! $isVisible) {
                continue;
            }

            $backgroundValue = is_string($normalizedData['background'] ?? null)
                ? $normalizedData['background']
                : (is_string($rawBlock['background'] ?? null) ? $rawBlock['background'] : null);
            $background = BlockBackground::tryFromOrDefault($backgroundValue);

            $rawAnchor = is_string($normalizedData['anchor_id'] ?? null)
                ? $normalizedData['anchor_id']
                : (is_string($rawBlock['anchor_id'] ?? null) ? $rawBlock['anchor_id'] : null);
            $anchorId = $this->sanitizeAnchorId($rawAnchor);

            $preparedData = $this->prepareBlockData($type, $normalizedData, $resolvedLocale);

            // Auto-hide testimonials block when 0 items exist (DATA-MODEL & PRD requirement)
            if ($type === PageBlockType::Testimonials && count($preparedData['items']) === 0) {
                continue;
            }

            $sections[] = [
                'type' => $type,
                'view' => $type->viewName(),
                'background' => $background,
                'anchorId' => $anchorId,
                'data' => $preparedData,
            ];
        }

        return new PageViewModel(
            slug: $page->slug,
            title: $title !== '' ? $title : __('ui.site_name', locale: $resolvedLocale),
            seoTitle: $seoTitle !== '' ? $seoTitle : null,
            seoDescription: $seoDescription !== '' ? $seoDescription : null,
            isPublished: $page->is_published,
            isPreview: $isPreview,
            sections: $sections,
        );
    }

    /**
     * @return array<int, mixed>
     */
    private function extractRawSections(Page $page, string $locale): array
    {
        $translated = $page->getTranslation('sections', $locale, false);

        if (is_array($translated) && array_is_list($translated) && count($translated) > 0) {
            return $translated;
        }

        $fallback = $page->getTranslation('sections', TiqniaConfig::defaultLocale(), false);

        if (is_array($fallback) && array_is_list($fallback)) {
            return $fallback;
        }

        $allTranslations = $page->getTranslations('sections');

        if (array_is_list($allTranslations)) {
            return $allTranslations;
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeLocalizedData(array $data, string $locale): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                if ($this->isLocaleMap($value)) {
                    $candidate = trim((string) ($value[$locale] ?? ''));
                    $result[$key] = $candidate !== ''
                        ? $candidate
                        : trim((string) ($value[TiqniaConfig::defaultLocale()] ?? ''));

                    continue;
                }

                if (array_is_list($value)) {
                    $result[$key] = array_map(
                        fn (mixed $item): mixed => is_array($item)
                            ? ($this->isLocaleMap($item)
                                ? (trim((string) ($item[$locale] ?? '')) ?: trim((string) ($item[TiqniaConfig::defaultLocale()] ?? '')))
                                : $this->normalizeLocalizedData($item, $locale))
                            : $item,
                        $value,
                    );

                    continue;
                }

                $result[$key] = $this->normalizeLocalizedData($value, $locale);

                continue;
            }

            $result[$key] = $value;
        }

        return $result;
    }

    /**
     * @param  array<mixed, mixed>  $value
     */
    private function isLocaleMap(array $value): bool
    {
        if ($value === [] || array_is_list($value)) {
            return false;
        }

        $allowed = TiqniaConfig::locales();

        foreach ($value as $k => $v) {
            if (! is_string($k) || ! in_array($k, $allowed, true) || (! is_string($v) && $v !== null)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepareBlockData(PageBlockType $type, array $data, string $locale): array
    {
        return match ($type) {
            PageBlockType::Hero => [
                'badge' => $this->str($data['badge'] ?? null),
                'heading' => $this->str($data['heading'] ?? null),
                'highlight_text' => $this->str($data['highlight_text'] ?? null),
                'subheading' => $this->str($data['subheading'] ?? null),
                'primary_cta_label' => $this->str($data['primary_cta_label'] ?? null),
                'primary_cta_url' => $this->safeUrl($data['primary_cta_url'] ?? null, $locale),
                'secondary_cta_label' => $this->str($data['secondary_cta_label'] ?? null),
                'secondary_cta_url' => $this->safeUrl($data['secondary_cta_url'] ?? null, $locale),
                'image' => $this->imageUrl($data['image'] ?? null),
                'layout' => $this->allowlistedOption($data['layout'] ?? null, ['centered', 'split'], 'centered'),
            ],
            PageBlockType::AboutSplit => [
                'eyebrow' => $this->str($data['eyebrow'] ?? null),
                'heading' => $this->str($data['heading'] ?? null),
                'paragraphs' => $this->extractParagraphs($data['body'] ?? null),
                'highlights' => $this->extractStringItems($data['highlights'] ?? [], 'text'),
                'image' => $this->imageUrl($data['image'] ?? null),
                'image_position' => $this->allowlistedOption($data['image_position'] ?? null, ['start', 'end'], 'end'),
            ],
            PageBlockType::ServicesGrid => [
                'heading' => $this->str($data['heading'] ?? null),
                'subheading' => $this->str($data['subheading'] ?? null),
                'display_mode' => $displayMode = $this->allowlistedOption($data['display_mode'] ?? null, ['all', 'selected_ids'], 'all'),
                'show_cta' => (bool) ($data['show_cta'] ?? true),
                'items' => $this->resolveServicesItems($data, $displayMode, $locale),
                'all_services_url' => $locale === 'en' ? '/en/services' : '/services',
            ],
            PageBlockType::FeaturesGrid => [
                'heading' => $this->str($data['heading'] ?? null),
                'subheading' => $this->str($data['subheading'] ?? null),
                'columns' => in_array((int) ($data['columns'] ?? 3), [2, 3, 4], true)
                    ? (int) ($data['columns'] ?? 3)
                    : 3,
                'items' => $this->extractCardItems($data['items'] ?? [], $locale),
            ],
            PageBlockType::ProcessSteps => [
                'heading' => $this->str($data['heading'] ?? null),
                'subheading' => $this->str($data['subheading'] ?? null),
                'steps' => $this->extractProcessSteps($data['steps'] ?? []),
            ],
            PageBlockType::StatsBand => [
                'heading' => $this->str($data['heading'] ?? null),
                'stats' => $this->extractStats($data['stats'] ?? []),
                'partner_logos' => $this->extractPartnerLogos($data['partner_logos'] ?? []),
            ],
            PageBlockType::FeaturedPortfolio => [
                'heading' => $this->str($data['heading'] ?? null),
                'subheading' => $this->str($data['subheading'] ?? null),
                'limit' => $limit = max(1, min(12, (int) ($data['limit'] ?? 6))),
                'show_sample_notice' => (bool) ($data['show_sample_notice'] ?? true),
                'items' => $this->resolvePortfolioItems($data, $limit, $locale),
                'all_portfolio_url' => $locale === 'en' ? '/en/portfolio' : '/portfolio',
            ],
            PageBlockType::Testimonials => [
                'heading' => $this->str($data['heading'] ?? null),
                'subheading' => $this->str($data['subheading'] ?? null),
                'only_featured' => $onlyFeatured = (bool) ($data['only_featured'] ?? false),
                'items' => $this->resolveTestimonials($data, (int) ($data['limit'] ?? 6), $onlyFeatured, $locale),
            ],
            PageBlockType::FaqAccordion => [
                'heading' => $this->str($data['heading'] ?? null),
                'subheading' => $this->str($data['subheading'] ?? null),
                'items' => $this->resolveFaqs($data, (int) ($data['limit'] ?? 10), $locale),
            ],
            PageBlockType::CtaBanner => [
                'heading' => $this->str($data['heading'] ?? null),
                'body' => $this->str($data['body'] ?? null),
                'cta_label' => $this->str($data['cta_label'] ?? null),
                'cta_url' => $this->safeUrl($data['cta_url'] ?? null, $locale),
                'show_phone_button' => (bool) ($data['show_phone_button'] ?? true),
                'show_whatsapp_button' => (bool) ($data['show_whatsapp_button'] ?? true),
            ],
            PageBlockType::MediaGallery => [
                'heading' => $this->str($data['heading'] ?? null),
                'subheading' => $this->str($data['subheading'] ?? null),
                'layout' => $this->allowlistedOption($data['layout'] ?? null, ['grid', 'carousel'], 'grid'),
                'images' => $this->extractGalleryImages($data['images'] ?? []),
            ],
            PageBlockType::MapContact => [
                'heading' => $this->str($data['heading'] ?? null),
                'subheading' => $this->str($data['subheading'] ?? null),
                'show_map' => (bool) ($data['show_map'] ?? true),
                'show_hours' => (bool) ($data['show_hours'] ?? true),
                'show_contact_form' => (bool) ($data['show_contact_form'] ?? false),
                'locale' => $locale,
                'form_action' => $locale === 'en' ? '/en/contact' : '/contact',
                'turnstile_site_key' => TiqniaConfig::turnstileSiteKey(),
                'services' => $this->publishedServices()
                    ->map(static fn (Service $service): array => [
                        'slug' => $service->slug,
                        'title' => (string) $service->getTranslation('title', $locale, true),
                    ])
                    ->values()
                    ->all(),
            ],
        };
    }

    /**
     * @return list<string>
     */
    private function extractParagraphs(mixed $rawBody): array
    {
        if (! is_string($rawBody) || trim($rawBody) === '') {
            return [];
        }

        $normalized = preg_replace('/<\/p>\s*<p[^>]*>|<br\s*\/?>/i', "\n\n", $rawBody) ?? $rawBody;
        $plain = strip_tags($normalized);
        $chunks = preg_split('/\R{2,}/u', $plain) ?: [];

        $paragraphs = [];

        foreach ($chunks as $chunk) {
            $trimmed = trim($chunk);

            if ($trimmed !== '') {
                $paragraphs[] = $trimmed;
            }
        }

        return $paragraphs;
    }

    /**
     * @return list<string>
     */
    private function extractStringItems(mixed $rawItems, string $fieldKey): array
    {
        if (! is_array($rawItems)) {
            return [];
        }

        $items = [];

        foreach ($rawItems as $entry) {
            if (is_string($entry) && trim($entry) !== '') {
                $items[] = trim($entry);

                continue;
            }

            if (is_array($entry) && is_string($entry[$fieldKey] ?? null) && trim($entry[$fieldKey]) !== '') {
                $items[] = trim($entry[$fieldKey]);
            }
        }

        return $items;
    }

    /**
     * @return list<array{icon: string, title: string, description: string, url: ?string}>
     */
    private function extractCardItems(mixed $rawItems, string $locale): array
    {
        if (! is_array($rawItems)) {
            return [];
        }

        $items = [];

        foreach ($rawItems as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $title = $this->str($entry['title'] ?? null);

            if ($title === '') {
                continue;
            }

            $items[] = [
                'icon' => $this->str($entry['icon'] ?? null) ?: 'check_circle',
                'title' => $title,
                'description' => $this->str($entry['description'] ?? null),
                'url' => $this->safeUrl($entry['url'] ?? null, $locale),
            ];
        }

        return $items;
    }

    /**
     * @return list<array{step_number: string, title: string, description: string}>
     */
    private function extractProcessSteps(mixed $rawSteps): array
    {
        if (! is_array($rawSteps)) {
            return [];
        }

        $steps = [];
        $index = 1;

        foreach ($rawSteps as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $title = $this->str($entry['title'] ?? null);

            if ($title === '') {
                continue;
            }

            $stepNumber = $this->str($entry['step_number'] ?? null) ?: sprintf('%02d', $index);

            $steps[] = [
                'step_number' => $stepNumber,
                'title' => $title,
                'description' => $this->str($entry['description'] ?? null),
            ];
            $index++;
        }

        return $steps;
    }

    /**
     * @return list<array{value: string, label: string, suffix: string}>
     */
    private function extractStats(mixed $rawStats): array
    {
        if (! is_array($rawStats)) {
            return [];
        }

        $stats = [];

        foreach ($rawStats as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $value = $this->str($entry['value'] ?? null);
            $label = $this->str($entry['label'] ?? null);

            if ($value === '' || $label === '') {
                continue;
            }

            $stats[] = [
                'value' => $value,
                'label' => $label,
                'suffix' => $this->str($entry['suffix'] ?? null),
            ];
        }

        return $stats;
    }

    /**
     * @return list<array{name: string, image: ?string}>
     */
    private function extractPartnerLogos(mixed $rawLogos): array
    {
        if (! is_array($rawLogos)) {
            return [];
        }

        $logos = [];

        foreach ($rawLogos as $entry) {
            if (is_string($entry) && trim($entry) !== '') {
                $logos[] = [
                    'name' => trim($entry),
                    'image' => $this->imageUrl($entry),
                ];

                continue;
            }

            if (! is_array($entry)) {
                continue;
            }

            $name = $this->str($entry['name'] ?? null);
            $image = $this->imageUrl($entry['image'] ?? null);

            if ($name === '' && $image === null) {
                continue;
            }

            $logos[] = [
                'name' => $name,
                'image' => $image,
            ];
        }

        return $logos;
    }

    /**
     * @return Collection<int, Service>
     */
    private function publishedServices(): Collection
    {
        if ($this->publishedServicesCache === null) {
            $this->publishedServicesCache = Service::query()
                ->published()
                ->ordered()
                ->get();
        }

        return $this->publishedServicesCache;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array{icon: string, title: string, description: string, url: ?string}>
     */
    private function resolveServicesItems(array $data, string $displayMode, string $locale): array
    {
        if ($displayMode === 'all') {
            $services = $this->publishedServices();

            if ($services->isNotEmpty()) {
                return $services->map(static fn (Service $service): array => [
                    'icon' => $service->icon !== '' ? $service->icon : 'devices',
                    'title' => (string) $service->getTranslation('title', $locale, true),
                    'description' => (string) $service->getTranslation('short_description', $locale, true),
                    'url' => $service->publicUrl($locale),
                ])->values()->all();
            }
        }

        return $this->extractCardItems($data['items'] ?? [], $locale);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array{title: string, category: string, summary: string, image: ?string, url: ?string, is_sample: bool}>
     */
    private function resolvePortfolioItems(array $data, int $limit, string $locale): array
    {
        if (array_key_exists('items', $data) && $data['items'] === []) {
            return [];
        }

        $projects = Project::query()
            ->published()
            ->with(['category', 'media'])
            ->orderByDesc('is_featured')
            ->ordered()
            ->limit($limit)
            ->get();

        if ($projects->isNotEmpty()) {
            return $projects->map(static fn (Project $project): array => [
                'title' => (string) $project->getTranslation('title', $locale, true),
                'category' => (string) ($project->category?->getTranslation('name', $locale, true) ?? ''),
                'summary' => (string) $project->getTranslation('summary', $locale, true),
                'image' => $project->coverUrl('card'),
                'url' => $project->publicUrl($locale),
                'is_sample' => $project->is_sample,
            ])->values()->all();
        }

        return $this->extractPortfolioItems($data['items'] ?? [], $limit);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array{quote: string, author: string, role: string}>
     */
    private function resolveTestimonials(array $data, int $limit, bool $onlyFeatured, string $locale): array
    {
        if (array_key_exists('items', $data) && $data['items'] === []) {
            return [];
        }

        $max = max(1, min(12, $limit > 0 ? $limit : 6));
        $query = Testimonial::query()->published()->ordered();

        if ($onlyFeatured) {
            $query->featured();
        }

        $records = $query->limit($max)->get();

        if ($records->isNotEmpty()) {
            return $records->map(static fn (Testimonial $item): array => [
                'quote' => (string) $item->getTranslation('quote', $locale, true),
                'author' => (string) $item->getTranslation('author_name', $locale, true),
                'role' => (string) $item->getTranslation('author_role', $locale, true),
            ])->values()->all();
        }

        return $this->extractTestimonials($data['items'] ?? [], $max);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array{question: string, answer: string}>
     */
    private function resolveFaqs(array $data, int $limit, string $locale): array
    {
        if (array_key_exists('items', $data) && $data['items'] === []) {
            return [];
        }

        $max = max(1, min(30, $limit > 0 ? $limit : 10));
        $records = Faq::query()
            ->published()
            ->ordered()
            ->limit($max)
            ->get();

        if ($records->isNotEmpty()) {
            return $records->map(static fn (Faq $faq): array => [
                'question' => (string) $faq->getTranslation('question', $locale, true),
                'answer' => (string) $faq->getTranslation('answer', $locale, true),
            ])->values()->all();
        }

        return $this->extractFaqs($data['items'] ?? [], $max);
    }

    /**
     * @return list<array{title: string, category: string, summary: string, image: ?string, url: ?string, is_sample: bool}>
     */
    private function extractPortfolioItems(mixed $rawItems, int $limit): array
    {
        if (! is_array($rawItems)) {
            return [];
        }

        $items = [];
        $max = max(1, min(12, $limit > 0 ? $limit : 6));

        foreach ($rawItems as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $title = $this->str($entry['title'] ?? null);

            if ($title === '') {
                continue;
            }

            $items[] = [
                'title' => $title,
                'category' => $this->str($entry['category'] ?? null),
                'summary' => $this->str($entry['summary'] ?? null),
                'image' => $this->imageUrl($entry['image'] ?? null),
                'url' => null,
                'is_sample' => (bool) ($entry['is_sample'] ?? true),
            ];

            if (count($items) >= $max) {
                break;
            }
        }

        return $items;
    }

    /**
     * @return list<array{quote: string, author: string, role: string}>
     */
    private function extractTestimonials(mixed $rawItems, int $limit): array
    {
        if (! is_array($rawItems)) {
            return [];
        }

        $items = [];
        $max = max(1, min(12, $limit > 0 ? $limit : 6));

        foreach ($rawItems as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $quote = $this->str($entry['quote'] ?? null);
            $author = $this->str($entry['author'] ?? null);

            if ($quote === '' || $author === '') {
                continue;
            }

            $items[] = [
                'quote' => $quote,
                'author' => $author,
                'role' => $this->str($entry['role'] ?? null),
            ];

            if (count($items) >= $max) {
                break;
            }
        }

        return $items;
    }

    /**
     * @return list<array{question: string, answer: string}>
     */
    private function extractFaqs(mixed $rawItems, int $limit): array
    {
        if (! is_array($rawItems)) {
            return [];
        }

        $items = [];
        $max = max(1, min(30, $limit > 0 ? $limit : 10));

        foreach ($rawItems as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $question = $this->str($entry['question'] ?? null);
            $answer = $this->str($entry['answer'] ?? null);

            if ($question === '' || $answer === '') {
                continue;
            }

            $items[] = [
                'question' => $question,
                'answer' => $answer,
            ];

            if (count($items) >= $max) {
                break;
            }
        }

        return $items;
    }

    /**
     * @return list<array{url: string, caption: string, alt: string}>
     */
    private function extractGalleryImages(mixed $rawImages): array
    {
        if (! is_array($rawImages)) {
            return [];
        }

        $images = [];

        foreach ($rawImages as $entry) {
            if (is_string($entry)) {
                $url = $this->imageUrl($entry);

                if ($url !== null) {
                    $images[] = [
                        'url' => $url,
                        'caption' => '',
                        'alt' => '',
                    ];
                }

                continue;
            }

            if (! is_array($entry)) {
                continue;
            }

            $url = $this->imageUrl($entry['image'] ?? $entry['url'] ?? null);
            $caption = $this->str($entry['caption'] ?? null);
            $alt = $this->str($entry['alt'] ?? null) ?: $caption;

            if ($url === null && $caption === '') {
                continue;
            }

            $images[] = [
                'url' => $url ?? '/images/brand/logo.png',
                'caption' => $caption,
                'alt' => $alt,
            ];
        }

        return $images;
    }

    private function localizedString(Page $page, string $attribute, string $locale): string
    {
        $val = $page->getTranslation($attribute, $locale, true);

        return is_string($val) ? trim($val) : '';
    }

    private function sanitizeAnchorId(?string $anchorId): ?string
    {
        if ($anchorId === null) {
            return null;
        }

        $trimmed = strtolower(trim($anchorId));

        if ($trimmed === '' || preg_match('/^[a-z0-9-]+$/', $trimmed) !== 1) {
            return null;
        }

        return $trimmed;
    }

    private function safeUrl(mixed $url, string $locale): ?string
    {
        if (! is_string($url) || trim($url) === '') {
            return null;
        }

        $trimmed = trim($url);

        if (! $this->urlValidator->isSafeNavigationUrl($trimmed)) {
            return null;
        }

        if (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '/en') && $locale === 'en') {
            if ($trimmed === '/') {
                return '/en';
            }

            return '/en'.$trimmed;
        }

        return $trimmed;
    }

    private function imageUrl(mixed $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $trimmed = trim($path);

        if (preg_match('/[\x00-\x1F\x7F<>"\']/', $trimmed) === 1) {
            return null;
        }

        if (str_starts_with($trimmed, '/images/') || str_starts_with($trimmed, '/storage/')) {
            return $trimmed;
        }

        $clean = ltrim($trimmed, '/');

        if (Storage::disk('public')->exists($clean)) {
            $storageUrl = Storage::disk('public')->url($clean);
            $parsedPath = parse_url($storageUrl, PHP_URL_PATH);

            return is_string($parsedPath) && $parsedPath !== '' ? $parsedPath : '/storage/'.$clean;
        }

        if (file_exists(public_path($clean))) {
            return '/'.$clean;
        }

        return '/storage/'.$clean;
    }

    private function str(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    /**
     * @param  list<string>  $allowed
     */
    private function allowlistedOption(mixed $value, array $allowed, string $default): string
    {
        $trimmed = $this->str($value);

        return in_array($trimmed, $allowed, true) ? $trimmed : $default;
    }
}
