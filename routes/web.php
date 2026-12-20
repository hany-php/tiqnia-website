<?php

declare(strict_types=1);

use App\Http\Controllers\AbandonedCartController;
use App\Http\Controllers\AdminOrderInvoiceController;
use App\Http\Controllers\AdminOrderWaybillController;
use App\Http\Controllers\AnalyticsEventController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\BundleController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CustomerAccountController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OfflineController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderTrackingController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PageStudioPreviewController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\ProductReviewController;
use App\Http\Controllers\PwaManifestController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StockAlertController;
use App\Http\Controllers\VideoController;
use App\Http\Controllers\WarrantyController;
use App\Http\Controllers\WishlistController;
use App\Http\Middleware\EnsureCustomerAccountsEnabled;
use App\Http\Middleware\EnsureCustomerAuthenticated;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Spatie\Honeypot\ProtectAgainstSpam;

Route::get('/admin/pages/{page}/studio-preview', [PageStudioPreviewController::class, 'show'])
    ->middleware(['web', 'auth'])
    ->name('admin.pages.studio-preview');
Route::get('/admin/orders/{order}/invoice', AdminOrderInvoiceController::class)
    ->middleware(['web', 'auth'])
    ->name('admin.orders.invoice');
Route::get('/admin/orders/{order}/waybill', AdminOrderWaybillController::class)
    ->middleware(['web', 'auth'])
    ->name('admin.orders.waybill');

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

Route::post('/analytics/event', [AnalyticsEventController::class, 'store'])
    ->withoutMiddleware(['web'])
    ->middleware(['throttle:analytics-events'])
    ->name('public.analytics.event');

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
    Route::post('/shop/{slug}/reviews', [ProductReviewController::class, 'store'])
        ->where('slug', '^[a-z0-9-]+$')
        ->middleware([ProtectAgainstSpam::class, 'throttle:product-reviews'])
        ->name($namePrefix.'store.reviews.store');

    Route::get('/bundles', [BundleController::class, 'index'])
        ->name($namePrefix.'store.bundles.index');
    Route::get('/bundles/{slug}', [BundleController::class, 'show'])
        ->where('slug', '^[a-z0-9-]+$')
        ->name($namePrefix.'store.bundles.show');
    Route::post('/bundles/{slug}/add-to-cart', [BundleController::class, 'addToCart'])
        ->where('slug', '^[a-z0-9-]+$')
        ->name($namePrefix.'store.bundles.add_to_cart');
    Route::post('/cart/bundle/update', [BundleController::class, 'updateCart'])
        ->name($namePrefix.'store.cart.bundle.update');
    Route::post('/cart/bundle/remove', [BundleController::class, 'removeFromCart'])
        ->name($namePrefix.'store.cart.bundle.remove');

    Route::get('/wishlist', [WishlistController::class, 'index'])
        ->name($namePrefix.'store.wishlist');
    Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])
        ->name($namePrefix.'store.wishlist.toggle');

    Route::get('/compare', [CompareController::class, 'index'])
        ->name($namePrefix.'store.compare');
    Route::post('/compare/toggle', [CompareController::class, 'toggle'])
        ->name($namePrefix.'store.compare.toggle');
    Route::post('/compare/clear', [CompareController::class, 'clear'])
        ->name($namePrefix.'store.compare.clear');

    Route::get('/warranty', [WarrantyController::class, 'index'])
        ->name($namePrefix.'store.warranty');
    Route::post('/warranty', [WarrantyController::class, 'lookup'])
        ->middleware([ProtectAgainstSpam::class, 'throttle:warranty-lookup'])
        ->name($namePrefix.'store.warranty.lookup');

    Route::get('/track-order', [OrderTrackingController::class, 'index'])
        ->name($namePrefix.'store.track_order');
    Route::post('/track-order', [OrderTrackingController::class, 'lookup'])
        ->middleware([ProtectAgainstSpam::class, 'throttle:track-order'])
        ->name($namePrefix.'store.track_order.lookup');

    Route::post('/stock-alerts', [StockAlertController::class, 'store'])
        ->middleware([ProtectAgainstSpam::class, 'throttle:stock-alerts'])
        ->name($namePrefix.'store.stock_alerts.store');
    Route::get('/stock-alerts/unsubscribe/{token}', [StockAlertController::class, 'unsubscribe'])
        ->where('token', '^[A-Za-z0-9]{16,64}$')
        ->name($namePrefix.'store.stock_alerts.unsubscribe');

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
    Route::post('/cart/coupon', [CartController::class, 'applyCoupon'])
        ->middleware(['throttle:coupon-apply'])
        ->name($namePrefix.'store.cart.coupon.apply');
    Route::post('/cart/coupon/remove', [CartController::class, 'removeCoupon'])
        ->name($namePrefix.'store.cart.coupon.remove');

    Route::get('/checkout', [CheckoutController::class, 'show'])
        ->name($namePrefix.'store.checkout');
    Route::post('/checkout', [CheckoutController::class, 'store'])
        ->middleware([ProtectAgainstSpam::class, 'throttle:store-checkout'])
        ->name($namePrefix.'store.checkout.store');
    Route::post('/checkout/remind', [AbandonedCartController::class, 'store'])
        ->middleware([ProtectAgainstSpam::class, 'throttle:stock-alerts'])
        ->name($namePrefix.'store.checkout.remind');

    Route::get('/order/{reference}', [OrderController::class, 'show'])
        ->where('reference', '^TQ-[A-Z0-9]{6}$')
        ->name($namePrefix.'store.order.show');
    Route::get('/order/{reference}/invoice', [OrderController::class, 'invoice'])
        ->where('reference', '^TQ-[A-Z0-9]{6}$')
        ->name($namePrefix.'store.order.invoice');
    Route::post('/order/{reference}/verify', [OrderController::class, 'verify'])
        ->where('reference', '^TQ-[A-Z0-9]{6}$')
        ->middleware(['throttle:store-checkout'])
        ->name($namePrefix.'store.order.verify');

    Route::middleware([EnsureCustomerAccountsEnabled::class])
        ->prefix('account')
        ->group(static function () use ($namePrefix): void {
            Route::get('/login', [CustomerAuthController::class, 'showLogin'])
                ->name($namePrefix.'account.login');
            Route::post('/login', [CustomerAuthController::class, 'login'])
                ->middleware([ProtectAgainstSpam::class, 'throttle:customer-auth'])
                ->name($namePrefix.'account.login.store');

            Route::get('/register', [CustomerAuthController::class, 'showRegister'])
                ->name($namePrefix.'account.register');
            Route::post('/register', [CustomerAuthController::class, 'register'])
                ->middleware([ProtectAgainstSpam::class, 'throttle:customer-auth'])
                ->name($namePrefix.'account.register.store');

            Route::get('/forgot-password', [CustomerAuthController::class, 'showForgotPassword'])
                ->name($namePrefix.'account.password.request');
            Route::post('/forgot-password', [CustomerAuthController::class, 'sendResetLink'])
                ->middleware([ProtectAgainstSpam::class, 'throttle:customer-auth'])
                ->name($namePrefix.'account.password.email');

            Route::get('/reset-password/{token}', [CustomerAuthController::class, 'showResetPassword'])
                ->name($namePrefix.'account.password.reset');
            Route::post('/reset-password', [CustomerAuthController::class, 'resetPassword'])
                ->middleware(['throttle:customer-auth'])
                ->name($namePrefix.'account.password.update');

            Route::middleware([EnsureCustomerAuthenticated::class])
                ->group(static function () use ($namePrefix): void {
                    Route::get('/', [CustomerAccountController::class, 'dashboard'])
                        ->name($namePrefix.'account.dashboard');
                    Route::post('/logout', [CustomerAuthController::class, 'logout'])
                        ->name($namePrefix.'account.logout');

                    Route::get('/orders', [CustomerAccountController::class, 'orders'])
                        ->name($namePrefix.'account.orders');
                    Route::get('/wishlist', [CustomerAccountController::class, 'wishlist'])
                        ->name($namePrefix.'account.wishlist');
                    Route::get('/orders/{reference}', [CustomerAccountController::class, 'showOrder'])
                        ->where('reference', '^TQ-[A-Z0-9]{6}$')
                        ->name($namePrefix.'account.orders.show');
                    Route::get('/orders/{reference}/invoice', [CustomerAccountController::class, 'invoice'])
                        ->where('reference', '^TQ-[A-Z0-9]{6}$')
                        ->name($namePrefix.'account.orders.invoice');
                    Route::post('/orders/{reference}/reorder', [CustomerAccountController::class, 'reorder'])
                        ->where('reference', '^TQ-[A-Z0-9]{6}$')
                        ->name($namePrefix.'account.orders.reorder');
                    Route::post('/orders/{reference}/cancel', [CustomerAccountController::class, 'cancelOrder'])
                        ->where('reference', '^TQ-[A-Z0-9]{6}$')
                        ->name($namePrefix.'account.orders.cancel');
                    Route::post('/orders/{reference}/returns', [CustomerAccountController::class, 'requestReturn'])
                        ->where('reference', '^TQ-[A-Z0-9]{6}$')
                        ->name($namePrefix.'account.orders.returns.store');
                    Route::post('/orders/{reference}/archive', [CustomerAccountController::class, 'archiveOrder'])
                        ->where('reference', '^TQ-[A-Z0-9]{6}$')
                        ->name($namePrefix.'account.orders.archive');
                    Route::post('/orders/{reference}/unarchive', [CustomerAccountController::class, 'unarchiveOrder'])
                        ->where('reference', '^TQ-[A-Z0-9]{6}$')
                        ->name($namePrefix.'account.orders.unarchive');

                    Route::get('/addresses', [CustomerAccountController::class, 'addresses'])
                        ->name($namePrefix.'account.addresses');
                    Route::post('/addresses', [CustomerAccountController::class, 'storeAddress'])
                        ->name($namePrefix.'account.addresses.store');
                    Route::put('/addresses/{address}', [CustomerAccountController::class, 'updateAddress'])
                        ->name($namePrefix.'account.addresses.update');
                    Route::post('/addresses/{address}/default', [CustomerAccountController::class, 'setDefaultAddress'])
                        ->name($namePrefix.'account.addresses.default');
                    Route::delete('/addresses/{address}', [CustomerAccountController::class, 'destroyAddress'])
                        ->name($namePrefix.'account.addresses.destroy');

                    Route::get('/profile', [CustomerAccountController::class, 'profile'])
                        ->name($namePrefix.'account.profile');
                    Route::put('/profile', [CustomerAccountController::class, 'updateProfile'])
                        ->name($namePrefix.'account.profile.update');
                    Route::put('/password', [CustomerAccountController::class, 'updatePassword'])
                        ->name($namePrefix.'account.password.change');
                    Route::get('/export', [CustomerAccountController::class, 'exportData'])
                        ->name($namePrefix.'account.export');
                    Route::delete('/profile', [CustomerAccountController::class, 'destroyAccount'])
                        ->name($namePrefix.'account.destroy');
                });
        });

    Route::get('/offline', OfflineController::class)
        ->name($namePrefix.'offline');

    Route::get('/{slug}', [PageController::class, 'show'])
        ->where('slug', '^(?!admin$|up$|livewire$|storage$|en$|ar$|shop$|cart$|checkout$|order$|track-order$|wishlist$|compare$|bundles$|warranty$|stock-alerts$|offline$|videos$|blog$|account$|analytics$)[a-z0-9-]+$')
        ->name($namePrefix.'page');
};

Route::middleware(['setLocale:ar'])
    ->group(static fn () => $registerPublicRoutes('public.'));

Route::prefix('en')
    ->middleware(['setLocale:en'])
    ->group(static fn () => $registerPublicRoutes('public.en.'));
