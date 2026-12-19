<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AdminPermission;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use App\Models\YoutubePlaylist;
use App\Models\YoutubeVideo;
use App\Services\Blog\BlogPublicCatalog;
use App\Services\JsonLdBuilder;
use App\Services\MaterialSymbolCatalog;
use App\Services\ProductPresenter;
use App\Services\SeoMetaBuilder;
use App\Services\SiteShellData;
use App\Services\WhatsAppLinkBuilder;
use App\Services\Youtube\YoutubePublicCatalog;
use App\Settings\BlogSettings;
use App\Settings\StoreSettings;
use App\Settings\VideoSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class BlogController extends Controller
{
    public function index(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        BlogPublicCatalog $catalog,
        BlogSettings $blogSettings,
    ): View {
        if (! $blogSettings->enabled) {
            abort(404);
        }

        $locale = $this->resolveLocale();
        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();

        $activeCategorySlug = '';
        $rawCategory = $request->query('category');
        if (is_string($rawCategory)) {
            $trimmed = strtolower(trim($rawCategory));
            if (preg_match('/^[a-z0-9-]+$/', $trimmed) === 1) {
                $activeCategorySlug = $trimmed;
            }
        }

        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';

        $categories = BlogCategory::query()
            ->active()
            ->ordered()
            ->withCount(['posts as published_posts_count' => static function (Builder $query): void {
                $query->where('is_published', true)
                    ->where(static function (Builder $nested): void {
                        $nested->whereNull('published_at')
                            ->orWhere('published_at', '<=', now());
                    });
            }])
            ->get()
            ->filter(static fn (BlogCategory $cat): bool => (int) $cat->getAttribute('published_posts_count') > 0)
            ->map(static fn (BlogCategory $cat): array => $catalog->categoryDto($cat, $locale))
            ->values()
            ->all();

        $paginator = BlogPost::query()
            ->published()
            ->with(['media', 'category', 'author'])
            ->when($activeCategorySlug !== '', static function (Builder $query) use ($activeCategorySlug): void {
                $query->whereHas('category', static fn (Builder $q): Builder => $q->where('slug', $activeCategorySlug));
            })
            ->when($search !== '', static function (Builder $query) use ($search): void {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%';
                $query->where(static function (Builder $nested) use ($like): void {
                    $nested->where('title', 'like', $like)
                        ->orWhere('excerpt', 'like', $like)
                        ->orWhere('tags', 'like', $like);
                });
            })
            ->orderByDesc('is_featured')
            ->ordered()
            ->paginate($blogSettings->resolvedPerPage())
            ->withQueryString();

        $posts = [];
        $listItems = [];
        foreach ($paginator->items() as $post) {
            $dto = $catalog->postDto($post, $locale, false);
            $posts[] = $dto;
            $listItems[] = ['name' => $dto['title'], 'url' => $origin.$dto['url']];
        }

        $blogPath = $locale === 'en' ? '/en/blog' : '/blog';
        $homeUrl = $origin.($locale === 'en' ? '/en' : '/');
        $seoTitle = $blogSettings->localizedValue($blogSettings->index_seo_title, $locale);
        $seoDesc = $blogSettings->localizedValue($blogSettings->index_seo_description, $locale);
        $pageHeading = (string) __('ui.blog_page_title', locale: $locale);

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $blogPath,
            baseUrl: $origin,
            seoTitle: $seoTitle !== '' ? $seoTitle : null,
            pageTitle: $pageHeading,
            description: $seoDesc !== '' ? $seoDesc : (string) __('ui.blog_page_subtitle', locale: $locale),
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
                $jsonLdBuilder->breadcrumbList([
                    ['name' => (string) __('ui.breadcrumb_home', locale: $locale), 'url' => $homeUrl],
                    ['name' => $pageHeading, 'url' => $origin.$blogPath],
                ]),
                $jsonLdBuilder->videoCollectionPage(
                    $pageHeading,
                    $seoDesc,
                    $origin.$blogPath,
                    $listItems,
                ),
            ],
        );

        $usedIcons = array_merge(
            ['article', 'calendar_today', 'schedule', 'search', 'arrow_forward'],
            array_map(static fn (array $category): string => $category['icon'], $categories),
        );

        return view('blog.index', [
            'shell' => $shell,
            'seo' => $seo,
            'locale' => $locale,
            'baseBlogUrl' => $blogPath,
            'categories' => $categories,
            'posts' => $posts,
            'paginator' => $paginator,
            'activeCategorySlug' => $activeCategorySlug,
            'search' => $search,
            'showReadingTime' => $blogSettings->show_reading_time,
            'loadMaterialSymbolsFont' => MaterialSymbolCatalog::needsFontForIcons($usedIcons),
        ]);
    }

    public function show(
        string $slug,
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        BlogPublicCatalog $catalog,
        YoutubePublicCatalog $youtubeCatalog,
        BlogSettings $blogSettings,
        StoreSettings $storeSettings,
        VideoSettings $videoSettings,
        WhatsAppLinkBuilder $whatsapp,
        ProductPresenter $productPresenter,
    ): View {
        $user = auth()->user();
        $canPreview = $request->boolean('preview')
            && $user instanceof User
            && $user->hasPermission(AdminPermission::BlogPostsView);

        if (! $blogSettings->enabled && ! $canPreview) {
            abort(404);
        }

        $locale = $this->resolveLocale();
        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();

        $query = BlogPost::query()
            ->with([
                'media',
                'category',
                'author',
                'featuredVideo.media',
                'featuredVideo.channel.media',
                'featuredPlaylist.media',
                'products' => static fn ($q) => $q->published()->with(['media', 'category.media']),
                'services' => static fn ($q) => $q->published()->ordered(),
            ])
            ->where('slug', $slug);

        if (! $canPreview) {
            $query->published();
        }

        $post = $query->firstOrFail();
        $postDto = $catalog->postDto($post, $locale, true);

        // Related published store products (never exposes hidden/draft products or admin costs)
        $relatedProducts = $post->products
            ->map(static fn (Product $product): array => $productPresenter->publicDto(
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
            ))
            ->values()
            ->all();

        // Related published services
        $relatedServices = $post->services
            ->map(static fn (Service $service): array => [
                'title' => (string) $service->getTranslation('title', $locale, true),
                'summary' => (string) $service->getTranslation('short_description', $locale, true),
                'icon' => trim($service->icon) !== '' ? trim($service->icon) : 'build',
                'url' => $service->publicUrl($locale),
            ])
            ->values()
            ->all();

        // Featured YouTube video (only if published and visible under show_shorts)
        $hideShorts = ! $videoSettings->show_shorts;
        $featuredVideo = null;
        if ($post->featuredVideo instanceof YoutubeVideo
            && $post->featuredVideo->is_published
            && (! $hideShorts || ! $post->featuredVideo->is_short)
            && ($post->featuredVideo->channel === null || $post->featuredVideo->channel->is_published)
        ) {
            $featuredVideo = $youtubeCatalog->videoDto($post->featuredVideo, $locale);
        }

        // Featured YouTube playlist (only if published and has >= 1 visible video)
        $featuredPlaylist = null;
        if ($post->featuredPlaylist instanceof YoutubePlaylist && $post->featuredPlaylist->is_published) {
            $playlistVideos = $post->featuredPlaylist->videos()
                ->published()
                ->excludingShorts($hideShorts)
                ->with('media')
                ->get();

            if ($playlistVideos->isNotEmpty()) {
                $firstVideo = $playlistVideos->first();
                $totalDur = (int) $playlistVideos->sum(static fn (YoutubeVideo $v): int => (int) ($v->duration_seconds ?? 0));
                $featuredPlaylist = $youtubeCatalog->playlistDto(
                    $post->featuredPlaylist,
                    $locale,
                    $playlistVideos->count(),
                    $firstVideo->thumbnailUrl('card'),
                    $totalDur,
                );
            }
        }

        // Related blog posts
        $relatedPosts = BlogPost::query()
            ->published()
            ->with(['media', 'category', 'author'])
            ->where('id', '!=', $post->id)
            ->orderByRaw('CASE WHEN blog_category_id = ? THEN 0 ELSE 1 END', [$post->blog_category_id])
            ->ordered()
            ->limit(3)
            ->get()
            ->map(static fn (BlogPost $item): array => $catalog->postDto($item, $locale, false))
            ->values()
            ->all();

        $blogIndexPath = $locale === 'en' ? '/en/blog' : '/blog';
        $postPath = $post->publicUrl($locale);
        $homeUrl = $origin.($locale === 'en' ? '/en' : '/');

        $breadcrumbs = [
            ['name' => (string) __('ui.breadcrumb_home', locale: $locale), 'url' => $homeUrl],
            ['name' => (string) __('ui.blog_page_title', locale: $locale), 'url' => $origin.$blogIndexPath],
        ];
        if ($postDto['categoryName'] !== '') {
            $breadcrumbs[] = ['name' => $postDto['categoryName'], 'url' => $origin.$postDto['categoryUrl']];
        }
        $breadcrumbs[] = ['name' => $postDto['title'], 'url' => $origin.$postPath];

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $postPath,
            baseUrl: $origin,
            seoTitle: $postDto['seoTitle'] !== '' ? $postDto['seoTitle'] : null,
            pageTitle: $postDto['title'],
            description: $postDto['seoDescription'],
            ogImagePath: $postDto['coverHeroUrl'],
            ogImageAlt: $postDto['title'],
            ogType: 'article',
            noIndex: $canPreview && ! $post->is_published,
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
                $jsonLdBuilder->breadcrumbList($breadcrumbs),
                $jsonLdBuilder->blogArticle($postDto, $shell, $origin, $locale),
            ],
        );

        $usedIcons = array_merge(
            ['article', 'person', 'calendar_today', 'schedule', 'arrow_forward', 'chat'],
            array_map(static fn (array $service): string => $service['icon'], $relatedServices),
        );

        return view('blog.show', [
            'shell' => $shell,
            'seo' => $seo,
            'locale' => $locale,
            'baseBlogUrl' => $blogIndexPath,
            'post' => $postDto,
            'showToc' => $blogSettings->show_toc && count($postDto['toc']) > 1,
            'showReadingTime' => $blogSettings->show_reading_time,
            'relatedProducts' => $relatedProducts,
            'relatedServices' => $relatedServices,
            'featuredVideo' => $featuredVideo,
            'featuredPlaylist' => $featuredPlaylist,
            'relatedPosts' => $relatedPosts,
            'isPreview' => $canPreview && (! $post->is_published || ($post->published_at !== null && $post->published_at->isFuture())),
            'loadMaterialSymbolsFont' => MaterialSymbolCatalog::needsFontForIcons($usedIcons),
        ]);
    }
}
