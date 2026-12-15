<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Settings\StoreSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureCustomerAccountsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! app(StoreSettings::class)->enable_customer_accounts) {
            abort(404);
        }

        return $next($request);
    }
}
