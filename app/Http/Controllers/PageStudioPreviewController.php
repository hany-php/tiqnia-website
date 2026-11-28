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
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

final class PageStudioPreviewController extends Controller
{
    public function show(
        Request $request,
        Page $page,
        SiteShellData $siteShellData,
        PageViewDataResolver $pageViewDataResolver,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
    ): View {
        $user = $request->user();

        if ($user === null || ! Gate::forUser($user)->allows('update', $page)) {
            abort(403);
        }

        $requestedLocale = (string) $request->query('locale', TiqniaConfig::defaultLocale());
        $locale = in_array($requestedLocale, TiqniaConfig::locales(), true)
            ? $requestedLocale
            : TiqniaConfig::defaultLocale();

        app()->setLocale($locale);

        $draftKey = self::draftCacheKey((int) $user->getAuthIdentifier(), (int) $page->getKey(), $locale);
        $draftSections = Cache::get($draftKey);

        $previewPage = $page->replicate();
        $previewPage->exists = true;
        $previewPage->id = $page->id;

        if (is_array($draftSections)) {
            $previewPage->setTranslation('sections', $locale, $draftSections);
        }

        $shell = $siteShellData->build($locale, $page->publicUrl($locale));
        $origin = $seoMetaBuilder->resolveOrigin();
        $pageViewModel = $pageViewDataResolver->resolve($previewPage, $locale, true);

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $page->publicUrl($locale),
            baseUrl: $origin,
            seoTitle: $pageViewModel->seoTitle,
            pageTitle: $pageViewModel->title,
            description: $pageViewModel->seoDescription,
            noIndex: true,
            jsonLdSchemas: $jsonLdBuilder->pageSchemas($pageViewModel, $shell, $origin, $locale),
        );

        return view('page', [
            'shell' => $shell,
            'page' => $pageViewModel,
            'seo' => $seo,
            'studioMode' => true,
        ]);
    }

    public static function draftCacheKey(int $userId, int $pageId, string $locale): string
    {
        return "tiqnia.studio_draft.{$userId}.{$pageId}.{$locale}";
    }
}
