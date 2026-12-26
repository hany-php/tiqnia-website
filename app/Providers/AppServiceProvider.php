<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\BlogPost;
use App\Models\Order;
use App\Models\Product;
use App\Observers\BlogPostObserver;
use App\Observers\OrderObserver;
use App\Observers\ProductObserver;
use App\Services\MailConfigManager;
use App\Services\Pos\PosMediaSyncService;
use App\Support\ContentCacheRegistry;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->app->resolving('mail.manager', function (): void {
            $this->app->make(MailConfigManager::class)->apply();
        });

        BlogPost::observe(BlogPostObserver::class);
        Product::observe(ProductObserver::class);
        Order::observe(OrderObserver::class);

        Media::saved(static function (Media $media): void {
            ContentCacheRegistry::flushAll();
            app(PosMediaSyncService::class)->handleSpatieMediaSaved($media);
        });

        Media::deleted(static function (Media $media): void {
            ContentCacheRegistry::flushAll();
            app(PosMediaSyncService::class)->handleSpatieMediaDeleted($media);
        });

        RateLimiter::for('inquiries', static function (Request $request): Limit {
            return Limit::perMinutes(10, 5)
                ->by((string) $request->ip())
                ->response(static function (Request $request) {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'message' => __('ui.contact_rate_limited'),
                        ], 429);
                    }

                    return redirect()
                        ->back()
                        ->withErrors(['contact_form' => __('ui.contact_rate_limited')])
                        ->withInput()
                        ->setStatusCode(429);
                });
        });
        RateLimiter::for('store-checkout', static function (Request $request): Limit {
            return Limit::perMinutes(10, 5)
                ->by((string) $request->ip())
                ->response(static function (Request $request) {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'message' => __('ui.store_rate_limited'),
                        ], 429);
                    }

                    return redirect()
                        ->back()
                        ->withErrors(['checkout_form' => __('ui.store_rate_limited')])
                        ->withInput()
                        ->setStatusCode(429);
                });
        });
        RateLimiter::for('youtube-api', static function (Request $request): Limit {
            $actor = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute(20)->by((string) $actor);
        });
        RateLimiter::for('customer-auth', static function (Request $request): Limit {
            $identifier = mb_strtolower(trim((string) ($request->input('email') ?? $request->input('login') ?? '')));

            return Limit::perMinute(5)
                ->by(((string) $request->ip()).'|'.$identifier)
                ->response(static function (Request $request) {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'message' => __('ui.customer_rate_limited'),
                        ], 429);
                    }

                    return redirect()
                        ->back()
                        ->withErrors(['login' => __('ui.customer_rate_limited')])
                        ->withInput($request->except('password', 'password_confirmation'))
                        ->setStatusCode(429);
                });
        });
        RateLimiter::for('pos-api', static function (Request $request): Limit {
            return Limit::perMinute(240)
                ->by((string) $request->ip())
                ->response(static function (): JsonResponse {
                    return response()->json([
                        'ok' => false,
                        'error' => 'rate_limited',
                        'message' => 'Too many POS sync requests.',
                    ], 429);
                });
        });
        RateLimiter::for('analytics-events', static function (Request $request): Limit {
            return Limit::perMinute(60)->by((string) $request->ip());
        });
        RateLimiter::for('coupon-apply', static function (Request $request): Limit {
            return Limit::perMinute(15)->by((string) $request->ip());
        });
        RateLimiter::for('stock-alerts', static function (Request $request): Limit {
            return Limit::perMinute(10)->by((string) $request->ip());
        });
        RateLimiter::for('product-reviews', static function (Request $request): Limit {
            return Limit::perMinutes(10, 5)
                ->by((string) $request->ip())
                ->response(static function (Request $request) {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'message' => __('ui.review_rate_limited'),
                        ], 429);
                    }

                    return redirect()
                        ->back()
                        ->withErrors(['review' => __('ui.review_rate_limited')])
                        ->withInput()
                        ->setStatusCode(429);
                });
        });
        RateLimiter::for('warranty-lookup', static function (Request $request): Limit {
            return Limit::perMinutes(10, 10)
                ->by((string) $request->ip())
                ->response(static function (Request $request) {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'message' => __('ui.warranty_rate_limited'),
                        ], 429);
                    }

                    return redirect()
                        ->back()
                        ->withErrors(['warranty' => __('ui.warranty_rate_limited')])
                        ->withInput()
                        ->setStatusCode(429);
                });
        });
        RateLimiter::for('track-order', static function (Request $request): Limit {
            return Limit::perMinutes(10, 10)
                ->by((string) $request->ip())
                ->response(static function (Request $request) {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'message' => __('ui.track_order_rate_limited'),
                        ], 429);
                    }

                    return redirect()
                        ->back()
                        ->withErrors(['query' => __('ui.track_order_rate_limited')])
                        ->withInput()
                        ->setStatusCode(429);
                });
        });
    }
}
