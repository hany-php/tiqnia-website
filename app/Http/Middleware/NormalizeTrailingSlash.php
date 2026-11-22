<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class NormalizeTrailingSlash
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        if ($request->is('admin', 'admin/*', 'livewire', 'livewire/*')) {
            return $next($request);
        }

        $rawPath = parse_url($request->getRequestUri(), PHP_URL_PATH);

        if (is_string($rawPath) && $rawPath !== '/' && str_ends_with($rawPath, '/')) {
            $normalizedPath = rtrim($rawPath, '/');
            $target = $normalizedPath !== '' ? $normalizedPath : '/';
            $query = $request->getQueryString();

            if (is_string($query) && $query !== '') {
                $target .= '?'.$query;
            }

            return redirect($target, 301);
        }

        return $next($request);
    }
}
