<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\CustomerLoginRequest;
use App\Http\Requests\CustomerRegisterRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Services\JsonLdBuilder;
use App\Services\SeoMetaBuilder;
use App\Services\SiteShellData;
use App\Services\WishlistService;
use App\Support\TiqniaConfig;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

final class CustomerAuthController extends Controller
{
    public function showLogin(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
    ): View|RedirectResponse {
        $locale = $this->resolveLocale();

        if (Auth::guard('customer')->check()) {
            return redirect()->route($this->routeName($locale, 'account.dashboard'));
        }

        return $this->renderAuthView(
            view: 'account.auth.login',
            request: $request,
            siteShellData: $siteShellData,
            seoMetaBuilder: $seoMetaBuilder,
            jsonLdBuilder: $jsonLdBuilder,
            locale: $locale,
            titleKey: 'ui.customer_login_title',
            subtitleKey: 'ui.customer_login_subtitle',
            path: $locale === 'en' ? '/en/account/login' : '/account/login',
        );
    }

    public function login(CustomerLoginRequest $request): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $validated = $request->validated();

        $rawLogin = trim((string) $validated['login']);
        $password = (string) $validated['password'];
        $remember = (bool) ($validated['remember'] ?? false);

        $customer = str_contains($rawLogin, '@')
            ? Customer::query()->where('email', mb_strtolower($rawLogin))->first()
            : Customer::query()->where('phone', Customer::normalizePhone($rawLogin))->first();

        if (! $customer instanceof Customer || ! Hash::check($password, $customer->password)) {
            return redirect()
                ->back()
                ->withErrors(['login' => __('ui.customer_invalid_credentials')])
                ->withInput($request->only('login', 'remember'));
        }

        if (! $customer->is_active) {
            return redirect()
                ->back()
                ->withErrors(['login' => __('ui.customer_account_disabled')])
                ->withInput($request->only('login'));
        }

        Auth::guard('customer')->login($customer, $remember);
        $request->session()->regenerate();
        app(WishlistService::class)->mergeSessionToCustomer($customer);
        $customer->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route($this->routeName($locale, 'account.dashboard')));
    }

    public function showRegister(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
    ): View|RedirectResponse {
        $locale = $this->resolveLocale();

        if (Auth::guard('customer')->check()) {
            return redirect()->route($this->routeName($locale, 'account.dashboard'));
        }

        return $this->renderAuthView(
            view: 'account.auth.register',
            request: $request,
            siteShellData: $siteShellData,
            seoMetaBuilder: $seoMetaBuilder,
            jsonLdBuilder: $jsonLdBuilder,
            locale: $locale,
            titleKey: 'ui.customer_register_title',
            subtitleKey: 'ui.customer_register_subtitle',
            path: $locale === 'en' ? '/en/account/register' : '/account/register',
        );
    }

    public function register(CustomerRegisterRequest $request): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $validated = $request->validated();

        $customer = Customer::query()->create([
            'name' => trim((string) $validated['name']),
            'phone' => (string) $validated['phone'],
            'email' => (string) $validated['email'],
            'password' => (string) $validated['password'],
            'locale' => $locale,
            'is_active' => true,
            'consent_accepted_at' => now(),
            'last_login_at' => now(),
        ]);

        // Optionally attach ONLY the order currently verified in this visitor's session
        // (never auto-claims historical orders by phone alone).
        $claimRef = isset($validated['claim_order_reference']) && is_string($validated['claim_order_reference'])
            ? trim($validated['claim_order_reference'])
            : '';

        if ($claimRef !== '') {
            $verifiedIds = $request->session()->get('store.verified_orders', []);
            if (is_array($verifiedIds)) {
                $verifiedIntIds = array_values(array_filter(array_map('intval', $verifiedIds)));
                $order = Order::query()
                    ->where('reference', $claimRef)
                    ->whereNull('customer_id')
                    ->whereIn('id', $verifiedIntIds)
                    ->first();

                if ($order instanceof Order) {
                    $order->forceFill(['customer_id' => $customer->id])->save();
                }
            }
        }

        Auth::guard('customer')->login($customer, true);
        $request->session()->regenerate();
        app(WishlistService::class)->mergeSessionToCustomer($customer);

        return redirect()
            ->route($this->routeName($locale, 'account.dashboard'))
            ->with('account_status', __('ui.customer_welcome_registered'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $locale = $this->resolveLocale();

        Auth::guard('customer')->logout();
        $request->session()->regenerateToken();

        return redirect()
            ->route($locale === 'en' ? 'public.en.home' : 'public.home');
    }

    public function showForgotPassword(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
    ): View {
        $locale = $this->resolveLocale();

        return $this->renderAuthView(
            view: 'account.auth.forgot-password',
            request: $request,
            siteShellData: $siteShellData,
            seoMetaBuilder: $seoMetaBuilder,
            jsonLdBuilder: $jsonLdBuilder,
            locale: $locale,
            titleKey: 'ui.customer_forgot_title',
            subtitleKey: 'ui.customer_forgot_subtitle',
            path: $locale === 'en' ? '/en/account/forgot-password' : '/account/forgot-password',
        );
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:150'],
        ]);

        // Always respond with the same generic confirmation to prevent account enumeration.
        Password::broker('customers')->sendResetLink([
            'email' => mb_strtolower(trim((string) $validated['email'])),
        ]);

        return redirect()
            ->back()
            ->with('account_status', __('ui.customer_reset_link_sent'));
    }

    public function showResetPassword(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        string $token,
    ): View {
        $locale = $this->resolveLocale();

        return $this->renderAuthView(
            view: 'account.auth.reset-password',
            request: $request,
            siteShellData: $siteShellData,
            seoMetaBuilder: $seoMetaBuilder,
            jsonLdBuilder: $jsonLdBuilder,
            locale: $locale,
            titleKey: 'ui.customer_reset_title',
            subtitleKey: 'ui.customer_reset_subtitle',
            path: ($locale === 'en' ? '/en/account/reset-password/' : '/account/reset-password/').$token,
            extra: [
                'token' => $token,
                'email' => (string) $request->query('email', ''),
            ],
        );
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $locale = $this->resolveLocale();

        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'min:8', 'max:128', 'confirmed'],
        ]);

        $status = Password::broker('customers')->reset(
            [
                'token' => (string) $validated['token'],
                'email' => mb_strtolower(trim((string) $validated['email'])),
                'password' => (string) $validated['password'],
                'password_confirmation' => (string) $request->input('password_confirmation'),
            ],
            static function (Customer $customer, string $password): void {
                $customer->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return redirect()
                ->back()
                ->withErrors(['email' => __('ui.customer_reset_invalid_token')])
                ->withInput($request->only('email'));
        }

        return redirect()
            ->route($this->routeName($locale, 'account.login'))
            ->with('account_status', __('ui.customer_reset_success'));
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function renderAuthView(
        string $view,
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        string $locale,
        string $titleKey,
        string $subtitleKey,
        string $path,
        array $extra = [],
    ): View {
        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $path,
            baseUrl: $origin,
            pageTitle: (string) __($titleKey, locale: $locale),
            description: (string) __($subtitleKey, locale: $locale),
            noIndex: true,
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
            ],
        );

        return view($view, array_merge([
            'shell' => $shell,
            'locale' => $locale,
            'turnstileSiteKey' => TiqniaConfig::turnstileSiteKey(),
            'seo' => $seo,
        ], $extra));
    }

    private function routeName(string $locale, string $suffix): string
    {
        return ($locale === 'en' ? 'public.en.' : 'public.').$suffix;
    }
}
