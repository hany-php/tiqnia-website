<?php

declare(strict_types=1);

namespace App\Services\PageBlocks;

use App\Models\ContentBlock;
use App\Models\Faq;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use App\Support\TiqniaConfig;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Resolves static & DB-backed core content blocks shared between top-level Page Builder
 * sections and Flexible Section inner widgets.
 */
final class CoreContentBlockResolver
{
    /** @var Collection<int, Service>|null */
    private ?Collection $publishedServicesCache = null;

    public function __construct(
        private readonly BlockValueSanitizer $sanitizer,
    ) {}

    public function resetCache(): void
    {
        $this->publishedServicesCache = null;
    }

    /**
     * @return Collection<int, Service>
     */
    public function publishedServices(): Collection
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
     * @return list<string>
     */
    public function extractParagraphs(mixed $rawBody): array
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
    public function extractStringItems(mixed $rawItems, string $fieldKey): array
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
    public function extractCardItems(mixed $rawItems, string $locale): array
    {
        if (! is_array($rawItems)) {
            return [];
        }

        $items = [];
        foreach ($rawItems as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $title = $this->sanitizer->str($entry['title'] ?? null);
            if ($title === '') {
                continue;
            }

            $items[] = [
                'icon' => $this->sanitizer->str($entry['icon'] ?? null) ?: 'check_circle',
                'title' => $title,
                'description' => $this->sanitizer->str($entry['description'] ?? null),
                'url' => $this->sanitizer->safeUrl($entry['url'] ?? null, $locale),
            ];
        }

        return $items;
    }

    /**
     * @return list<array{step_number: string, title: string, description: string}>
     */
    public function extractProcessSteps(mixed $rawSteps): array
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

            $title = $this->sanitizer->str($entry['title'] ?? null);
            if ($title === '') {
                continue;
            }

            $steps[] = [
                'step_number' => $this->sanitizer->str($entry['step_number'] ?? null) ?: sprintf('%02d', $index),
                'title' => $title,
                'description' => $this->sanitizer->str($entry['description'] ?? null),
            ];
            $index++;
        }

        return $steps;
    }

    /**
     * @return list<array{value: string, label: string, suffix: string}>
     */
    public function extractStats(mixed $rawStats): array
    {
        if (! is_array($rawStats)) {
            return [];
        }

        $stats = [];
        foreach ($rawStats as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $value = $this->sanitizer->str($entry['value'] ?? null);
            $label = $this->sanitizer->str($entry['label'] ?? null);
            if ($value === '' || $label === '') {
                continue;
            }

            $stats[] = [
                'value' => $value,
                'label' => $label,
                'suffix' => $this->sanitizer->str($entry['suffix'] ?? null),
            ];
        }

        return $stats;
    }

    /**
     * @return list<array{name: string, image: ?string}>
     */
    public function extractPartnerLogos(mixed $rawLogos): array
    {
        if (! is_array($rawLogos)) {
            return [];
        }

        $logos = [];
        foreach ($rawLogos as $entry) {
            if (is_string($entry) && trim($entry) !== '') {
                $logos[] = [
                    'name' => trim($entry),
                    'image' => $this->sanitizer->imageUrl($entry),
                ];

                continue;
            }

            if (! is_array($entry)) {
                continue;
            }

            $name = $this->sanitizer->str($entry['name'] ?? null);
            $image = $this->sanitizer->imageUrl($entry['image'] ?? null);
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
     * @param  array<string, mixed>  $data
     * @return list<array{icon: string, title: string, description: string, url: ?string}>
     */
    public function resolveServicesItems(array $data, string $displayMode, string $locale): array
    {
        if ($displayMode === 'selected_ids') {
            $ids = $this->sanitizer->extractIntIds($data['service_ids'] ?? []);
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
    public function resolvePortfolioItems(array $data, int $limit, string $locale): array
    {
        $displayMode = $this->sanitizer->allowlistedOption($data['display_mode'] ?? null, ['latest', 'category', 'selected_ids'], 'latest');

        if ($displayMode === 'selected_ids') {
            $ids = $this->sanitizer->extractIntIds($data['project_ids'] ?? []);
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
    public function resolveTestimonials(array $data, int $limit, bool $onlyFeatured, string $locale): array
    {
        $displayMode = $this->sanitizer->allowlistedOption($data['display_mode'] ?? null, ['latest', 'selected_ids'], 'latest');

        if ($displayMode === 'selected_ids') {
            $ids = $this->sanitizer->extractIntIds($data['testimonial_ids'] ?? []);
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
    public function resolveFaqs(array $data, int $limit, string $locale): array
    {
        $displayMode = $this->sanitizer->allowlistedOption($data['display_mode'] ?? null, ['latest', 'selected_ids'], 'latest');

        if ($displayMode === 'selected_ids') {
            $ids = $this->sanitizer->extractIntIds($data['faq_ids'] ?? []);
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
        $records = Faq::query()->published()->ordered()->limit($max)->get();
        if ($records->isNotEmpty()) {
            return $records->map(static fn (Faq $faq): array => [
                'question' => (string) $faq->getTranslation('question', $locale, true),
                'answer' => (string) $faq->getTranslation('answer', $locale, true),
            ])->values()->all();
        }

        return $this->extractFaqs($data['items'] ?? [], $max);
    }

    /**
     * @return list<array{url: string, caption: string, alt: string}>
     */
    public function extractGalleryImages(mixed $rawImages): array
    {
        if (! is_array($rawImages)) {
            return [];
        }

        $images = [];
        foreach ($rawImages as $entry) {
            if (is_string($entry)) {
                $url = $this->sanitizer->imageUrl($entry);
                if ($url !== null) {
                    $images[] = ['url' => $url, 'caption' => '', 'alt' => ''];
                }

                continue;
            }

            if (! is_array($entry)) {
                continue;
            }

            $url = $this->sanitizer->imageUrl($entry['image'] ?? $entry['url'] ?? null);
            $caption = $this->sanitizer->str($entry['caption'] ?? null);
            $alt = $this->sanitizer->str($entry['alt'] ?? null) ?: $caption;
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
    public function resolveCustomBlock(array $data, string $locale): array
    {
        $blockId = is_numeric($data['content_block_id'] ?? null) ? (int) $data['content_block_id'] : null;
        if ($blockId === null || ! Schema::hasTable('content_blocks')) {
            return ['is_available' => false];
        }

        $block = ContentBlock::query()->active()->find($blockId);
        if ($block === null) {
            return ['is_available' => false];
        }

        $layout = $this->sanitizer->allowlistedOption(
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
            'eyebrow' => $this->sanitizer->str($block->getTranslation('eyebrow', $locale, true)),
            'heading' => $this->sanitizer->str($block->getTranslation('heading', $locale, true)),
            'subheading' => $this->sanitizer->str($block->getTranslation('subheading', $locale, true)),
            'paragraphs' => $this->extractParagraphs($block->getTranslation('body', $locale, true)),
            'image' => $this->sanitizer->imageUrl($block->image),
            'cta_label' => $this->sanitizer->str($block->getTranslation('cta_label', $locale, true)),
            'cta_url' => $this->sanitizer->safeUrl($block->cta_url, $locale),
            'secondary_cta_label' => $this->sanitizer->str($block->getTranslation('secondary_cta_label', $locale, true)),
            'secondary_cta_url' => $this->sanitizer->safeUrl($block->secondary_cta_url, $locale),
            'items' => $this->extractCardItems(is_array($rawItems) ? $rawItems : [], $locale),
        ];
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

            $title = $this->sanitizer->str($entry['title'] ?? null);
            if ($title === '') {
                continue;
            }

            $items[] = [
                'title' => $title,
                'category' => $this->sanitizer->str($entry['category'] ?? null),
                'summary' => $this->sanitizer->str($entry['summary'] ?? null),
                'image' => $this->sanitizer->imageUrl($entry['image'] ?? null),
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

            $quote = $this->sanitizer->str($entry['quote'] ?? null);
            $author = $this->sanitizer->str($entry['author'] ?? null);
            if ($quote === '' || $author === '') {
                continue;
            }

            $items[] = [
                'quote' => $quote,
                'author' => $author,
                'role' => $this->sanitizer->str($entry['role'] ?? null),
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

            $question = $this->sanitizer->str($entry['question'] ?? null);
            $answer = $this->sanitizer->str($entry['answer'] ?? null);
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
}
