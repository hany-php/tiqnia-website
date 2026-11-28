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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

final class PageController extends Controller
{
    public function show(
        Request $request,
        SiteShellData $siteShellData,
        PageViewDataResolver $pageViewDataResolver,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        string $slug,
    ): View|RedirectResponse {
        $detected = App::currentLocale();
        $locale = in_array($detected, TiqniaConfig::locales(), true)
            ? $detected
            : TiqniaConfig::defaultLocale();

        if (! $request->boolean('preview')) {
            $activeHomepageSlug = $pageViewDataResolver->resolveHomepageSlug();

            if ($activeHomepageSlug !== null && $activeHomepageSlug === $slug) {
                return redirect($locale === TiqniaConfig::defaultLocale() ? '/' : '/'.$locale, 301);
            }
        }

        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();

        if (! $request->boolean('preview')) {
            $pageViewModel = $pageViewDataResolver->resolvePublishedBySlug($slug, $locale);

            if ($pageViewModel === null) {
                abort(404);
            }

            $canonicalPath = ($locale === 'en' ? '/en' : '').'/'.ltrim($slug, '/');
            $seo = $seoMetaBuilder->build(
                shell: $shell,
                canonicalPath: $canonicalPath,
                baseUrl: $origin,
                seoTitle: $pageViewModel->seoTitle,
                pageTitle: $pageViewModel->title,
                description: $pageViewModel->seoDescription,
                jsonLdSchemas: $jsonLdBuilder->pageSchemas($pageViewModel, $shell, $origin, $locale),
            );

            return view('page', [
                'shell' => $shell,
                'page' => $pageViewModel,
                'seo' => $seo,
            ]);
        }

        if (! Schema::hasTable('pages')) {
            abort(404);
        }

        $page = Page::query()->where('slug', $slug)->first();

        if ($page === null) {
            abort(404);
        }

        $canPreview = $request->user() !== null
            && Gate::forUser($request->user())->allows('view', $page);

        if (! $page->is_published && ! $canPreview) {
            abort(404);
        }

        $pageViewModel = $pageViewDataResolver->resolve($page, $locale, $canPreview);
        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $page->publicUrl($locale),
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
