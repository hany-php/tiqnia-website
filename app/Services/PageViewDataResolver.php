<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BlockBackground;
use App\Enums\PageBlockType;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\ContentBlock;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\YoutubeChannel;
use App\Models\YoutubePlaylist;
use App\Models\YoutubeVideo;
use App\Services\Blog\BlogPublicCatalog;
use App\Services\Youtube\YoutubePublicCatalog;
use App\Settings\BlogSettings;
use App\Settings\StoreSettings;
use App\Settings\VideoSettings;
use App\Support\PageViewModel;
use App\Support\TiqniaConfig;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class PageViewDataResolver
{
    /** @var Collection<int, Service>|null */
    private ?Collection $publishedServicesCache = null;

    public function __construct(
        private readonly SafeUrlValidator $urlValidator,
    ) {}

    public function resolveHomepageSlug(): ?string
    {
        $cacheKey = 'tiqnia.homepage_slug.v'.SiteShellData::contentVersion();

        /** @var array{slug: ?string} $cached */
        $cached = Cache::remember(
            $cacheKey,
            now()->addMinutes(30),
            static function (): array {
                if (! Schema::hasTable('pages')) {
                    return ['slug' => null];
                }

                $homepage = Page::resolveHomepage();

                return ['slug' => $homepage?->slug];
            },
        );

        return $cached['slug'];
    }

    public function resolvePublishedHomepage(string $locale): ?PageViewModel
    {
        $resolvedLocale = in_array($locale, TiqniaConfig::locales(), true)
            ? $locale
            : TiqniaConfig::defaultLocale();

        $cacheKey = 'tiqnia.homepage_vm_arr.v'.SiteShellData::contentVersion().'.'.$resolvedLocale;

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
            function () use ($resolvedLocale): array {
                if (! Schema::hasTable('pages')) {
                    return ['found' => false];
                }

                $page = Page::resolveHomepage();

                if ($page === null || ! $page->is_published) {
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
            slug: (string) ($cached['slug'] ?? 'home'),
            title: (string) ($cached['title'] ?? ''),
            seoTitle: $cached['seoTitle'] ?? null,
            seoDescription: $cached['seoDescription'] ?? null,
            isPublished: (bool) ($cached['isPublished'] ?? true),
            isPreview: false,
            sections: $sections,
        );
    }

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

            if ($type === PageBlockType::CustomBlock && ! (bool) ($preparedData['is_available'] ?? false)) {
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
            PageBlockType::StoreProducts => $this->resolveStoreProductsBlock($data, $locale),
            PageBlockType::YoutubeVideos => $this->resolveYoutubeVideosBlock($data, $locale),
            PageBlockType::BlogPosts => $this->resolveBlogPostsBlock($data, $locale),
            PageBlockType::CustomBlock => $this->resolveCustomBlock($data, $locale),
            PageBlockType::FlexibleSection => $this->resolveFlexibleSection($data, $locale),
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
        if ($displayMode === 'selected_ids') {
            $ids = $this->extractIntIds($data['service_ids'] ?? []);
            if ($ids !== []) {
                $services = $this->publishedServices()
                    ->whereIn('id', $ids)
                    ->sortBy(static fn (Service $s): int => (int) array_search($s->id, $ids, true));

                if ($services->isNotEmpty()) {
                    return $services->map(static fn (Service $service): array => [
                        'icon' => $service->icon !== '' ? $service->icon : 'devices',
                        'title' => (string) $service->getTranslation('title', $locale, true),
                        'description' => (string) $service->getTranslation('short_description', $locale, true),
                        'url' => $service->publicUrl($locale),
                    ])->values()->all();
                }
            }
        }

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
     * @return list<array{title: string, category: string, summary: string, image: ?string, icon: string, url: ?string, is_sample: bool}>
     */
    private function resolvePortfolioItems(array $data, int $limit, string $locale): array
    {
        $displayMode = $this->allowlistedOption($data['display_mode'] ?? null, ['latest', 'category', 'selected_ids'], 'latest');

        if ($displayMode === 'selected_ids') {
            $ids = $this->extractIntIds($data['project_ids'] ?? []);
            if ($ids !== []) {
                $selected = Project::query()
                    ->published()
                    ->with(['category.media', 'service', 'media'])
                    ->whereIn('id', $ids)
                    ->get()
                    ->sortBy(static fn (Project $p): int => (int) array_search($p->id, $ids, true));

                return $selected->map(static fn (Project $project): array => [
                    'title' => (string) $project->getTranslation('title', $locale, true),
                    'category' => (string) ($project->category?->getTranslation('name', $locale, true) ?? ''),
                    'summary' => (string) $project->getTranslation('summary', $locale, true),
                    'image' => $project->resolvedCover('card')['url'],
                    'icon' => $project->resolvedIcon(),
                    'url' => $project->publicUrl($locale),
                    'is_sample' => $project->is_sample,
                ])->values()->all();
            }
        }

        if (array_key_exists('items', $data) && $data['items'] === []) {
            return [];
        }

        $categoryId = is_numeric($data['category_id'] ?? null) ? (int) $data['category_id'] : null;

        $projectsQuery = Project::query()
            ->published()
            ->with(['category.media', 'service', 'media']);

        if ($displayMode === 'category' && $categoryId !== null) {
            $projectsQuery->where('project_category_id', $categoryId);
        }

        $projects = $projectsQuery
            ->orderByDesc('is_featured')
            ->ordered()
            ->limit($limit)
            ->get();

        if ($projects->isNotEmpty()) {
            return $projects->map(static fn (Project $project): array => [
                'title' => (string) $project->getTranslation('title', $locale, true),
                'category' => (string) ($project->category?->getTranslation('name', $locale, true) ?? ''),
                'summary' => (string) $project->getTranslation('summary', $locale, true),
                'image' => $project->resolvedCover('card')['url'],
                'icon' => $project->resolvedIcon(),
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
        $displayMode = $this->allowlistedOption($data['display_mode'] ?? null, ['latest', 'selected_ids'], 'latest');

        if ($displayMode === 'selected_ids') {
            $ids = $this->extractIntIds($data['testimonial_ids'] ?? []);
            if ($ids !== []) {
                return Testimonial::query()
                    ->published()
                    ->whereIn('id', $ids)
                    ->get()
                    ->sortBy(static fn (Testimonial $t): int => (int) array_search($t->id, $ids, true))
                    ->map(static fn (Testimonial $item): array => [
                        'quote' => (string) $item->getTranslation('quote', $locale, true),
                        'author' => (string) $item->getTranslation('author_name', $locale, true),
                        'role' => (string) $item->getTranslation('author_role', $locale, true),
                    ])
                    ->values()
                    ->all();
            }
        }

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
        $displayMode = $this->allowlistedOption($data['display_mode'] ?? null, ['latest', 'selected_ids'], 'latest');

        if ($displayMode === 'selected_ids') {
            $ids = $this->extractIntIds($data['faq_ids'] ?? []);
            if ($ids !== []) {
                return Faq::query()
                    ->published()
                    ->whereIn('id', $ids)
                    ->get()
                    ->sortBy(static fn (Faq $f): int => (int) array_search($f->id, $ids, true))
                    ->map(static fn (Faq $faq): array => [
                        'question' => (string) $faq->getTranslation('question', $locale, true),
                        'answer' => (string) $faq->getTranslation('answer', $locale, true),
                    ])
                    ->values()
                    ->all();
            }
        }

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
     * @return list<array{title: string, category: string, summary: string, image: ?string, icon: string, url: ?string, is_sample: bool}>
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
                'icon' => 'work',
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

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function resolveStoreProductsBlock(array $data, string $locale): array
    {
        $displayMode = $this->allowlistedOption($data['display_mode'] ?? null, ['all', 'featured', 'category', 'selected_ids'], 'featured');
        $limit = max(1, min(12, (int) ($data['limit'] ?? 6)));
        $columns = in_array((int) ($data['columns'] ?? 3), [2, 3, 4], true) ? (int) ($data['columns'] ?? 3) : 3;
        $categoryId = is_numeric($data['category_id'] ?? null) ? (int) $data['category_id'] : null;
        $selectedProductIds = $this->extractIntIds($data['product_ids'] ?? []);
        $onlyInStock = (bool) ($data['only_in_stock'] ?? false);
        $showCategoriesBar = (bool) ($data['show_categories_bar'] ?? true);
        $showViewAll = (bool) ($data['show_view_all'] ?? true);
        $shopBasePath = $locale === 'en' ? '/en/shop' : '/shop';

        $products = [];
        $categories = [];
        $storefront = [
            'enableCart' => true,
            'enableWhatsapp' => true,
            'showCardBrandBadge' => true,
            'showCardSku' => true,
            'showCardStockBadge' => true,
            'cardStyle' => 'elevated',
            'placeholderStyle' => 'illustrated',
        ];

        if (Schema::hasTable('products')) {
            /** @var StoreSettings $storeSettings */
            $storeSettings = app(StoreSettings::class);
            /** @var WhatsAppLinkBuilder $whatsapp */
            $whatsapp = app(WhatsAppLinkBuilder::class);
            /** @var SeoMetaBuilder $seoMetaBuilder */
            $seoMetaBuilder = app(SeoMetaBuilder::class);
            $origin = $seoMetaBuilder->resolveOrigin();

            $storefront = [
                'enableCart' => $storeSettings->enable_cart,
                'enableWhatsapp' => $storeSettings->enable_whatsapp_inquiry,
                'showCardBrandBadge' => $storeSettings->show_card_brand_badge,
                'showCardSku' => $storeSettings->show_card_sku,
                'showCardStockBadge' => $storeSettings->show_card_stock_badge,
                'cardStyle' => $storeSettings->resolvedCardStyle(),
                'placeholderStyle' => $storeSettings->resolvedPlaceholderStyle(),
            ];

            if ($displayMode === 'selected_ids') {
                $records = $selectedProductIds === []
                    ? collect()
                    : Product::query()
                        ->published()
                        ->with(['media', 'category.media'])
                        ->whereIn('id', $selectedProductIds)
                        ->when($onlyInStock, static fn ($q) => $q->inStock())
                        ->get()
                        ->sortBy(static fn (Product $p): int => (int) array_search($p->id, $selectedProductIds, true));
            } else {
                $query = Product::query()
                    ->published()
                    ->with(['media', 'category.media']);

                if ($displayMode === 'featured') {
                    $query->where('is_featured', true);
                } elseif ($displayMode === 'category' && $categoryId !== null) {
                    $query->where('product_category_id', $categoryId);
                }

                if ($onlyInStock) {
                    $query->inStock();
                }

                $records = $query
                    ->orderByDesc('is_featured')
                    ->ordered()
                    ->limit($limit)
                    ->get();
            }

            $products = $records->map(
                static fn (Product $product): array => $product->publicDto(
                    $locale,
                    $storeSettings->low_stock_threshold,
                    $storeSettings->enable_whatsapp_inquiry
                        ? $whatsapp->forProduct(
                            (string) $product->getTranslation('name', $locale, true),
                            $origin.$product->publicUrl($locale),
                            $locale,
                        )
                        : '',
                ),
            )->values()->all();
        }

        if ($showCategoriesBar && Schema::hasTable('product_categories')) {
            $categories = ProductCategory::query()
                ->active()
                ->ordered()
                ->withCount(['products as published_products_count' => static fn ($q) => $q->where('is_published', true)])
                ->get()
                ->filter(static fn (ProductCategory $cat): bool => (int) ($cat->published_products_count ?? 0) > 0)
                ->map(static fn (ProductCategory $cat): array => [
                    'name' => (string) $cat->getTranslation('name', $locale, true),
                    'url' => $shopBasePath.'?category='.$cat->slug,
                    'count' => (int) ($cat->published_products_count ?? 0),
                ])
                ->values()
                ->all();
        }

        return [
            'heading' => $this->str($data['heading'] ?? null),
            'subheading' => $this->str($data['subheading'] ?? null),
            'columns' => $columns,
            'locale' => $locale,
            'products' => $products,
            'categories' => $categories,
            'storefront' => $storefront,
            'show_view_all' => $showViewAll,
            'shop_url' => $shopBasePath,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function resolveYoutubeVideosBlock(array $data, string $locale): array
    {
        $displayMode = $this->allowlistedOption(
            $data['display_mode'] ?? null,
            [
                'single_video',
                'selected_videos',
                'single_channel',
                'selected_channels',
                'single_playlist',
                'selected_playlists',
                'latest_featured',
            ],
            'latest_featured',
        );
        $layoutStyle = $this->allowlistedOption($data['layout_style'] ?? null, ['grid', 'featured_list'], 'grid');
        $columns = in_array((int) ($data['columns'] ?? 3), [2, 3, 4], true) ? (int) ($data['columns'] ?? 3) : 3;
        $limit = max(1, min(12, (int) ($data['limit'] ?? 6)));
        $onlyFeatured = (bool) ($data['only_featured'] ?? false);
        $playInline = (bool) ($data['play_inline'] ?? false);
        $showDescription = (bool) ($data['show_description'] ?? true);
        $showDate = (bool) ($data['show_date'] ?? true);
        $showViewAll = (bool) ($data['show_view_all'] ?? true);
        $videosBasePath = $locale === 'en' ? '/en/videos' : '/videos';

        $videos = [];
        $channels = [];
        $playlists = [];
        $activeChannel = null;
        $activePlaylist = null;
        $showSubscribers = false;

        if (Schema::hasTable('youtube_videos') && Schema::hasTable('youtube_channels')) {
            /** @var VideoSettings $videoSettings */
            $videoSettings = app(VideoSettings::class);
            /** @var YoutubePublicCatalog $catalog */
            $catalog = app(YoutubePublicCatalog::class);
            $hideShorts = ! $videoSettings->show_shorts;
            $showSubscribers = $videoSettings->show_subscriber_count;

            if ($displayMode === 'single_video') {
                $videoId = is_numeric($data['video_id'] ?? null) ? (int) $data['video_id'] : null;
                if ($videoId !== null) {
                    $record = YoutubeVideo::query()
                        ->published()
                        ->excludingShorts($hideShorts)
                        ->with(['media', 'channel.media'])
                        ->whereKey($videoId)
                        ->first();

                    if ($record !== null) {
                        $videos[] = $catalog->videoDto($record, $locale);
                    }
                }
            } elseif ($displayMode === 'selected_videos') {
                $selectedVideoIds = $this->extractIntIds($data['video_ids'] ?? []);
                if ($selectedVideoIds !== []) {
                    $videos = YoutubeVideo::query()
                        ->published()
                        ->excludingShorts($hideShorts)
                        ->with(['media', 'channel.media'])
                        ->whereIn('id', $selectedVideoIds)
                        ->get()
                        ->sortBy(static fn (YoutubeVideo $v): int => (int) array_search($v->id, $selectedVideoIds, true))
                        ->map(static fn (YoutubeVideo $v): array => $catalog->videoDto($v, $locale))
                        ->values()
                        ->all();
                }
            } elseif ($displayMode === 'single_channel') {
                $channelId = is_numeric($data['channel_id'] ?? null) ? (int) $data['channel_id'] : null;
                if ($channelId !== null) {
                    $channelRecord = YoutubeChannel::query()
                        ->published()
                        ->with('media')
                        ->withCount(['videos as published_videos_count' => static function ($q) use ($hideShorts): void {
                            $q->where('is_published', true)
                                ->when($hideShorts, static fn ($nested) => $nested->where('is_short', false));
                        }])
                        ->whereKey($channelId)
                        ->first();

                    if ($channelRecord !== null) {
                        $activeChannel = $catalog->channelDto($channelRecord, $locale);
                        $videos = YoutubeVideo::query()
                            ->where('channel_id', $channelRecord->id)
                            ->where('is_published', true)
                            ->excludingShorts($hideShorts)
                            ->with(['media', 'channel.media'])
                            ->ordered()
                            ->limit($limit)
                            ->get()
                            ->map(static fn (YoutubeVideo $v): array => $catalog->videoDto($v, $locale))
                            ->values()
                            ->all();
                    }
                }
            } elseif ($displayMode === 'selected_channels') {
                $selectedChannelIds = $this->extractIntIds($data['channel_ids'] ?? []);
                if ($selectedChannelIds !== []) {
                    $channels = YoutubeChannel::query()
                        ->published()
                        ->with('media')
                        ->withCount(['videos as published_videos_count' => static function ($q) use ($hideShorts): void {
                            $q->where('is_published', true)
                                ->when($hideShorts, static fn ($nested) => $nested->where('is_short', false));
                        }])
                        ->whereIn('id', $selectedChannelIds)
                        ->get()
                        ->sortBy(static fn (YoutubeChannel $c): int => (int) array_search($c->id, $selectedChannelIds, true))
                        ->map(static fn (YoutubeChannel $c): array => $catalog->channelDto($c, $locale))
                        ->values()
                        ->all();
                }
            } elseif ($displayMode === 'single_playlist' && Schema::hasTable('youtube_playlists')) {
                $playlistId = is_numeric($data['playlist_id'] ?? null) ? (int) $data['playlist_id'] : null;
                if ($playlistId !== null) {
                    $playlistRecord = YoutubePlaylist::query()
                        ->published()
                        ->with([
                            'media',
                            'videos' => static function ($q) use ($hideShorts): void {
                                $q->published()
                                    ->excludingShorts($hideShorts)
                                    ->with(['media', 'channel.media']);
                            },
                        ])
                        ->whereKey($playlistId)
                        ->first();

                    if ($playlistRecord !== null && $playlistRecord->videos->isNotEmpty()) {
                        $visibleVideos = $playlistRecord->videos;
                        $firstVideo = $visibleVideos->first();
                        $fallbackThumb = $firstVideo?->thumbnailUrl('card');
                        $totalDuration = (int) $visibleVideos->sum(static fn (YoutubeVideo $v): int => (int) ($v->duration_seconds ?? 0));
                        $activePlaylist = $catalog->playlistDto(
                            $playlistRecord,
                            $locale,
                            $visibleVideos->count(),
                            $fallbackThumb,
                            $totalDuration,
                        );
                        $videos = $visibleVideos
                            ->take($limit)
                            ->map(static fn (YoutubeVideo $v): array => $catalog->videoDto($v, $locale))
                            ->values()
                            ->all();
                    }
                }
            } elseif ($displayMode === 'selected_playlists' && Schema::hasTable('youtube_playlists')) {
                $selectedPlaylistIds = $this->extractIntIds($data['playlist_ids'] ?? []);
                if ($selectedPlaylistIds !== []) {
                    $playlists = YoutubePlaylist::query()
                        ->published()
                        ->with([
                            'media',
                            'videos' => static function ($q) use ($hideShorts): void {
                                $q->published()
                                    ->excludingShorts($hideShorts)
                                    ->with('media');
                            },
                        ])
                        ->whereIn('id', $selectedPlaylistIds)
                        ->get()
                        ->filter(static fn (YoutubePlaylist $p): bool => $p->videos->isNotEmpty())
                        ->sortBy(static fn (YoutubePlaylist $p): int => (int) array_search($p->id, $selectedPlaylistIds, true))
                        ->map(static function (YoutubePlaylist $p) use ($catalog, $locale): array {
                            $first = $p->videos->first();
                            $fallbackThumb = $first?->thumbnailUrl('card');
                            $totalDuration = (int) $p->videos->sum(static fn (YoutubeVideo $v): int => (int) ($v->duration_seconds ?? 0));

                            return $catalog->playlistDto($p, $locale, $p->videos->count(), $fallbackThumb, $totalDuration);
                        })
                        ->values()
                        ->all();
                }
            } else {
                $videos = YoutubeVideo::query()
                    ->published()
                    ->excludingShorts($hideShorts)
                    ->with(['media', 'channel.media'])
                    ->when($onlyFeatured, static fn ($q) => $q->where('is_featured', true))
                    ->orderByDesc('is_featured')
                    ->ordered()
                    ->limit($limit)
                    ->get()
                    ->map(static fn (YoutubeVideo $v): array => $catalog->videoDto($v, $locale))
                    ->values()
                    ->all();
            }
        }

        return [
            'heading' => $this->str($data['heading'] ?? null),
            'subheading' => $this->str($data['subheading'] ?? null),
            'display_mode' => $displayMode,
            'layout_style' => $layoutStyle,
            'columns' => $columns,
            'play_inline' => $playInline,
            'show_description' => $showDescription,
            'show_date' => $showDate,
            'show_view_all' => $showViewAll,
            'show_subscribers' => $showSubscribers,
            'videos_url' => match (true) {
                $activePlaylist !== null => $activePlaylist['url'],
                $activeChannel !== null => $activeChannel['url'],
                $displayMode === 'selected_playlists' => $videosBasePath.'/playlists',
                default => $videosBasePath,
            },
            'view_all_label' => match (true) {
                $activePlaylist !== null => __('ui.videos_open_playlist_btn', locale: $locale),
                $activeChannel !== null => __('ui.videos_all_channel_videos', locale: $locale),
                $displayMode === 'selected_playlists' => __('ui.videos_view_all_playlists_btn', locale: $locale),
                default => __('ui.videos_view_all_btn', locale: $locale),
            },
            'active_channel' => $activeChannel,
            'active_playlist' => $activePlaylist,
            'videos' => $videos,
            'channels' => $channels,
            'playlists' => $playlists,
            'locale' => $locale,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function resolveBlogPostsBlock(array $data, string $locale): array
    {
        $displayMode = $this->allowlistedOption(
            $data['display_mode'] ?? null,
            ['latest', 'featured', 'category', 'selected_posts'],
            'latest',
        );
        $columns = in_array((int) ($data['columns'] ?? 3), [2, 3], true) ? (int) ($data['columns'] ?? 3) : 3;
        $limit = max(1, min(12, (int) ($data['limit'] ?? 3)));
        $showViewAll = (bool) ($data['show_view_all'] ?? true);
        $blogBasePath = $locale === 'en' ? '/en/blog' : '/blog';

        $posts = [];
        $activeCategoryUrl = $blogBasePath;
        $showReadingTime = true;

        if (Schema::hasTable('blog_posts') && Schema::hasTable('blog_categories')) {
            /** @var BlogSettings $blogSettings */
            $blogSettings = app(BlogSettings::class);
            $showReadingTime = $blogSettings->show_reading_time;

            if ($blogSettings->enabled) {
                /** @var BlogPublicCatalog $catalog */
                $catalog = app(BlogPublicCatalog::class);

                if ($displayMode === 'selected_posts') {
                    $selectedIds = $this->extractIntIds($data['post_ids'] ?? []);
                    if ($selectedIds !== []) {
                        $posts = BlogPost::query()
                            ->published()
                            ->with(['media', 'category', 'author'])
                            ->whereIn('id', $selectedIds)
                            ->get()
                            ->sortBy(static fn (BlogPost $p): int => (int) array_search($p->id, $selectedIds, true))
                            ->map(static fn (BlogPost $p): array => $catalog->postDto($p, $locale, false))
                            ->values()
                            ->all();
                    }
                } else {
                    $query = BlogPost::query()
                        ->published()
                        ->with(['media', 'category', 'author']);

                    if ($displayMode === 'featured') {
                        $query->featured();
                    } elseif ($displayMode === 'category') {
                        $categoryId = is_numeric($data['category_id'] ?? null) ? (int) $data['category_id'] : null;
                        if ($categoryId !== null) {
                            $category = BlogCategory::query()->active()->find($categoryId);
                            if ($category !== null) {
                                $activeCategoryUrl = $category->publicUrl($locale);
                                $query->where('blog_category_id', $category->id);
                            } else {
                                $query->whereRaw('1 = 0');
                            }
                        }
                    }

                    $posts = $query
                        ->orderByDesc('is_featured')
                        ->ordered()
                        ->limit($limit)
                        ->get()
                        ->map(static fn (BlogPost $p): array => $catalog->postDto($p, $locale, false))
                        ->values()
                        ->all();
                }
            }
        }

        return [
            'heading' => $this->str($data['heading'] ?? null),
            'subheading' => $this->str($data['subheading'] ?? null),
            'columns' => $columns,
            'show_view_all' => $showViewAll,
            'show_reading_time' => $showReadingTime,
            'blog_url' => $activeCategoryUrl,
            'posts' => $posts,
            'locale' => $locale,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function resolveCustomBlock(array $data, string $locale): array
    {
        $blockId = is_numeric($data['content_block_id'] ?? null) ? (int) $data['content_block_id'] : null;

        if ($blockId === null || ! Schema::hasTable('content_blocks')) {
            return ['is_available' => false];
        }

        $block = ContentBlock::query()
            ->active()
            ->find($blockId);

        if ($block === null) {
            return ['is_available' => false];
        }

        $layout = $this->allowlistedOption(
            $block->layout,
            ['text_only', 'split_start', 'split_end', 'centered_banner', 'cards_grid'],
            'text_only',
        );

        $rawItems = $block->getTranslation('items', $locale, false);
        if (! is_array($rawItems) || $rawItems === []) {
            $rawItems = $block->getTranslation('items', TiqniaConfig::defaultLocale(), false);
        }

        return [
            'is_available' => true,
            'key' => $block->key,
            'layout' => $layout,
            'eyebrow' => $this->str($block->getTranslation('eyebrow', $locale, true)),
            'heading' => $this->str($block->getTranslation('heading', $locale, true)),
            'subheading' => $this->str($block->getTranslation('subheading', $locale, true)),
            'paragraphs' => $this->extractParagraphs($block->getTranslation('body', $locale, true)),
            'image' => $this->imageUrl($block->image),
            'cta_label' => $this->str($block->getTranslation('cta_label', $locale, true)),
            'cta_url' => $this->safeUrl($block->cta_url, $locale),
            'secondary_cta_label' => $this->str($block->getTranslation('secondary_cta_label', $locale, true)),
            'secondary_cta_url' => $this->safeUrl($block->secondary_cta_url, $locale),
            'items' => $this->extractCardItems(is_array($rawItems) ? $rawItems : [], $locale),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function resolveFlexibleSection(array $data, string $locale): array
    {
        $padding = $this->allowlistedOption($data['padding'] ?? null, ['compact', 'normal', 'spacious'], 'normal');
        $rawWidgets = is_array($data['widgets'] ?? null) ? $data['widgets'] : [];
        $widgets = [];

        foreach ($rawWidgets as $rawWidget) {
            if (! is_array($rawWidget)) {
                continue;
            }

            $widgetType = $this->str($rawWidget['type'] ?? null);
            $widgetData = is_array($rawWidget['data'] ?? null) ? $rawWidget['data'] : [];

            if (! (bool) ($widgetData['is_visible'] ?? true)) {
                continue;
            }

            $span = $this->allowlistedOption($widgetData['span'] ?? null, ['12', '6', '4', '3'], '12');
            $resolved = $this->resolveFlexibleWidgetData($widgetType, $widgetData, $locale);

            if ($resolved === null) {
                continue;
            }

            $widgets[] = [
                'type' => $widgetType,
                'span' => $span,
                'style' => $this->resolveWidgetStyle($widgetData),
                'data' => $resolved,
            ];
        }

        return [
            'padding' => $padding,
            'widgets' => $widgets,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private function resolveFlexibleWidgetData(string $type, array $data, string $locale): ?array
    {
        return match ($type) {
            'heading' => [
                'eyebrow' => $this->str($data['eyebrow'] ?? null),
                'heading' => $this->str($data['heading'] ?? null),
                'highlight_text' => $this->str($data['highlight_text'] ?? null),
                'level' => $this->allowlistedOption($data['level'] ?? null, ['h2', 'h3', 'h4'], 'h2'),
                'align' => $this->allowlistedOption($data['align'] ?? null, ['start', 'center'], 'start'),
            ],
            'rich_text' => [
                'html' => $this->sanitizeHtmlFragment($data['content'] ?? null),
            ],
            'image' => ($imageUrl = $this->imageUrl($data['image'] ?? null)) !== null ? [
                'url' => $imageUrl,
                'alt' => $this->str($data['alt'] ?? null),
                'caption' => $this->str($data['caption'] ?? null),
                'link_url' => $this->safeUrl($data['link_url'] ?? null, $locale),
                'aspect' => $this->allowlistedOption($data['aspect'] ?? null, ['auto', '16/9', '4/3', '1/1'], 'auto'),
            ] : null,
            'youtube' => ($embedUrl = $this->youtubeEmbedUrl($data['url'] ?? null)) !== null ? [
                'embed_url' => $embedUrl,
                'title' => $this->str($data['title'] ?? null) ?: 'YouTube Video',
            ] : null,
            'buttons' => [
                'align' => $this->allowlistedOption($data['align'] ?? null, ['start', 'center'], 'start'),
                'buttons' => $this->extractWidgetButtons($data['buttons'] ?? [], $locale),
            ],
            'icon_box' => [
                'icon' => $this->str($data['icon'] ?? null) ?: 'verified',
                'title' => $this->str($data['title'] ?? null),
                'description' => $this->str($data['description'] ?? null),
                'url' => $this->safeUrl($data['url'] ?? null, $locale),
            ],
            'spacer' => [
                'kind' => $this->allowlistedOption($data['kind'] ?? null, ['divider', 'space'], 'divider'),
                'size' => $this->allowlistedOption($data['size'] ?? null, ['sm', 'md', 'lg'], 'md'),
            ],
            'store_widget' => $this->resolveStoreProductsBlock($data + ['show_categories_bar' => false], $locale),
            'video_library' => $this->resolveYoutubeVideosBlock($data, $locale),
            'blog_posts' => $this->resolveBlogPostsBlock($data, $locale),
            'services_widget' => [
                'heading' => $this->str($data['heading'] ?? null),
                'show_cta' => (bool) ($data['show_cta'] ?? true),
                'items' => $this->resolveServicesItems(
                    $data,
                    $this->allowlistedOption($data['display_mode'] ?? null, ['all', 'selected_ids'], 'all'),
                    $locale,
                ),
            ],
            'portfolio_widget' => [
                'heading' => $this->str($data['heading'] ?? null),
                'show_sample_notice' => (bool) ($data['show_sample_notice'] ?? true),
                'items' => $this->resolvePortfolioItems($data, max(1, min(12, (int) ($data['limit'] ?? 6))), $locale),
                'all_portfolio_url' => $locale === 'en' ? '/en/portfolio' : '/portfolio',
            ],
            'testimonials_widget' => ($testimonials = $this->resolveTestimonials(
                $data,
                (int) ($data['limit'] ?? 6),
                (bool) ($data['only_featured'] ?? false),
                $locale,
            )) !== [] ? [
                'heading' => $this->str($data['heading'] ?? null),
                'items' => $testimonials,
            ] : null,
            'faqs_widget' => [
                'heading' => $this->str($data['heading'] ?? null),
                'items' => $this->resolveFaqs($data, (int) ($data['limit'] ?? 10), $locale),
            ],
            'map_contact_widget' => [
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
            'custom_library_block' => ($custom = $this->resolveCustomBlock($data, $locale))['is_available']
                ? $custom
                : null,
            'alert_banner' => [
                'tone' => $this->allowlistedOption($data['tone'] ?? null, ['info', 'success', 'warning', 'promo'], 'info'),
                'title' => $this->str($data['title'] ?? null),
                'message' => $this->str($data['message'] ?? null),
            ],
            'countdown_timer' => ($targetAt = $this->str($data['target_at'] ?? null)) !== '' ? [
                'heading' => $this->str($data['heading'] ?? null),
                'target_iso' => str_replace(' ', 'T', $targetAt),
                'expired_text' => $this->str($data['expired_text'] ?? null) ?: __('ui.countdown_expired_default', locale: $locale),
            ] : null,
            'progress_bars' => [
                'heading' => $this->str($data['heading'] ?? null),
                'bars' => $this->extractProgressBars($data['bars'] ?? []),
            ],
            'blockquote' => [
                'quote' => $this->str($data['quote'] ?? null),
                'author' => $this->str($data['author'] ?? null),
                'role' => $this->str($data['role'] ?? null),
            ],
            'quick_buy_product' => $this->resolveQuickBuyProduct($data, $locale),
            'safe_html' => [
                'html' => $this->sanitizeHtmlFragment($data['html'] ?? null),
            ],
            default => null,
        };
    }

    /**
     * @return list<array{label: string, url: string, style: string}>
     */
    private function extractWidgetButtons(mixed $rawButtons, string $locale): array
    {
        if (! is_array($rawButtons)) {
            return [];
        }

        $buttons = [];
        foreach ($rawButtons as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $label = $this->str($entry['label'] ?? null);
            $url = $this->safeUrl($entry['url'] ?? null, $locale);

            if ($label === '' || $url === null) {
                continue;
            }

            $buttons[] = [
                'label' => $label,
                'url' => $url,
                'style' => $this->allowlistedOption($entry['style'] ?? null, ['primary', 'outline', 'whatsapp'], 'primary'),
            ];
        }

        return $buttons;
    }

    /**
     * @return list<array{label: string, percent: int}>
     */
    private function extractProgressBars(mixed $rawBars): array
    {
        if (! is_array($rawBars)) {
            return [];
        }

        $bars = [];
        foreach ($rawBars as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $label = $this->str($entry['label'] ?? null);
            if ($label === '') {
                continue;
            }

            $percent = max(0, min(100, (int) ($entry['percent'] ?? 0)));
            $bars[] = [
                'label' => $label,
                'percent' => $percent,
            ];
        }

        return $bars;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private function resolveQuickBuyProduct(array $data, string $locale): ?array
    {
        $productId = is_numeric($data['product_id'] ?? null) ? (int) $data['product_id'] : null;

        if ($productId === null || ! Schema::hasTable('products')) {
            return null;
        }

        $product = Product::query()
            ->published()
            ->with(['media', 'category.media'])
            ->find($productId);

        if ($product === null) {
            return null;
        }

        /** @var StoreSettings $storeSettings */
        $storeSettings = app(StoreSettings::class);
        /** @var WhatsAppLinkBuilder $whatsapp */
        $whatsapp = app(WhatsAppLinkBuilder::class);
        /** @var SeoMetaBuilder $seoMetaBuilder */
        $seoMetaBuilder = app(SeoMetaBuilder::class);
        $origin = $seoMetaBuilder->resolveOrigin();

        return [
            'locale' => $locale,
            'product' => $product->publicDto(
                $locale,
                $storeSettings->low_stock_threshold,
                $storeSettings->enable_whatsapp_inquiry
                    ? $whatsapp->forProduct(
                        (string) $product->getTranslation('name', $locale, true),
                        $origin.$product->publicUrl($locale),
                        $locale,
                    )
                    : '',
            ),
            'storefront' => [
                'enableCart' => $storeSettings->enable_cart,
                'enableWhatsapp' => $storeSettings->enable_whatsapp_inquiry,
                'showCardBrandBadge' => $storeSettings->show_card_brand_badge,
                'showCardSku' => $storeSettings->show_card_sku,
                'showCardStockBadge' => $storeSettings->show_card_stock_badge,
                'cardStyle' => $storeSettings->resolvedCardStyle(),
                'placeholderStyle' => $storeSettings->resolvedPlaceholderStyle(),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{
     *     text_color: ?string,
     *     eyebrow_color: ?string,
     *     eyebrow_size: string,
     *     accent_color: ?string,
     *     border_color: ?string,
     *     bg_color: ?string,
     *     font_size: string,
     *     align: string,
     *     padding: string,
     *     radius: string,
     *     shadow: string
     * }
     */
    private function resolveWidgetStyle(array $data): array
    {
        return [
            'text_color' => $this->sanitizeHexColor($data['style_text_color'] ?? null),
            'eyebrow_color' => $this->sanitizeHexColor($data['style_eyebrow_color'] ?? null),
            'eyebrow_size' => $this->allowlistedOption($data['style_eyebrow_size'] ?? null, ['', 'xs', 'sm', 'base', 'lg'], ''),
            'accent_color' => $this->sanitizeHexColor($data['style_accent_color'] ?? null),
            'border_color' => $this->sanitizeHexColor($data['style_border_color'] ?? null),
            'bg_color' => $this->sanitizeHexColor($data['style_bg_color'] ?? null),
            'font_size' => $this->allowlistedOption($data['style_font_size'] ?? null, ['', 'sm', 'base', 'lg', 'xl', '2xl', '3xl'], ''),
            'align' => $this->allowlistedOption($data['style_align'] ?? null, ['', 'start', 'center', 'end'], ''),
            'padding' => $this->allowlistedOption($data['style_padding'] ?? null, ['', 'none', 'sm', 'md', 'lg'], ''),
            'radius' => $this->allowlistedOption($data['style_radius'] ?? null, ['', 'none', 'sm', 'md', 'lg', 'full'], ''),
            'shadow' => $this->allowlistedOption($data['style_shadow'] ?? null, ['', 'none', 'sm', 'md', 'xl'], ''),
        ];
    }

    private function sanitizeHexColor(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return preg_match('/^#[0-9A-Fa-f]{6}$/', $trimmed) === 1 ? strtoupper($trimmed) : null;
    }

    private function youtubeEmbedUrl(mixed $rawUrl): ?string
    {
        $url = $this->str($rawUrl);
        if ($url === '') {
            return null;
        }

        $pattern = '/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/';
        if (preg_match($pattern, $url, $matches) !== 1) {
            return null;
        }

        return 'https://www.youtube-nocookie.com/embed/'.$matches[1];
    }

    private function sanitizeHtmlFragment(mixed $rawHtml): string
    {
        if (! is_string($rawHtml) || trim($rawHtml) === '') {
            return '';
        }

        return trim(Str::sanitizeHtml($rawHtml));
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

    /**
     * @return list<int>
     */
    private function extractIntIds(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $ids = [];
        foreach ($raw as $item) {
            if (is_numeric($item) && (int) $item > 0) {
                $ids[] = (int) $item;
            }
        }

        return array_values(array_unique($ids));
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
