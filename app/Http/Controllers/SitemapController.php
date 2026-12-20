<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductBundle;
use App\Models\Project;
use App\Models\Service;
use App\Models\YoutubeChannel;
use App\Models\YoutubePlaylist;
use App\Models\YoutubeVideo;
use App\Services\SeoMetaBuilder;
use App\Settings\BlogSettings;
use App\Settings\VideoSettings;
use App\Support\ContentCacheRegistry;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

final class SitemapController extends Controller
{
    public const CACHE_VERSION_KEY = ContentCacheRegistry::SITEMAP_VERSION_KEY;

    public function __invoke(Request $request, SeoMetaBuilder $seoMetaBuilder): Response
    {
        $origin = $seoMetaBuilder->resolveOrigin();
        $version = ContentCacheRegistry::sitemapVersion();
        $cacheKey = 'tiqnia.sitemap.xml.'.$version.'.'.md5($origin);

        /** @var string $xml */
        $xml = Cache::remember(
            $cacheKey,
            now()->addHours(6),
            fn (): string => $this->buildXml($origin),
        );

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function buildXml(string $origin): string
    {
        $sitemap = Sitemap::create();

        $addBilingual = static function (
            string $arPath,
            string $enPath,
            float $priority,
            string $frequency,
            ?DateTimeInterface $lastModified = null,
        ) use ($sitemap, $origin): void {
            $arUrl = $origin.$arPath;
            $enUrl = $origin.$enPath;

            foreach ([$arUrl, $enUrl] as $loc) {
                $tag = Url::create($loc)
                    ->setPriority($priority)
                    ->setChangeFrequency($frequency)
                    ->addAlternate($arUrl, 'ar')
                    ->addAlternate($enUrl, 'en')
                    ->addAlternate($arUrl, 'x-default');

                if ($lastModified !== null) {
                    $tag->setLastModificationDate($lastModified);
                }

                $sitemap->add($tag);
            }
        };

        $hasHomePage = false;

        if (Schema::hasTable('pages')) {
            $pages = Page::query()->published()->ordered()->get();
            $activeHomepage = Page::resolveHomepage();
            $homepageId = $activeHomepage?->getKey();

            foreach ($pages as $page) {
                if ($page->is_homepage || ($homepageId !== null && $page->getKey() === $homepageId)) {
                    $hasHomePage = true;
                    $addBilingual('/', '/en', 1.0, Url::CHANGE_FREQUENCY_DAILY, $page->updated_at);

                    continue;
                }

                $priority = $page->slug === 'privacy' ? 0.4 : 0.7;
                $frequency = $page->slug === 'privacy'
                    ? Url::CHANGE_FREQUENCY_MONTHLY
                    : Url::CHANGE_FREQUENCY_WEEKLY;

                $addBilingual(
                    $page->publicUrl('ar'),
                    $page->publicUrl('en'),
                    $priority,
                    $frequency,
                    $page->updated_at,
                );
            }
        }

        if (! $hasHomePage && ! Schema::hasTable('pages')) {
            $addBilingual('/', '/en', 1.0, Url::CHANGE_FREQUENCY_DAILY);
        }

        $addBilingual('/services', '/en/services', 0.9, Url::CHANGE_FREQUENCY_WEEKLY);

        if (Schema::hasTable('services')) {
            $services = Service::query()->published()->ordered()->get();

            foreach ($services as $service) {
                $addBilingual(
                    $service->publicUrl('ar'),
                    $service->publicUrl('en'),
                    0.9,
                    Url::CHANGE_FREQUENCY_WEEKLY,
                    $service->updated_at,
                );
            }
        }

        $addBilingual('/portfolio', '/en/portfolio', 0.8, Url::CHANGE_FREQUENCY_WEEKLY);

        if (Schema::hasTable('projects')) {
            $projects = Project::query()->published()->ordered()->get();

            foreach ($projects as $project) {
                $addBilingual(
                    $project->publicUrl('ar'),
                    $project->publicUrl('en'),
                    0.8,
                    Url::CHANGE_FREQUENCY_MONTHLY,
                    $project->updated_at,
                );
            }
        }

        $addBilingual('/shop', '/en/shop', 0.9, Url::CHANGE_FREQUENCY_DAILY);

        if (Schema::hasTable('products')) {
            $products = Product::query()->published()->ordered()->get();

            foreach ($products as $product) {
                $addBilingual(
                    $product->publicUrl('ar'),
                    $product->publicUrl('en'),
                    0.8,
                    Url::CHANGE_FREQUENCY_WEEKLY,
                    $product->updated_at,
                );
            }
        }

        if (Schema::hasTable('product_bundles')) {
            $bundles = ProductBundle::query()->published()->ordered()->get();
            if ($bundles->isNotEmpty()) {
                $addBilingual('/bundles', '/en/bundles', 0.8, Url::CHANGE_FREQUENCY_WEEKLY);

                foreach ($bundles as $bundle) {
                    $addBilingual(
                        $bundle->publicUrl('ar'),
                        $bundle->publicUrl('en'),
                        0.8,
                        Url::CHANGE_FREQUENCY_WEEKLY,
                        $bundle->updated_at,
                    );
                }
            }
        }

        $addBilingual('/videos', '/en/videos', 0.8, Url::CHANGE_FREQUENCY_WEEKLY);

        if (Schema::hasTable('youtube_channels')) {
            $channels = YoutubeChannel::query()->published()->ordered()->get();

            foreach ($channels as $channel) {
                $addBilingual(
                    $channel->publicUrl('ar'),
                    $channel->publicUrl('en'),
                    0.7,
                    Url::CHANGE_FREQUENCY_WEEKLY,
                    $channel->updated_at,
                );
            }
        }

        if (Schema::hasTable('youtube_playlists')) {
            $hideShortsForPlaylists = ! app(VideoSettings::class)->show_shorts;
            $playlists = YoutubePlaylist::query()
                ->published()
                ->whereHas('videos', static function ($query) use ($hideShortsForPlaylists): void {
                    $query->published()->excludingShorts($hideShortsForPlaylists);
                })
                ->ordered()
                ->get();

            if ($playlists->isNotEmpty()) {
                $addBilingual('/videos/playlists', '/en/videos/playlists', 0.7, Url::CHANGE_FREQUENCY_WEEKLY);

                foreach ($playlists as $playlist) {
                    $addBilingual(
                        $playlist->publicUrl('ar'),
                        $playlist->publicUrl('en'),
                        0.7,
                        Url::CHANGE_FREQUENCY_WEEKLY,
                        $playlist->updated_at,
                    );
                }
            }
        }

        if (Schema::hasTable('youtube_videos')) {
            $hideShorts = ! app(VideoSettings::class)->show_shorts;
            $videos = YoutubeVideo::query()
                ->published()
                ->excludingShorts($hideShorts)
                ->with('media')
                ->ordered()
                ->get();

            foreach ($videos as $video) {
                $arUrl = $origin.$video->publicUrl('ar');
                $enUrl = $origin.$video->publicUrl('en');
                $thumbPath = $video->thumbnailUrl('hero') ?? $video->thumbnailUrl('card') ?? SeoMetaBuilder::DEFAULT_OG_IMAGE_PATH;
                $thumbLoc = str_starts_with($thumbPath, 'http') ? $thumbPath : $origin.'/'.ltrim($thumbPath, '/');

                foreach (['ar' => $arUrl, 'en' => $enUrl] as $loc => $pageLoc) {
                    $videoTitle = $video->localizedTitle($loc);
                    $videoDesc = trim((string) $video->getTranslation('description', $loc, true));
                    $tag = Url::create($pageLoc)
                        ->setPriority(0.8)
                        ->setChangeFrequency(Url::CHANGE_FREQUENCY_MONTHLY)
                        ->addAlternate($arUrl, 'ar')
                        ->addAlternate($enUrl, 'en')
                        ->addAlternate($arUrl, 'x-default')
                        ->addVideo(
                            $thumbLoc,
                            $videoTitle,
                            $videoDesc !== '' ? $videoDesc : $videoTitle,
                            playerLoc: $video->youtubeEmbedUrl(),
                        );

                    if ($video->updated_at !== null) {
                        $tag->setLastModificationDate($video->updated_at);
                    }

                    $sitemap->add($tag);
                }
            }
        }

        if (Schema::hasTable('blog_posts') && app(BlogSettings::class)->enabled) {
            $addBilingual('/blog', '/en/blog', 0.8, Url::CHANGE_FREQUENCY_WEEKLY);

            $posts = BlogPost::query()
                ->published()
                ->ordered()
                ->get();

            foreach ($posts as $post) {
                $addBilingual(
                    $post->publicUrl('ar'),
                    $post->publicUrl('en'),
                    0.8,
                    Url::CHANGE_FREQUENCY_MONTHLY,
                    $post->updated_at,
                );
            }
        }

        $addBilingual('/contact', '/en/contact', 0.8, Url::CHANGE_FREQUENCY_MONTHLY);

        return $sitemap->render();
    }
}
