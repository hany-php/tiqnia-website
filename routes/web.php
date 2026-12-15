<?php

declare(strict_types=1);

use App\Http\Controllers\BlogController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OfflineController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PageStudioPreviewController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\PwaManifestController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\VideoController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Spatie\Honeypot\ProtectAgainstSpam;

Route::get('/admin/pages/{page}/studio-preview', [PageStudioPreviewController::class, 'show'])
    ->middleware(['web', 'auth'])
    ->name('admin.pages.studio-preview');

Route::get('/sitemap.xml', SitemapController::class)
    ->withoutMiddleware(['web'])
    ->name('seo.sitemap');
Route::get('/robots.txt', RobotsController::class)
    ->withoutMiddleware(['web'])
    ->name('seo.robots');
Route::get('/manifest.webmanifest', [PwaManifestController::class, 'show'])
    ->defaults('locale', 'ar')
    ->name('pwa.manifest');
Route::get('/en/manifest.webmanifest', [PwaManifestController::class, 'show'])
    ->defaults('locale', 'en')
    ->name('pwa.manifest.en');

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

    Route::get('/videos', [VideoController::class, 'index'])
        ->name($namePrefix.'videos.index');
    Route::get('/videos/playlists', [VideoController::class, 'playlists'])
        ->name($namePrefix.'videos.playlists');
    Route::get('/videos/playlists/{slug}', [VideoController::class, 'playlist'])
        ->where('slug', '^[a-z0-9-]+$')
        ->name($namePrefix.'videos.playlist');
    Route::get('/videos/channels/{slug}', [VideoController::class, 'channel'])
        ->where('slug', '^[a-z0-9-]+$')
        ->name($namePrefix.'videos.channel');
    Route::get('/videos/{slug}', [VideoController::class, 'show'])
        ->where('slug', '^[a-z0-9-]+$')
        ->name($namePrefix.'videos.show');

    Route::get('/blog', [BlogController::class, 'index'])
        ->name($namePrefix.'blog.index');
    Route::get('/blog/{slug}', [BlogController::class, 'show'])
        ->where('slug', '^[a-z0-9-]+$')
        ->name($namePrefix.'blog.show');

    Route::get('/contact', [ContactController::class, 'show'])
        ->name($namePrefix.'contact.show');
    Route::post('/contact', [ContactController::class, 'store'])
        ->middleware([ProtectAgainstSpam::class, 'throttle:inquiries'])
        ->name($namePrefix.'contact.store');

    Route::get('/shop', [ShopController::class, 'index'])
        ->name($namePrefix.'store.index');
    Route::get('/shop/{slug}', [ShopController::class, 'show'])
        ->where('slug', '^[a-z0-9-]+$')
        ->name($namePrefix.'store.show');

    Route::get('/cart', [CartController::class, 'index'])
        ->name($namePrefix.'store.cart');
    Route::post('/cart/add', [CartController::class, 'add'])
        ->name($namePrefix.'store.cart.add');
    Route::post('/cart/update', [CartController::class, 'update'])
        ->name($namePrefix.'store.cart.update');
    Route::post('/cart/remove', [CartController::class, 'remove'])
        ->name($namePrefix.'store.cart.remove');
    Route::post('/cart/clear', [CartController::class, 'clear'])
        ->name($namePrefix.'store.cart.clear');

    Route::get('/checkout', [CheckoutController::class, 'show'])
        ->name($namePrefix.'store.checkout');
    Route::post('/checkout', [CheckoutController::class, 'store'])
        ->middleware([ProtectAgainstSpam::class, 'throttle:store-checkout'])
        ->name($namePrefix.'store.checkout.store');

    Route::get('/order/{reference}', [OrderController::class, 'show'])
        ->where('reference', '^TQ-[A-Z0-9]{6}$')
        ->name($namePrefix.'store.order.show');
    Route::post('/order/{reference}/verify', [OrderController::class, 'verify'])
        ->where('reference', '^TQ-[A-Z0-9]{6}$')
        ->middleware(['throttle:store-checkout'])
        ->name($namePrefix.'store.order.verify');

    Route::get('/offline', OfflineController::class)
        ->name($namePrefix.'offline');

    Route::get('/{slug}', [PageController::class, 'show'])
        ->where('slug', '^(?!admin$|up$|livewire$|storage$|en$|ar$|shop$|cart$|checkout$|order$|offline$|videos$|blog$)[a-z0-9-]+$')
        ->name($namePrefix.'page');
};

Route::middleware(['setLocale:ar'])
    ->group(static fn () => $registerPublicRoutes('public.'));

Route::prefix('en')
    ->middleware(['setLocale:en'])
    ->group(static fn () => $registerPublicRoutes('public.en.'));
