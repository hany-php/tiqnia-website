<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Page;
use App\Services\PageViewDataResolver;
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
        string $slug,
    ): View|RedirectResponse {
        $detected = App::currentLocale();
        $locale = in_array($detected, TiqniaConfig::locales(), true)
            ? $detected
            : TiqniaConfig::defaultLocale();

        if ($slug === 'home') {
            return redirect($locale === TiqniaConfig::defaultLocale() ? '/' : '/'.$locale, 301);
        }

        if (! Schema::hasTable('pages')) {
            abort(404);
        }

        $page = Page::query()->where('slug', $slug)->first();

        if ($page === null) {
            abort(404);
        }

        $isPreviewRequested = $request->boolean('preview');
        $canPreview = $isPreviewRequested
            && $request->user() !== null
            && Gate::forUser($request->user())->allows('view', $page);

        if (! $page->is_published && ! $canPreview) {
            abort(404);
        }

        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $pageViewModel = $pageViewDataResolver->resolve($page, $locale, $canPreview);

        return view('page', [
            'shell' => $shell,
            'page' => $pageViewModel,
        ]);
    }
}
