<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Page;
use App\Services\JsonLdBuilder;
use App\Services\PageViewDataResolver;
use App\Services\SeoMetaBuilder;
use App\Services\SiteShellData;
use App\Support\TiqniaConfig;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

final class HomeController extends Controller
{
    public function index(
        Request $request,
        SiteShellData $siteShellData,
        PageViewDataResolver $pageViewDataResolver,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
    ): View {
        $detected = App::currentLocale();
        $locale = in_array($detected, TiqniaConfig::locales(), true)
            ? $detected
            : TiqniaConfig::defaultLocale();

        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();
        $canonicalPath = $locale === 'en' ? '/en' : '/';

        if (! $request->boolean('preview')) {
            $cachedPage = $pageViewDataResolver->resolvePublishedHomepage($locale);

            if ($cachedPage !== null) {
                $seo = $seoMetaBuilder->build(
                    shell: $shell,
                    canonicalPath: $canonicalPath,
                    baseUrl: $origin,
                    seoTitle: $cachedPage->seoTitle,
                    pageTitle: $cachedPage->title,
                    description: $cachedPage->seoDescription,
                    jsonLdSchemas: $jsonLdBuilder->pageSchemas($cachedPage, $shell, $origin, $locale),
                );

                return view('page', [
                    'shell' => $shell,
                    'page' => $cachedPage,
                    'seo' => $seo,
                ]);
            }
        } elseif (Schema::hasTable('pages')) {
            $homePage = Page::resolveHomepage();

            if ($homePage !== null) {
                $canPreview = $request->user() !== null
                    && Gate::forUser($request->user())->allows('view', $homePage);

                if (! $homePage->is_published && ! $canPreview) {
                    abort(404);
                }

                $pageViewModel = $pageViewDataResolver->resolve($homePage, $locale, $canPreview);
                $seo = $seoMetaBuilder->build(
                    shell: $shell,
                    canonicalPath: $canonicalPath,
                    baseUrl: $origin,
                    seoTitle: $pageViewModel->seoTitle,
                    pageTitle: $pageViewModel->title,
                    description: $pageViewModel->seoDescription,
                    noIndex: $canPreview,
                    jsonLdSchemas: $jsonLdBuilder->pageSchemas($pageViewModel, $shell, $origin, $locale),
                );

                return view('page', [
                    'shell' => $shell,
                    'page' => $pageViewModel,
                    'seo' => $seo,
                ]);
            }
        }

        if (Schema::hasTable('pages')) {
            $homePage = Page::resolveHomepage();

            if ($homePage !== null && ! $homePage->is_published) {
                abort(404);
            }
        }

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $canonicalPath,
            baseUrl: $origin,
            jsonLdSchemas: [$jsonLdBuilder->localBusiness($shell, $origin, $locale)],
        );

        return view('home', [
            'shell' => $shell,
            'seo' => $seo,
        ]);
    }
}
