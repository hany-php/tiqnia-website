<?php

declare(strict_types=1);

use App\Http\Controllers\HomeController;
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
};

Route::middleware(['setLocale:ar'])
    ->group(static fn () => $registerPublicRoutes('public.'));

Route::prefix('en')
    ->middleware(['setLocale:en'])
    ->group(static fn () => $registerPublicRoutes('public.en.'));
