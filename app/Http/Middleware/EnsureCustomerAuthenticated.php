<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Customer;
use App\Settings\StoreSettings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class EnsureCustomerAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! app(StoreSettings::class)->enable_customer_accounts) {
            abort(404);
        }

        $guard = Auth::guard('customer');
        $customer = $guard->user();
        $locale = app()->getLocale() === 'en' ? 'en' : 'ar';
        $loginRoute = $locale === 'en' ? 'public.en.account.login' : 'public.account.login';

        if (! $customer instanceof Customer) {
            return redirect()->route($loginRoute);
        }

        if (! $customer->is_active) {
            $guard->logout();
            $request->session()->regenerateToken();

            return redirect()
                ->route($loginRoute)
                ->withErrors(['login' => __('ui.customer_account_disabled')]);
        }

        return $next($request);
    }
}
