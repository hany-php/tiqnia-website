<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Page;
use App\Services\PageViewDataResolver;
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
    ): View {
        $detected = App::currentLocale();
        $locale = in_array($detected, TiqniaConfig::locales(), true)
            ? $detected
            : TiqniaConfig::defaultLocale();

        $shell = $siteShellData->build($locale, $request->getPathInfo());

        if (Schema::hasTable('pages')) {
            $homePage = Page::query()->where('slug', 'home')->first();

            if ($homePage !== null) {
                $isPreviewRequested = $request->boolean('preview');
                $canPreview = $isPreviewRequested
                    && $request->user() !== null
                    && Gate::forUser($request->user())->allows('view', $homePage);

                if (! $homePage->is_published && ! $canPreview) {
                    abort(404);
                }

                return view('page', [
                    'shell' => $shell,
                    'page' => $pageViewDataResolver->resolve($homePage, $locale, $canPreview),
                ]);
            }
        }

        return view('home', [
            'shell' => $shell,
        ]);
    }
}
