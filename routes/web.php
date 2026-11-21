<?php

declare(strict_types=1);

use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\ServiceController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

// Redirect explicit /ar prefix to canonical root (default locale is hidden in URL)
Route::get('/ar/{any?}', static function (?string $any = null): RedirectResponse {
    $target = '/'.ltrim((string) $any, '/');

    return redirect($target, 302);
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

    Route::get('/contact', static function () use ($namePrefix): RedirectResponse {
        return redirect($namePrefix === 'public.en.' ? '/en/#contact' : '/#contact', 302);
    })->name($namePrefix.'contact');

    Route::get('/{slug}', [PageController::class, 'show'])
        ->where('slug', '^(?!admin$|up$|livewire$|storage$|en$|ar$)[a-z0-9-]+$')
        ->name($namePrefix.'page');
};

Route::middleware(['setLocale:ar'])
    ->group(static fn () => $registerPublicRoutes('public.'));

Route::prefix('en')
    ->middleware(['setLocale:en'])
    ->group(static fn () => $registerPublicRoutes('public.en.'));
