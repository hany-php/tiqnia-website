<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\JsonLdBuilder;
use App\Services\SeoMetaBuilder;
use App\Services\SiteShellData;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

// Target path in repo: app/Http/Controllers/OrderController.php
//
// The order page NEVER lists orders. A visitor who knows the reference
// must also type the exact customer phone; only then is the order shown.
// Verified references are remembered in the session (per-order), so a
// refresh does not ask again. A wrong phone behaves like "not found"
// (404) — it must not reveal whether the reference exists.

final class OrderController extends Controller
{
    public function show(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        string $reference,
    ): View {
        $locale = $this->resolveLocale();

        $order = Order::query()
            ->with('items')
            ->where('reference', $reference)
            ->first();

        $verified = $order !== null && in_array(
            $order->id,
            $this->verifiedOrderIds($request),
            true,
        );

        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: ($locale === 'en' ? '/en/order/' : '/order/').$reference,
            baseUrl: $origin,
            pageTitle: (string) __('ui.store_order_title', locale: $locale),
            description: (string) __('ui.store_order_subtitle', locale: $locale),
            noIndex: true,
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
            ],
        );

        return view('order.show', [
            'shell' => $shell,
            'locale' => $locale,
            'reference' => $reference,
            'verified' => $verified,
            'order' => $verified ? $this->orderDto($order, $locale) : null,
            'seo' => $seo,
        ]);
    }

    public function verify(Request $request, string $reference): RedirectResponse
    {
        $locale = $this->resolveLocale();

        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,25}$/'],
        ]);

        $order = Order::query()->where('reference', $reference)->first();

        if ($order === null
            || preg_replace('/[^0-9]/', '', $order->customer_phone) !== preg_replace('/[^0-9]/', '', (string) $validated['phone'])
        ) {
            abort(404);
        }

        $verified = $this->verifiedOrderIds($request);
        $verified[] = $order->id;
        $request->session()->put('store.verified_orders', array_values(array_unique($verified)));

        return redirect()
            ->route($locale === 'en' ? 'public.en.store.order.show' : 'public.store.order.show', [
                'reference' => $reference,
            ]);
    }

    /**
     * @return list<int>
     */
    private function verifiedOrderIds(Request $request): array
    {
        $ids = $request->session()->get('store.verified_orders', []);

        if (! is_array($ids)) {
            return [];
        }

        return array_values(array_filter(array_map('intval', $ids)));
    }

    /**
     * @return array{reference: string, status: string, statusLabel: string, fulfilmentLabel: string, customerName: string, deliveryAddress: ?string, subtotal: string, deliveryFee: string, total: string, items: list<array{name: string, quantity: int, unitPrice: string, lineTotal: string}>}
     */
    private function orderDto(Order $order, string $locale): array
    {
        return [
            'reference' => $order->reference,
            'status' => $order->status->value,
            'statusLabel' => $order->status->getLabel(),
            'fulfilmentLabel' => $order->fulfilment->getLabel(),
            'customerName' => $order->customer_name,
            'deliveryAddress' => $order->delivery_address,
            'subtotal' => Money::format($order->subtotal, $locale),
            'deliveryFee' => Money::format($order->delivery_fee, $locale),
            'total' => Money::format($order->total, $locale),
            'items' => $order->items->map(static fn ($item): array => [
                'name' => $item->product_name,
                'quantity' => $item->quantity,
                'unitPrice' => Money::format($item->unit_price, $locale),
                'lineTotal' => Money::format($item->line_total, $locale),
            ])->all(),
        ];
    }
}
