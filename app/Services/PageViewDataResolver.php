<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BlockBackground;
use App\Enums\PageBlockType;
use App\Models\Page;
use App\Models\Service;
use App\Services\PageBlocks\BlockValueSanitizer;
use App\Services\PageBlocks\CatalogAndMediaBlockResolver;
use App\Services\PageBlocks\CoreContentBlockResolver;
use App\Services\PageBlocks\FlexibleSectionBlockResolver;
use App\Support\ContentCacheRegistry;
use App\Support\PageViewModel;
use App\Support\TiqniaConfig;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

final class PageViewDataResolver
{
    public function __construct(
        private readonly BlockValueSanitizer $sanitizer,
        private readonly CoreContentBlockResolver $coreResolver,
        private readonly FlexibleSectionBlockResolver $flexibleResolver,
        private readonly CatalogAndMediaBlockResolver $catalogAndMediaResolver,
    ) {}

    public function resolveHomepageSlug(): ?string
    {
        $cacheKey = 'tiqnia.homepage_slug.v'.ContentCacheRegistry::contentVersion();

        /** @var array{slug: ?string} $cached */
        $cached = Cache::remember(
            $cacheKey,
            now()->addMinutes(30),
            static function (): array {
                if (! Schema::hasTable('pages')) {
                    return ['slug' => null];
                }

                return ['slug' => Page::resolveHomepage()?->slug];
            },
        );

        return $cached['slug'];
    }

    public function resolvePublishedHomepage(string $locale): ?PageViewModel
    {
        $resolvedLocale = in_array($locale, TiqniaConfig::locales(), true)
            ? $locale
            : TiqniaConfig::defaultLocale();

        $cacheKey = 'tiqnia.homepage_vm_arr.v'.ContentCacheRegistry::contentVersion().'.'.$resolvedLocale;

        /** @var array<string, mixed> $cached */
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

                return $this->serializePageViewModel($this->resolve($page, $resolvedLocale, false));
            },
        );

        return $this->hydrateCachedPageViewModel($cached, 'home');
    }

    public function resolvePublishedBySlug(string $slug, string $locale): ?PageViewModel
    {
        $resolvedLocale = in_array($locale, TiqniaConfig::locales(), true)
            ? $locale
            : TiqniaConfig::defaultLocale();

        $cacheKey = 'tiqnia.page_vm_arr.v'.ContentCacheRegistry::contentVersion().'.'.$slug.'.'.$resolvedLocale;

        /** @var array<string, mixed> $cached */
        $cached = Cache::remember(
            $cacheKey,
            now()->addMinutes(30),
            function () use ($slug, $resolvedLocale): array {
                if (! Schema::hasTable('pages')) {
                    return ['found' => false];
                }

                $page = Page::query()->published()->where('slug', $slug)->first();
                if ($page === null) {
                    return ['found' => false];
                }

                return $this->serializePageViewModel($this->resolve($page, $resolvedLocale, false));
            },
        );

        return $this->hydrateCachedPageViewModel($cached, $slug);
    }

    public function resolve(Page $page, string $locale, bool $isPreview = false): PageViewModel
    {
        $this->coreResolver->resetCache();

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

            if (! (bool) ($normalizedData['is_visible'] ?? $rawBlock['is_visible'] ?? true)) {
                continue;
            }

            $backgroundValue = is_string($normalizedData['background'] ?? null)
                ? $normalizedData['background']
                : (is_string($rawBlock['background'] ?? null) ? $rawBlock['background'] : null);
            $rawAnchor = is_string($normalizedData['anchor_id'] ?? null)
                ? $normalizedData['anchor_id']
                : (is_string($rawBlock['anchor_id'] ?? null) ? $rawBlock['anchor_id'] : null);

            $preparedData = $this->prepareBlockData($type, $normalizedData, $resolvedLocale);

            // Auto-hide testimonials block when 0 items exist (DATA-MODEL & PRD requirement).
            if ($type === PageBlockType::Testimonials && count($preparedData['items']) === 0) {
                continue;
            }

            if ($type === PageBlockType::CustomBlock && ! (bool) ($preparedData['is_available'] ?? false)) {
                continue;
            }

            $sections[] = [
                'type' => $type,
                'view' => $type->viewName(),
                'background' => BlockBackground::tryFromOrDefault($backgroundValue),
                'anchorId' => $this->sanitizeAnchorId($rawAnchor),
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
     * @return array<string, mixed>
     */
    private function serializePageViewModel(PageViewModel $vm): array
    {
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
    }

    /**
     * @param  array<string, mixed>  $cached
     */
    private function hydrateCachedPageViewModel(array $cached, string $fallbackSlug): ?PageViewModel
    {
        if (! (bool) ($cached['found'] ?? false)) {
            return null;
        }

        $sections = [];
        foreach (is_array($cached['sections'] ?? null) ? $cached['sections'] : [] as $section) {
            if (! is_array($section)) {
                continue;
            }

            $type = PageBlockType::tryFrom((string) ($section['type'] ?? ''));
            if ($type === null) {
                continue;
            }

            $sections[] = [
                'type' => $type,
                'view' => (string) ($section['view'] ?? $type->viewName()),
                'background' => BlockBackground::tryFromOrDefault(is_string($section['background'] ?? null) ? $section['background'] : null),
                'anchorId' => is_string($section['anchorId'] ?? null) ? $section['anchorId'] : null,
                'data' => is_array($section['data'] ?? null) ? $section['data'] : [],
            ];
        }

        return new PageViewModel(
            slug: (string) ($cached['slug'] ?? $fallbackSlug),
            title: (string) ($cached['title'] ?? ''),
            seoTitle: is_string($cached['seoTitle'] ?? null) ? $cached['seoTitle'] : null,
            seoDescription: is_string($cached['seoDescription'] ?? null) ? $cached['seoDescription'] : null,
            isPublished: (bool) ($cached['isPublished'] ?? true),
            isPreview: false,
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

        return array_is_list($allTranslations) ? $allTranslations : [];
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
                    $result[$key] = $candidate !== '' ? $candidate : trim((string) ($value[TiqniaConfig::defaultLocale()] ?? ''));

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
                'badge' => $this->sanitizer->str($data['badge'] ?? null),
                'heading' => $this->sanitizer->str($data['heading'] ?? null),
                'highlight_text' => $this->sanitizer->str($data['highlight_text'] ?? null),
                'subheading' => $this->sanitizer->str($data['subheading'] ?? null),
                'primary_cta_label' => $this->sanitizer->str($data['primary_cta_label'] ?? null),
                'primary_cta_url' => $this->sanitizer->safeUrl($data['primary_cta_url'] ?? null, $locale),
                'secondary_cta_label' => $this->sanitizer->str($data['secondary_cta_label'] ?? null),
                'secondary_cta_url' => $this->sanitizer->safeUrl($data['secondary_cta_url'] ?? null, $locale),
                'image' => $this->sanitizer->imageUrl($data['image'] ?? null),
                'layout' => $this->sanitizer->allowlistedOption($data['layout'] ?? null, ['centered', 'split'], 'centered'),
            ],
            PageBlockType::AboutSplit => [
                'eyebrow' => $this->sanitizer->str($data['eyebrow'] ?? null),
                'heading' => $this->sanitizer->str($data['heading'] ?? null),
                'paragraphs' => $this->coreResolver->extractParagraphs($data['body'] ?? null),
                'highlights' => $this->coreResolver->extractStringItems($data['highlights'] ?? [], 'text'),
                'image' => $this->sanitizer->imageUrl($data['image'] ?? null),
                'image_position' => $this->sanitizer->allowlistedOption($data['image_position'] ?? null, ['start', 'end'], 'end'),
            ],
            PageBlockType::ServicesGrid => [
                'heading' => $this->sanitizer->str($data['heading'] ?? null),
                'subheading' => $this->sanitizer->str($data['subheading'] ?? null),
                'display_mode' => $displayMode = $this->sanitizer->allowlistedOption($data['display_mode'] ?? null, ['all', 'selected_ids'], 'all'),
                'show_cta' => (bool) ($data['show_cta'] ?? true),
                'items' => $this->coreResolver->resolveServicesItems($data, $displayMode, $locale),
                'all_services_url' => $locale === 'en' ? '/en/services' : '/services',
            ],
            PageBlockType::FeaturesGrid => [
                'heading' => $this->sanitizer->str($data['heading'] ?? null),
                'subheading' => $this->sanitizer->str($data['subheading'] ?? null),
                'columns' => in_array((int) ($data['columns'] ?? 3), [2, 3, 4], true) ? (int) ($data['columns'] ?? 3) : 3,
                'items' => $this->coreResolver->extractCardItems($data['items'] ?? [], $locale),
            ],
            PageBlockType::ProcessSteps => [
                'heading' => $this->sanitizer->str($data['heading'] ?? null),
                'subheading' => $this->sanitizer->str($data['subheading'] ?? null),
                'steps' => $this->coreResolver->extractProcessSteps($data['steps'] ?? []),
            ],
            PageBlockType::StatsBand => [
                'heading' => $this->sanitizer->str($data['heading'] ?? null),
                'stats' => $this->coreResolver->extractStats($data['stats'] ?? []),
                'partner_logos' => $this->coreResolver->extractPartnerLogos($data['partner_logos'] ?? []),
            ],
            PageBlockType::FeaturedPortfolio => [
                'heading' => $this->sanitizer->str($data['heading'] ?? null),
                'subheading' => $this->sanitizer->str($data['subheading'] ?? null),
                'limit' => $limit = max(1, min(12, (int) ($data['limit'] ?? 6))),
                'show_sample_notice' => (bool) ($data['show_sample_notice'] ?? true),
                'items' => $this->coreResolver->resolvePortfolioItems($data, $limit, $locale),
                'all_portfolio_url' => $locale === 'en' ? '/en/portfolio' : '/portfolio',
            ],
            PageBlockType::Testimonials => [
                'heading' => $this->sanitizer->str($data['heading'] ?? null),
                'subheading' => $this->sanitizer->str($data['subheading'] ?? null),
                'only_featured' => $onlyFeatured = (bool) ($data['only_featured'] ?? false),
                'items' => $this->coreResolver->resolveTestimonials($data, (int) ($data['limit'] ?? 6), $onlyFeatured, $locale),
            ],
            PageBlockType::FaqAccordion => [
                'heading' => $this->sanitizer->str($data['heading'] ?? null),
                'subheading' => $this->sanitizer->str($data['subheading'] ?? null),
                'items' => $this->coreResolver->resolveFaqs($data, (int) ($data['limit'] ?? 10), $locale),
            ],
            PageBlockType::CtaBanner => [
                'heading' => $this->sanitizer->str($data['heading'] ?? null),
                'body' => $this->sanitizer->str($data['body'] ?? null),
                'cta_label' => $this->sanitizer->str($data['cta_label'] ?? null),
                'cta_url' => $this->sanitizer->safeUrl($data['cta_url'] ?? null, $locale),
                'show_phone_button' => (bool) ($data['show_phone_button'] ?? true),
                'show_whatsapp_button' => (bool) ($data['show_whatsapp_button'] ?? true),
            ],
            PageBlockType::MediaGallery => [
                'heading' => $this->sanitizer->str($data['heading'] ?? null),
                'subheading' => $this->sanitizer->str($data['subheading'] ?? null),
                'layout' => $this->sanitizer->allowlistedOption($data['layout'] ?? null, ['grid', 'carousel'], 'grid'),
                'images' => $this->coreResolver->extractGalleryImages($data['images'] ?? []),
            ],
            PageBlockType::MapContact => [
                'heading' => $this->sanitizer->str($data['heading'] ?? null),
                'subheading' => $this->sanitizer->str($data['subheading'] ?? null),
                'show_map' => (bool) ($data['show_map'] ?? true),
                'show_hours' => (bool) ($data['show_hours'] ?? true),
                'show_contact_form' => (bool) ($data['show_contact_form'] ?? false),
                'locale' => $locale,
                'form_action' => $locale === 'en' ? '/en/contact' : '/contact',
                'turnstile_site_key' => TiqniaConfig::turnstileSiteKey(),
                'services' => $this->coreResolver->publishedServices()
                    ->map(static fn (Service $service): array => [
                        'slug' => $service->slug,
                        'title' => (string) $service->getTranslation('title', $locale, true),
                    ])
                    ->values()
                    ->all(),
            ],
            PageBlockType::StoreProducts => $this->catalogAndMediaResolver->resolveStoreProductsBlock($data, $locale),
            PageBlockType::ProductBundles => $this->catalogAndMediaResolver->resolveProductBundlesBlock($data, $locale),
            PageBlockType::WarrantyLookup => $this->catalogAndMediaResolver->resolveWarrantyLookupBlock($data, $locale),
            PageBlockType::OrderTracking => $this->catalogAndMediaResolver->resolveOrderTrackingBlock($data, $locale),
            PageBlockType::YoutubeVideos => $this->catalogAndMediaResolver->resolveYoutubeVideosBlock($data, $locale),
            PageBlockType::BlogPosts => $this->catalogAndMediaResolver->resolveBlogPostsBlock($data, $locale),
            PageBlockType::CustomBlock => $this->coreResolver->resolveCustomBlock($data, $locale),
            PageBlockType::FlexibleSection => $this->flexibleResolver->resolveSection($data, $locale),
        };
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

        return $trimmed !== '' && preg_match('/^[a-z0-9-]+$/', $trimmed) === 1 ? $trimmed : null;
    }
}
