<?php

declare(strict_types=1);

namespace App\Services\PageBlocks;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Product;
use App\Models\ProductBundle;
use App\Models\ProductCategory;
use App\Models\YoutubeChannel;
use App\Models\YoutubePlaylist;
use App\Models\YoutubeVideo;
use App\Services\Blog\BlogPublicCatalog;
use App\Services\ProductPresenter;
use App\Services\SeoMetaBuilder;
use App\Services\WhatsAppLinkBuilder;
use App\Services\Youtube\YoutubePublicCatalog;
use App\Settings\BlogSettings;
use App\Settings\StoreSettings;
use App\Settings\VideoSettings;
use Illuminate\Support\Facades\Schema;

/**
 * Resolves Store Products, Quick Buy Product, YouTube Videos, and Blog Posts sections
 * for PageBuilder / Visual Page Studio views cleanly without overloading PageViewDataResolver.
 */
final class CatalogAndMediaBlockResolver
{
    public function __construct(
        private readonly BlockValueSanitizer $sanitizer,
        private readonly ProductPresenter $productPresenter,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function resolveStoreProductsBlock(array $data, string $locale): array
    {
        $displayMode = $this->sanitizer->allowlistedOption($data['display_mode'] ?? null, ['all', 'featured', 'category', 'selected_ids'], 'featured');
        $limit = max(1, min(12, (int) ($data['limit'] ?? 6)));
        $columns = in_array((int) ($data['columns'] ?? 3), [2, 3, 4], true) ? (int) ($data['columns'] ?? 3) : 3;
        $categoryId = is_numeric($data['category_id'] ?? null) ? (int) $data['category_id'] : null;
        $selectedProductIds = $this->sanitizer->extractIntIds($data['product_ids'] ?? []);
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
                fn (Product $product): array => $this->productPresenter->publicDto(
                    $product,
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
            'heading' => $this->sanitizer->str($data['heading'] ?? null),
            'subheading' => $this->sanitizer->str($data['subheading'] ?? null),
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
     * @return array<string, mixed>|null
     */
    public function resolveQuickBuyProduct(array $data, string $locale): ?array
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
            'product' => $this->productPresenter->publicDto(
                $product,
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
     * @return array<string, mixed>
     */
    public function resolveYoutubeVideosBlock(array $data, string $locale): array
    {
        $displayMode = $this->sanitizer->allowlistedOption(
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
        $layoutStyle = $this->sanitizer->allowlistedOption($data['layout_style'] ?? null, ['grid', 'featured_list'], 'grid');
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
                $selectedVideoIds = $this->sanitizer->extractIntIds($data['video_ids'] ?? []);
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
                $selectedChannelIds = $this->sanitizer->extractIntIds($data['channel_ids'] ?? []);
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
                $selectedPlaylistIds = $this->sanitizer->extractIntIds($data['playlist_ids'] ?? []);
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
            'heading' => $this->sanitizer->str($data['heading'] ?? null),
            'subheading' => $this->sanitizer->str($data['subheading'] ?? null),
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
    public function resolveBlogPostsBlock(array $data, string $locale): array
    {
        $displayMode = $this->sanitizer->allowlistedOption(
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
                    $selectedIds = $this->sanitizer->extractIntIds($data['post_ids'] ?? []);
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
            'heading' => $this->sanitizer->str($data['heading'] ?? null),
            'subheading' => $this->sanitizer->str($data['subheading'] ?? null),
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
    public function resolveProductBundlesBlock(array $data, string $locale): array
    {
        $displayMode = $this->sanitizer->allowlistedOption(
            $data['display_mode'] ?? null,
            ['all', 'featured', 'selected_bundles'],
            'all',
        );
        $columns = in_array((int) ($data['columns'] ?? 3), [2, 3], true) ? (int) ($data['columns'] ?? 3) : 3;
        $limit = max(1, min(12, (int) ($data['limit'] ?? 3)));
        $showViewAll = (bool) ($data['show_view_all'] ?? true);
        $bundles = [];

        if (Schema::hasTable('product_bundles')) {
            if ($displayMode === 'selected_bundles') {
                $selectedIds = $this->sanitizer->extractIntIds($data['bundle_ids'] ?? []);
                if ($selectedIds !== []) {
                    $models = ProductBundle::query()
                        ->published()
                        ->with(['media', 'items.product.media'])
                        ->whereIn('id', $selectedIds)
                        ->get()
                        ->sortBy(static fn (ProductBundle $b): int => (int) array_search($b->id, $selectedIds, true))
                        ->values();
                } else {
                    $models = collect();
                }
            } else {
                $query = ProductBundle::query()
                    ->published()
                    ->with(['media', 'items.product.media']);

                if ($displayMode === 'featured') {
                    $query->where('is_featured', true);
                }

                $models = $query
                    ->orderByDesc('is_featured')
                    ->ordered()
                    ->limit($limit)
                    ->get()
                    ->values();
            }

            $bundles = $models
                ->map(static fn (ProductBundle $bundle): array => [
                    'id' => $bundle->id,
                    'name' => (string) $bundle->getTranslation('name', $locale, true),
                    'url' => $bundle->publicUrl($locale),
                    'cardImages' => $bundle->cardImages($locale, 4),
                    'itemsCount' => $bundle->items->count(),
                    'effectiveStock' => $bundle->effectiveStock(),
                    'savingsAmount' => $bundle->savingsAmount(),
                    'savingsPercent' => $bundle->savingsPercent(),
                    'formattedBundlePrice' => $bundle->formattedBundlePrice($locale),
                    'formattedComponentsTotal' => $bundle->formattedComponentsTotal($locale),
                ])
                ->all();
        }

        return [
            'heading' => $this->sanitizer->str($data['heading'] ?? null),
            'subheading' => $this->sanitizer->str($data['subheading'] ?? null),
            'columns' => $columns,
            'show_view_all' => $showViewAll,
            'bundles_url' => $locale === 'en' ? '/en/bundles' : '/bundles',
            'bundles' => $bundles,
            'locale' => $locale,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function resolveWarrantyLookupBlock(array $data, string $locale): array
    {
        return [
            'heading' => $this->sanitizer->str($data['heading'] ?? null) ?: __('ui.warranty_page_title', locale: $locale),
            'subheading' => $this->sanitizer->str($data['subheading'] ?? null) ?: __('ui.warranty_page_subtitle', locale: $locale),
            'action' => url($locale === 'en' ? '/en/warranty' : '/warranty'),
            'locale' => $locale,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function resolveOrderTrackingBlock(array $data, string $locale): array
    {
        return [
            'heading' => $this->sanitizer->str($data['heading'] ?? null) ?: __('ui.track_order_page_title', locale: $locale),
            'subheading' => $this->sanitizer->str($data['subheading'] ?? null) ?: __('ui.track_order_page_subtitle', locale: $locale),
            'action' => url($locale === 'en' ? '/en/track-order' : '/track-order'),
            'locale' => $locale,
        ];
    }
}
