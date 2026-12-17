<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockAlertRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Services\BackInStockAlertService;
use App\Services\JsonLdBuilder;
use App\Services\SeoMetaBuilder;
use App\Services\SiteShellData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class StockAlertController extends Controller
{
    public function store(
        StoreStockAlertRequest $request,
        BackInStockAlertService $service,
    ): RedirectResponse {
        $locale = $this->resolveLocale();
        $validated = $request->validated();

        $product = Product::query()->published()->findOrFail((int) $validated['product_id']);
        $authCustomer = Auth::guard('customer')->user();
        $customerId = $authCustomer instanceof Customer && $authCustomer->is_active ? $authCustomer->id : null;

        $service->subscribe(
            product: $product,
            email: (string) $validated['email'],
            locale: $locale,
            customerId: $customerId,
        );

        return redirect()
            ->back()
            ->with('stock_alert_success', __('ui.stock_alert_subscribed'));
    }

    public function unsubscribe(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        BackInStockAlertService $service,
        string $token,
    ): View {
        $locale = $this->resolveLocale();
        $removed = $service->unsubscribeByToken($token);

        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $locale === 'en' ? '/en/stock-alerts/unsubscribe/'.$token : '/stock-alerts/unsubscribe/'.$token,
            baseUrl: $origin,
            pageTitle: (string) __('ui.stock_alert_unsubscribed_title', locale: $locale),
            description: (string) __('ui.stock_alert_unsubscribed_body', locale: $locale),
            noIndex: true,
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
            ],
        );

        return view('stock-alerts.unsubscribed', [
            'shell' => $shell,
            'locale' => $locale,
            'removed' => $removed,
            'seo' => $seo,
        ]);
    }
}
