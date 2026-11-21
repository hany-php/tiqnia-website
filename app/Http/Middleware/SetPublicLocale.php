<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\TiqniaConfig;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;
use Symfony\Component\HttpFoundation\Response;

final class SetPublicLocale
{
    public function handle(Request $request, Closure $next, string $locale = 'ar'): Response
    {
        $resolved = in_array($locale, TiqniaConfig::locales(), true)
            ? $locale
            : TiqniaConfig::defaultLocale();

        App::setLocale($resolved);
        LaravelLocalization::setLocale($resolved);

        return $next($request);
    }
}
