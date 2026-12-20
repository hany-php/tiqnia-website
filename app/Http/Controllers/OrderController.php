<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Services\JsonLdBuilder;
use App\Services\SeoMetaBuilder;
use App\Services\SiteShellData;
use App\Settings\GeneralSettings;
use App\Settings\StoreSettings;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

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
            ->with('items.serials')
            ->where('reference', $reference)
            ->first();

        $authCustomer = Auth::guard('customer')->user();
        $isOwner = $order !== null && $authCustomer instanceof Customer && $order->customer_id === $authCustomer->id;
        $inVerifiedSession = $order !== null && in_array(
            $order->id,
            $this->verifiedOrderIds($request),
            true,
        );
        $verified = $isOwner || $inVerifiedSession;
        $canClaimGuestOrder = $inVerifiedSession
            && $order->customer_id === null
            && ! ($authCustomer instanceof Customer)
            && app(StoreSettings::class)->enable_customer_accounts;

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

        $waNumber = preg_replace('/[^0-9]/', '', app(GeneralSettings::class)->whatsapp_number) ?? '';
        $quickWaMessage = $locale === 'en'
            ? "Hello Tiqnia, I just placed order #{$reference} and would like to confirm it."
            : "مرحباً تقنية، قمت بتسجيل الطلب رقم {$reference} وأرغب في تأكيده.";
        $quickWhatsappUrl = $waNumber !== '' ? 'https://wa.me/'.$waNumber.'?text='.rawurlencode($quickWaMessage) : null;

        return view('order.show', [
            'shell' => $shell,
            'locale' => $locale,
            'reference' => $reference,
            'verified' => $verified,
            'canClaimGuestOrder' => $canClaimGuestOrder,
            'claimCustomerName' => $canClaimGuestOrder ? $order->customer_name : null,
            'claimCustomerPhone' => $canClaimGuestOrder ? $order->customer_phone : null,
            'claimCustomerEmail' => $canClaimGuestOrder ? $order->customer_email : null,
            'quickWhatsappUrl' => $quickWhatsappUrl,
            'order' => $verified ? $this->orderDto($order, $locale, $waNumber) : null,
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

    public function invoice(
        Request $request,
        SiteShellData $siteShellData,
        string $reference,
    ): Response {
        $locale = $this->resolveLocale();

        $order = Order::query()
            ->with('items.serials')
            ->where('reference', $reference)
            ->first();

        $authCustomer = Auth::guard('customer')->user();
        $isOwner = $order !== null && $authCustomer instanceof Customer && $order->customer_id === $authCustomer->id;
        $inVerifiedSession = $order !== null && in_array($order->id, $this->verifiedOrderIds($request), true);

        if ($order === null || (! $isOwner && ! $inVerifiedSession)) {
            abort(404);
        }

        $shell = $siteShellData->build($locale, $request->getPathInfo());

        return response()
            ->view('orders.invoice', [
                'order' => $order,
                'shell' => $shell,
                'locale' => $locale,
                'backUrl' => route($locale === 'en' ? 'public.en.store.order.show' : 'public.store.order.show', [
                    'reference' => $reference,
                ]),
                'isAdminView' => false,
            ])
            ->header('Cache-Control', 'private, no-store');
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
     * @return array{reference: string, status: string, statusLabel: string, carrierName: ?string, trackingNumber: ?string, shippedAt: ?string, fulfilmentLabel: string, shippingZoneName: ?string, couponCode: ?string, discountAmount: ?string, customerName: string, customerEmail: ?string, deliveryAddress: ?string, notes: ?string, subtotal: string, deliveryFee: string, total: string, whatsappUrl: ?string, items: list<array{name: string, quantity: int, unitPrice: string, lineTotal: string}>}
     */
    private function orderDto(Order $order, string $locale, string $waNumber): array
    {
        $items = $order->items->map(static fn ($item): array => [
            'name' => $item->product_name,
            'quantity' => $item->quantity,
            'unitPrice' => Money::format($item->unit_price, $locale),
            'lineTotal' => Money::format($item->line_total, $locale),
        ])->all();

        $formattedTotal = Money::format($order->total, $locale);
        $itemsSummary = implode('، ', array_map(
            static fn (array $item): string => $item['name'].' × '.$item['quantity'],
            $items,
        ));
        $waMessage = $locale === 'en'
            ? "Hello Tiqnia, I would like to confirm order #{$order->reference} ({$itemsSummary}) — Total: {$formattedTotal}."
            : "مرحباً تقنية، أرغب في تأكيد الطلب رقم {$order->reference} ({$itemsSummary}) — الإجمالي: {$formattedTotal}.";

        return [
            'reference' => $order->reference,
            'status' => $order->status->value,
            'statusLabel' => $order->status->getLabel(),
            'carrierName' => $order->carrier_name,
            'trackingNumber' => $order->tracking_number,
            'shippedAt' => $order->shipped_at?->timezone('Africa/Cairo')->format('Y-m-d'),
            'fulfilmentLabel' => $order->fulfilment->getLabel(),
            'shippingZoneName' => $order->shipping_zone_name,
            'couponCode' => $order->coupon_code,
            'discountAmount' => $order->discount_amount > 0 ? Money::format($order->discount_amount, $locale) : null,
            'customerName' => $order->customer_name,
            'customerEmail' => $order->customer_email,
            'deliveryAddress' => $order->delivery_address,
            'notes' => $order->admin_notes,
            'subtotal' => Money::format($order->subtotal, $locale),
            'deliveryFee' => Money::format($order->delivery_fee, $locale),
            'total' => $formattedTotal,
            'whatsappUrl' => $waNumber !== '' ? 'https://wa.me/'.$waNumber.'?text='.rawurlencode($waMessage) : null,
            'items' => $items,
        ];
    }
}
