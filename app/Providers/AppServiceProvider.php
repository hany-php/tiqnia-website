<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\MailConfigManager;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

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
    }
}
