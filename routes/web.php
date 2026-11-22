<?php

declare(strict_types=1);

use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SitemapController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Spatie\Honeypot\ProtectAgainstSpam;

Route::get('/sitemap.xml', SitemapController::class)->name('seo.sitemap');
Route::get('/robots.txt', RobotsController::class)->name('seo.robots');

// Permanent 301 redirects for legacy static HTML routes
$legacyRedirects = [
    '/index.html' => '/',
    '/about.html' => '/about',
    '/services.html' => '/services',
    '/portfolio.html' => '/portfolio',
    '/contact.html' => '/contact',
];

foreach ($legacyRedirects as $legacyPath => $destination) {
    Route::get($legacyPath, static fn (): RedirectResponse => redirect($destination, 301));
    Route::get('/en'.$legacyPath, static fn (): RedirectResponse => redirect(
        $destination === '/' ? '/en' : '/en'.$destination,
        301,
    ));
}

// Redirect explicit /ar prefix to canonical root (default locale is hidden in URL)
Route::get('/ar/{any?}', static function (?string $any = null): RedirectResponse {
    $target = '/'.ltrim((string) $any, '/');

    return redirect($target, 301);
})->where('any', '.*')->name('public.ar.redirect');

$registerPublicRoutes = static function (string $namePrefix): void {
    Route::get('/', [HomeController::class, 'index'])
        ->name($namePrefix.'home');

    Route::get('/services', [ServiceController::class, 'index'])
        ->name($namePrefix.'services.index');
    Route::get('/services/{slug}', [ServiceController::class, 'show'])
        ->where('slug', '^[a-z0-9-]+$')
        ->name($namePrefix.'services.show');

    Route::get('/portfolio', [PortfolioController::class, 'index'])
        ->name($namePrefix.'portfolio.index');
    Route::get('/portfolio/{slug}', [PortfolioController::class, 'show'])
        ->where('slug', '^[a-z0-9-]+$')
        ->name($namePrefix.'portfolio.show');

    Route::get('/contact', [ContactController::class, 'show'])
        ->name($namePrefix.'contact.show');
    Route::post('/contact', [ContactController::class, 'store'])
        ->middleware([ProtectAgainstSpam::class, 'throttle:inquiries'])
        ->name($namePrefix.'contact.store');

    Route::get('/{slug}', [PageController::class, 'show'])
        ->where('slug', '^(?!admin$|up$|livewire$|storage$|en$|ar$)[a-z0-9-]+$')
        ->name($namePrefix.'page');
};

Route::middleware(['setLocale:ar'])
    ->group(static fn () => $registerPublicRoutes('public.'));

Route::prefix('en')
    ->middleware(['setLocale:en'])
    ->group(static fn () => $registerPublicRoutes('public.en.'));
