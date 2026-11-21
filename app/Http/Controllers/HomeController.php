<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\TiqniaConfig;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\App;

final class HomeController extends Controller
{
    public function index(string $locale = 'ar'): View
    {
        $resolvedLocale = in_array($locale, TiqniaConfig::locales(), true)
            ? $locale
            : TiqniaConfig::defaultLocale();

        App::setLocale($resolvedLocale);

        $isRtl = $resolvedLocale === 'ar';

        return view('home', [
            'locale' => $resolvedLocale,
            'isRtl' => $isRtl,
            'switchUrl' => $isRtl ? route('public.home.en') : route('public.home.ar'),
            'domain' => TiqniaConfig::domain(),
        ]);
    }
}
