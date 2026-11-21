<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\SiteShellData;
use App\Support\TiqniaConfig;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

final class HomeController extends Controller
{
    public function index(Request $request, SiteShellData $siteShellData): View
    {
        $detected = App::currentLocale();
        $locale = in_array($detected, TiqniaConfig::locales(), true)
            ? $detected
            : TiqniaConfig::defaultLocale();

        $shell = $siteShellData->build($locale, $request->getPathInfo());

        return view('home', [
            'shell' => $shell,
        ]);
    }
}
