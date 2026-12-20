<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $isAdminOrLivewire = $request->is('admin', 'admin/*', 'livewire', 'livewire/*', 'api', 'api/*');

        $response->headers->set('X-Content-Type-Options', 'nosniff', false);
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=()', false);
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin', false);

        if ($request->isSecure()) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains',
                false,
            );
        }

        if (! $response->headers->has('Content-Security-Policy')) {
            $response->headers->set('Content-Security-Policy', $this->buildCsp($isAdminOrLivewire));
        }

        $isNoIndexStoreRoute = $request->is(
            'cart',
            'en/cart',
            'checkout',
            'en/checkout',
            'order/*',
            'en/order/*',
            'wishlist',
            'en/wishlist',
            'compare',
            'en/compare',
            'warranty',
            'en/warranty',
            'stock-alerts/*',
            'en/stock-alerts/*',
            'account',
            'account/*',
            'en/account',
            'en/account/*',
            'offline',
            'en/offline',
        );

        if (
            $isAdminOrLivewire
            || $isNoIndexStoreRoute
            || $response->getStatusCode() === 404
            || $request->boolean('preview')
        ) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow', false);
        }

        return $response;
    }

    private function buildCsp(bool $allowUnsafeEval): string
    {
        $scriptSrc = $allowUnsafeEval
            ? "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://challenges.cloudflare.com"
            : "script-src 'self' 'unsafe-inline' https://challenges.cloudflare.com";

        $connectSrc = $allowUnsafeEval
            ? "connect-src 'self' blob: data: https://challenges.cloudflare.com"
            : "connect-src 'self' https://challenges.cloudflare.com";

        $imgSrc = $allowUnsafeEval
            ? "img-src 'self' data: blob: https://i.ytimg.com https://i1.ytimg.com https://i2.ytimg.com https://i3.ytimg.com https://i4.ytimg.com https://i9.ytimg.com https://yt3.ggpht.com https://yt3.googleusercontent.com"
            : "img-src 'self' data: blob:";

        $workerSrc = $allowUnsafeEval
            ? "worker-src 'self' blob:"
            : "worker-src 'self'";

        return implode('; ', [
            "default-src 'self'",
            $scriptSrc,
            "style-src 'self' 'unsafe-inline'",
            $imgSrc,
            "font-src 'self' data:",
            $connectSrc,
            $workerSrc,
            "manifest-src 'self'",
            "frame-src 'self' https://www.google.com https://challenges.cloudflare.com https://www.youtube-nocookie.com https://www.youtube.com",
            "frame-ancestors 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
        ]);
    }
}
