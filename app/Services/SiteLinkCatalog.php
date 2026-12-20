<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductBundle;
use App\Models\ProductCategory;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Service;
use App\Models\YoutubeChannel;
use App\Models\YoutubePlaylist;
use App\Models\YoutubeVideo;
use Illuminate\Support\Facades\Schema;

final class SiteLinkCatalog
{
    /**
     * @return array<string, string>
     */
    public static function typeOptions(): array
    {
        return [
            'core' => __('ui.link_type_core'),
            'page' => __('ui.link_type_page'),
            'product_category' => __('ui.link_type_product_category'),
            'product' => __('ui.link_type_product'),
            'product_bundle' => __('ui.link_type_product_bundle'),
            'service' => __('ui.link_type_service'),
            'project_category' => __('ui.link_type_project_category'),
            'project' => __('ui.link_type_project'),
            'youtube_channel' => __('ui.link_type_youtube_channel'),
            'youtube_playlist' => __('ui.link_type_youtube_playlist'),
            'youtube_video' => __('ui.link_type_youtube_video'),
            'blog_category' => __('ui.link_type_blog_category'),
            'blog_post' => __('ui.link_type_blog_post'),
            'anchor' => __('ui.link_type_anchor'),
            'external' => __('ui.link_type_external'),
            'empty' => __('ui.link_type_empty'),
        ];
    }

    public static function detectType(?string $url): string
    {
        $trimmed = trim((string) $url);

        if ($trimmed === '' || $trimmed === '#') {
            return 'empty';
        }

        if (str_starts_with($trimmed, '#') || str_starts_with($trimmed, '/#')) {
            return 'anchor';
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return 'external';
        }

        if (in_array($trimmed, ['/', '/shop', '/bundles', '/compare', '/warranty', '/track-order', '/cart', '/checkout', '/services', '/portfolio', '/videos', '/blog', '/contact'], true)) {
            return 'core';
        }

        if (str_starts_with($trimmed, '/shop?category=')) {
            return 'product_category';
        }

        if (str_starts_with($trimmed, '/shop/')) {
            return 'product';
        }

        if (str_starts_with($trimmed, '/bundles/')) {
            return 'product_bundle';
        }

        if (str_starts_with($trimmed, '/services/')) {
            return 'service';
        }

        if (str_starts_with($trimmed, '/portfolio?category=')) {
            return 'project_category';
        }

        if (str_starts_with($trimmed, '/portfolio/')) {
            return 'project';
        }

        if (str_starts_with($trimmed, '/videos/channels/')) {
            return 'youtube_channel';
        }

        if ($trimmed === '/videos/playlists' || str_starts_with($trimmed, '/videos/playlists/')) {
            return 'youtube_playlist';
        }

        if (str_starts_with($trimmed, '/videos/')) {
            return 'youtube_video';
        }

        if (str_starts_with($trimmed, '/blog?category=')) {
            return 'blog_category';
        }

        if (str_starts_with($trimmed, '/blog/')) {
            return 'blog_post';
        }

        return 'page';
    }

    /**
     * Returns [canonical_url => human_label] options for the given link type.
     *
     * @return array<string, string>
     */
    public static function optionsForType(string $type, ?string $locale = null): array
    {
        $loc = $locale ?? app()->getLocale();

        return match ($type) {
            'core' => [
                '/' => __('ui.nav_home', locale: $loc),
                '/shop' => __('ui.nav_shop', locale: $loc),
                '/bundles' => __('ui.bundles_page_title', locale: $loc),
                '/compare' => __('ui.compare_title', locale: $loc),
                '/warranty' => __('ui.warranty_page_title', locale: $loc),
                '/track-order' => __('ui.track_order_page_title', locale: $loc),
                '/cart' => __('ui.store_cart_nav_label', locale: $loc),
                '/checkout' => __('ui.store_checkout_title', locale: $loc),
                '/services' => __('ui.nav_services', locale: $loc),
                '/portfolio' => __('ui.nav_portfolio', locale: $loc),
                '/videos' => __('ui.nav_videos', locale: $loc),
                '/blog' => __('ui.nav_blog', locale: $loc),
                '/contact' => __('ui.nav_contact', locale: $loc),
            ],
            'page' => Schema::hasTable('pages')
                ? Page::query()
                    ->ordered()
                    ->get()
                    ->mapWithKeys(static fn (Page $page): array => [
                        $page->is_homepage ? '/' : '/'.ltrim($page->slug, '/') => (string) $page->getTranslation('title', $loc, true),
                    ])
                    ->all()
                : [],
            'product_category' => Schema::hasTable('product_categories')
                ? ProductCategory::query()
                    ->active()
                    ->ordered()
                    ->get()
                    ->mapWithKeys(static fn (ProductCategory $cat): array => [
                        '/shop?category='.$cat->slug => (string) $cat->getTranslation('name', $loc, true),
                    ])
                    ->all()
                : [],
            'product' => Schema::hasTable('products')
                ? Product::query()
                    ->published()
                    ->ordered()
                    ->get()
                    ->mapWithKeys(static function (Product $product) use ($loc): array {
                        $name = (string) $product->getTranslation('name', $loc, true);
                        $barcode = trim((string) ($product->barcode ?? ''));

                        return ['/shop/'.$product->slug => $barcode !== '' ? $name.' ('.$barcode.')' : $name];
                    })
                    ->all()
                : [],
            'product_bundle' => Schema::hasTable('product_bundles')
                ? ProductBundle::query()
                    ->published()
                    ->ordered()
                    ->get()
                    ->mapWithKeys(static fn (ProductBundle $bundle): array => [
                        '/bundles/'.$bundle->slug => (string) $bundle->getTranslation('name', $loc, true),
                    ])
                    ->all()
                : [],
            'service' => Schema::hasTable('services')
                ? Service::query()
                    ->published()
                    ->ordered()
                    ->get()
                    ->mapWithKeys(static fn (Service $service): array => [
                        '/services/'.$service->slug => (string) $service->getTranslation('title', $loc, true),
                    ])
                    ->all()
                : [],
            'project_category' => Schema::hasTable('project_categories')
                ? ProjectCategory::query()
                    ->active()
                    ->ordered()
                    ->get()
                    ->mapWithKeys(static fn (ProjectCategory $cat): array => [
                        '/portfolio?category='.$cat->slug => (string) $cat->getTranslation('name', $loc, true),
                    ])
                    ->all()
                : [],
            'project' => Schema::hasTable('projects')
                ? Project::query()
                    ->published()
                    ->ordered()
                    ->get()
                    ->mapWithKeys(static fn (Project $project): array => [
                        '/portfolio/'.$project->slug => (string) $project->getTranslation('title', $loc, true),
                    ])
                    ->all()
                : [],
            'youtube_channel' => Schema::hasTable('youtube_channels')
                ? YoutubeChannel::query()
                    ->published()
                    ->ordered()
                    ->get()
                    ->mapWithKeys(static fn (YoutubeChannel $channel): array => [
                        '/videos/channels/'.$channel->slug => $channel->localizedTitle($loc),
                    ])
                    ->all()
                : [],
            'youtube_playlist' => Schema::hasTable('youtube_playlists')
                ? array_merge(
                    ['/videos/playlists' => __('ui.videos_playlists_page_title', locale: $loc)],
                    YoutubePlaylist::query()
                        ->published()
                        ->ordered()
                        ->get()
                        ->mapWithKeys(static fn (YoutubePlaylist $playlist): array => [
                            '/videos/playlists/'.$playlist->slug => $playlist->localizedTitle($loc),
                        ])
                        ->all(),
                )
                : [],
            'youtube_video' => Schema::hasTable('youtube_videos')
                ? YoutubeVideo::query()
                    ->published()
                    ->ordered()
                    ->get()
                    ->mapWithKeys(static fn (YoutubeVideo $video): array => [
                        '/videos/'.$video->slug => $video->localizedTitle($loc),
                    ])
                    ->all()
                : [],
            'blog_category' => Schema::hasTable('blog_categories')
                ? BlogCategory::query()
                    ->active()
                    ->ordered()
                    ->get()
                    ->mapWithKeys(static fn (BlogCategory $cat): array => [
                        '/blog?category='.$cat->slug => $cat->localizedName($loc),
                    ])
                    ->all()
                : [],
            'blog_post' => Schema::hasTable('blog_posts')
                ? BlogPost::query()
                    ->published()
                    ->ordered()
                    ->get()
                    ->mapWithKeys(static fn (BlogPost $post): array => [
                        '/blog/'.$post->slug => $post->localizedTitle($loc),
                    ])
                    ->all()
                : [],
            default => [],
        };
    }

    /**
     * Flat grouped list [GroupLabel => [url => label]] for quick dropdown pickers (e.g., PageStudio).
     *
     * @return array<string, array<string, string>>
     */
    public static function groupedOptions(?string $locale = null): array
    {
        $loc = $locale ?? app()->getLocale();

        return array_filter([
            __('ui.link_type_empty', locale: $loc) => ['#' => '# ('.__('ui.link_type_empty', locale: $loc).')'],
            __('ui.link_type_core', locale: $loc) => self::optionsForType('core', $loc),
            __('ui.link_type_page', locale: $loc) => self::optionsForType('page', $loc),
            __('ui.link_type_product_category', locale: $loc) => self::optionsForType('product_category', $loc),
            __('ui.link_type_service', locale: $loc) => self::optionsForType('service', $loc),
            __('ui.link_type_project_category', locale: $loc) => self::optionsForType('project_category', $loc),
            __('ui.link_type_product', locale: $loc) => self::optionsForType('product', $loc),
            __('ui.link_type_product_bundle', locale: $loc) => self::optionsForType('product_bundle', $loc),
            __('ui.link_type_project', locale: $loc) => self::optionsForType('project', $loc),
            __('ui.link_type_youtube_channel', locale: $loc) => self::optionsForType('youtube_channel', $loc),
            __('ui.link_type_youtube_playlist', locale: $loc) => self::optionsForType('youtube_playlist', $loc),
            __('ui.link_type_youtube_video', locale: $loc) => self::optionsForType('youtube_video', $loc),
            __('ui.link_type_blog_category', locale: $loc) => self::optionsForType('blog_category', $loc),
            __('ui.link_type_blog_post', locale: $loc) => self::optionsForType('blog_post', $loc),
        ], static fn (array $group): bool => $group !== []);
    }
}
