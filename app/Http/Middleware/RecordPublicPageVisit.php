<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Analytics\PrivacyFirstTracker;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class RecordPublicPageVisit
{
    public function __construct(
        private readonly PrivacyFirstTracker $tracker,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        try {
            $this->tracker->recordPageVisit($request, $response->getStatusCode());
        } catch (Throwable) {
            // Analytics tracking must never disrupt public page rendering.
        }

        return $response;
    }
}
