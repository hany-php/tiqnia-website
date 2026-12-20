<?php

declare(strict_types=1);

namespace App\Services\PageBlocks;

use App\Models\Service;
use App\Support\TiqniaConfig;

/**
 * Resolves flexible-section container layouts and all allowlisted inner widgets.
 */
final class FlexibleSectionBlockResolver
{
    public function __construct(
        private readonly BlockValueSanitizer $sanitizer,
        private readonly CoreContentBlockResolver $coreResolver,
        private readonly CatalogAndMediaBlockResolver $catalogAndMediaResolver,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function resolveSection(array $data, string $locale): array
    {
        $padding = $this->sanitizer->allowlistedOption($data['padding'] ?? null, ['compact', 'normal', 'spacious'], 'normal');
        $rawWidgets = is_array($data['widgets'] ?? null) ? $data['widgets'] : [];
        $widgets = [];

        foreach ($rawWidgets as $rawWidget) {
            if (! is_array($rawWidget)) {
                continue;
            }

            $widgetType = $this->sanitizer->str($rawWidget['type'] ?? null);
            $widgetData = is_array($rawWidget['data'] ?? null) ? $rawWidget['data'] : [];
            if (! (bool) ($widgetData['is_visible'] ?? true)) {
                continue;
            }

            $span = $this->sanitizer->allowlistedOption($widgetData['span'] ?? null, ['12', '6', '4', '3'], '12');
            $resolved = $this->resolveWidgetData($widgetType, $widgetData, $locale);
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
    private function resolveWidgetData(string $type, array $data, string $locale): ?array
    {
        return match ($type) {
            'heading' => [
                'eyebrow' => $this->sanitizer->str($data['eyebrow'] ?? null),
                'heading' => $this->sanitizer->str($data['heading'] ?? null),
                'highlight_text' => $this->sanitizer->str($data['highlight_text'] ?? null),
                'level' => $this->sanitizer->allowlistedOption($data['level'] ?? null, ['h2', 'h3', 'h4'], 'h2'),
                'align' => $this->sanitizer->allowlistedOption($data['align'] ?? null, ['start', 'center'], 'start'),
            ],
            'rich_text' => [
                'html' => $this->sanitizer->sanitizeHtmlFragment($data['content'] ?? null),
            ],
            'image' => ($imageUrl = $this->sanitizer->imageUrl($data['image'] ?? null)) !== null ? [
                'url' => $imageUrl,
                'alt' => $this->sanitizer->str($data['alt'] ?? null),
                'caption' => $this->sanitizer->str($data['caption'] ?? null),
                'link_url' => $this->sanitizer->safeUrl($data['link_url'] ?? null, $locale),
                'aspect' => $this->sanitizer->allowlistedOption($data['aspect'] ?? null, ['auto', '16/9', '4/3', '1/1'], 'auto'),
            ] : null,
            'youtube' => ($embedUrl = $this->sanitizer->youtubeEmbedUrl($data['url'] ?? null)) !== null ? [
                'embed_url' => $embedUrl,
                'title' => $this->sanitizer->str($data['title'] ?? null) ?: 'YouTube Video',
            ] : null,
            'buttons' => [
                'align' => $this->sanitizer->allowlistedOption($data['align'] ?? null, ['start', 'center'], 'start'),
                'buttons' => $this->extractWidgetButtons($data['buttons'] ?? [], $locale),
            ],
            'icon_box' => [
                'icon' => $this->sanitizer->str($data['icon'] ?? null) ?: 'verified',
                'title' => $this->sanitizer->str($data['title'] ?? null),
                'description' => $this->sanitizer->str($data['description'] ?? null),
                'url' => $this->sanitizer->safeUrl($data['url'] ?? null, $locale),
            ],
            'spacer' => [
                'kind' => $this->sanitizer->allowlistedOption($data['kind'] ?? null, ['divider', 'space'], 'divider'),
                'size' => $this->sanitizer->allowlistedOption($data['size'] ?? null, ['sm', 'md', 'lg'], 'md'),
            ],
            'store_widget' => $this->catalogAndMediaResolver->resolveStoreProductsBlock($data + ['show_categories_bar' => false], $locale),
            'product_bundles' => $this->catalogAndMediaResolver->resolveProductBundlesBlock($data, $locale),
            'warranty_lookup' => $this->catalogAndMediaResolver->resolveWarrantyLookupBlock($data, $locale),
            'order_tracking' => $this->catalogAndMediaResolver->resolveOrderTrackingBlock($data, $locale),
            'video_library' => $this->catalogAndMediaResolver->resolveYoutubeVideosBlock($data, $locale),
            'blog_posts' => $this->catalogAndMediaResolver->resolveBlogPostsBlock($data, $locale),
            'services_widget' => [
                'heading' => $this->sanitizer->str($data['heading'] ?? null),
                'show_cta' => (bool) ($data['show_cta'] ?? true),
                'items' => $this->coreResolver->resolveServicesItems(
                    $data,
                    $this->sanitizer->allowlistedOption($data['display_mode'] ?? null, ['all', 'selected_ids'], 'all'),
                    $locale,
                ),
            ],
            'portfolio_widget' => [
                'heading' => $this->sanitizer->str($data['heading'] ?? null),
                'show_sample_notice' => (bool) ($data['show_sample_notice'] ?? true),
                'items' => $this->coreResolver->resolvePortfolioItems($data, max(1, min(12, (int) ($data['limit'] ?? 6))), $locale),
                'all_portfolio_url' => $locale === 'en' ? '/en/portfolio' : '/portfolio',
            ],
            'testimonials_widget' => ($testimonials = $this->coreResolver->resolveTestimonials(
                $data,
                (int) ($data['limit'] ?? 6),
                (bool) ($data['only_featured'] ?? false),
                $locale,
            )) !== [] ? [
                'heading' => $this->sanitizer->str($data['heading'] ?? null),
                'items' => $testimonials,
            ] : null,
            'faqs_widget' => [
                'heading' => $this->sanitizer->str($data['heading'] ?? null),
                'items' => $this->coreResolver->resolveFaqs($data, (int) ($data['limit'] ?? 10), $locale),
            ],
            'map_contact_widget' => [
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
            'custom_library_block' => ($custom = $this->coreResolver->resolveCustomBlock($data, $locale))['is_available']
                ? $custom
                : null,
            'alert_banner' => [
                'tone' => $this->sanitizer->allowlistedOption($data['tone'] ?? null, ['info', 'success', 'warning', 'promo'], 'info'),
                'title' => $this->sanitizer->str($data['title'] ?? null),
                'message' => $this->sanitizer->str($data['message'] ?? null),
            ],
            'countdown_timer' => ($targetAt = $this->sanitizer->str($data['target_at'] ?? null)) !== '' ? [
                'heading' => $this->sanitizer->str($data['heading'] ?? null),
                'target_iso' => str_replace(' ', 'T', $targetAt),
                'expired_text' => $this->sanitizer->str($data['expired_text'] ?? null) ?: __('ui.countdown_expired_default', locale: $locale),
            ] : null,
            'progress_bars' => [
                'heading' => $this->sanitizer->str($data['heading'] ?? null),
                'bars' => $this->extractProgressBars($data['bars'] ?? []),
            ],
            'blockquote' => [
                'quote' => $this->sanitizer->str($data['quote'] ?? null),
                'author' => $this->sanitizer->str($data['author'] ?? null),
                'role' => $this->sanitizer->str($data['role'] ?? null),
            ],
            'quick_buy_product' => $this->catalogAndMediaResolver->resolveQuickBuyProduct($data, $locale),
            'safe_html' => [
                'html' => $this->sanitizer->sanitizeHtmlFragment($data['html'] ?? null),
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

            $label = $this->sanitizer->str($entry['label'] ?? null);
            $url = $this->sanitizer->safeUrl($entry['url'] ?? null, $locale);
            if ($label === '' || $url === null) {
                continue;
            }

            $buttons[] = [
                'label' => $label,
                'url' => $url,
                'style' => $this->sanitizer->allowlistedOption($entry['style'] ?? null, ['primary', 'outline', 'whatsapp'], 'primary'),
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

            $label = $this->sanitizer->str($entry['label'] ?? null);
            if ($label === '') {
                continue;
            }

            $bars[] = [
                'label' => $label,
                'percent' => max(0, min(100, (int) ($entry['percent'] ?? 0))),
            ];
        }

        return $bars;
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
            'text_color' => $this->sanitizer->sanitizeHexColor($data['style_text_color'] ?? null),
            'eyebrow_color' => $this->sanitizer->sanitizeHexColor($data['style_eyebrow_color'] ?? null),
            'eyebrow_size' => $this->sanitizer->allowlistedOption($data['style_eyebrow_size'] ?? null, ['', 'xs', 'sm', 'base', 'lg'], ''),
            'accent_color' => $this->sanitizer->sanitizeHexColor($data['style_accent_color'] ?? null),
            'border_color' => $this->sanitizer->sanitizeHexColor($data['style_border_color'] ?? null),
            'bg_color' => $this->sanitizer->sanitizeHexColor($data['style_bg_color'] ?? null),
            'font_size' => $this->sanitizer->allowlistedOption($data['style_font_size'] ?? null, ['', 'sm', 'base', 'lg', 'xl', '2xl', '3xl'], ''),
            'align' => $this->sanitizer->allowlistedOption($data['style_align'] ?? null, ['', 'start', 'center', 'end'], ''),
            'padding' => $this->sanitizer->allowlistedOption($data['style_padding'] ?? null, ['', 'none', 'sm', 'md', 'lg'], ''),
            'radius' => $this->sanitizer->allowlistedOption($data['style_radius'] ?? null, ['', 'none', 'sm', 'md', 'lg', 'full'], ''),
            'shadow' => $this->sanitizer->allowlistedOption($data['style_shadow'] ?? null, ['', 'none', 'sm', 'md', 'xl'], ''),
        ];
    }
}
