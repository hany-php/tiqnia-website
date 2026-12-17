<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\CustomerAddressRequest;
use App\Http\Requests\CustomerProfileRequest;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockAlert;
use App\Services\CartService;
use App\Services\JsonLdBuilder;
use App\Services\OrderPlacementService;
use App\Services\SeoMetaBuilder;
use App\Services\SiteShellData;
use App\Services\WhatsAppLinkBuilder;
use App\Services\WishlistService;
use App\Settings\StoreSettings;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

final class CustomerAccountController extends Controller
{
    public function dashboard(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
    ): View {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();

        $latestOrder = $customer->orders()
            ->whereNull('customer_archived_at')
            ->with('items')
            ->first();
        $defaultAddress = $customer->defaultAddress()->first();
        $ordersCount = $customer->orders()
            ->whereNull('customer_archived_at')
            ->count();
        $archivedOrdersCount = $customer->orders()
            ->whereNotNull('customer_archived_at')
            ->count();
        $addressesCount = $customer->addresses()->count();

        return $this->renderAccountView(
            view: 'account.dashboard',
            request: $request,
            siteShellData: $siteShellData,
            seoMetaBuilder: $seoMetaBuilder,
            jsonLdBuilder: $jsonLdBuilder,
            locale: $locale,
            titleKey: 'ui.customer_dashboard_title',
            path: $locale === 'en' ? '/en/account' : '/account',
            data: [
                'customer' => $customer,
                'latestOrder' => $latestOrder,
                'defaultAddress' => $defaultAddress,
                'ordersCount' => $ordersCount,
                'archivedOrdersCount' => $archivedOrdersCount,
                'addressesCount' => $addressesCount,
                'activeTab' => 'dashboard',
            ],
        );
    }

    public function wishlist(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        WhatsAppLinkBuilder $whatsapp,
        StoreSettings $storeSettings,
        WishlistService $wishlistService,
    ): View {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();
        $origin = $seoMetaBuilder->resolveOrigin();

        $items = $wishlistService->products()->map(
            static fn (Product $product): array => $product->publicDto(
                $locale,
                $storeSettings->low_stock_threshold,
                $storeSettings->enable_whatsapp_inquiry
                    ? $whatsapp->forProduct(
                        (string) $product->getTranslation('name', $locale, true),
                        $origin.$product->publicUrl($locale),
                        $locale,
                    )
                    : '',
            ),
        )->all();

        return $this->renderAccountView(
            view: 'account.wishlist',
            request: $request,
            siteShellData: $siteShellData,
            seoMetaBuilder: $seoMetaBuilder,
            jsonLdBuilder: $jsonLdBuilder,
            locale: $locale,
            titleKey: 'ui.wishlist_title',
            path: $locale === 'en' ? '/en/account/wishlist' : '/account/wishlist',
            data: [
                'customer' => $customer,
                'items' => $items,
                'storefront' => [
                    'enableCart' => $storeSettings->enable_cart,
                    'enableWhatsapp' => $storeSettings->enable_whatsapp_inquiry,
                    'cardStyle' => $storeSettings->resolvedCardStyle(),
                    'placeholderStyle' => $storeSettings->resolvedPlaceholderStyle(),
                    'showCardBrandBadge' => $storeSettings->show_card_brand_badge,
                    'showCardSku' => $storeSettings->show_card_sku,
                    'showCardStockBadge' => $storeSettings->show_card_stock_badge,
                ],
                'activeTab' => 'wishlist',
            ],
        );
    }

    public function orders(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
    ): View {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();

        $showArchived = $request->boolean('archived');

        $orders = $customer->orders()
            ->when($showArchived, static fn ($q) => $q->whereNotNull('customer_archived_at'))
            ->when(! $showArchived, static fn ($q) => $q->whereNull('customer_archived_at'))
            ->withCount('items')
            ->paginate(10)
            ->withQueryString();

        $archivedCount = $customer->orders()
            ->whereNotNull('customer_archived_at')
            ->count();

        return $this->renderAccountView(
            view: 'account.orders.index',
            request: $request,
            siteShellData: $siteShellData,
            seoMetaBuilder: $seoMetaBuilder,
            jsonLdBuilder: $jsonLdBuilder,
            locale: $locale,
            titleKey: 'ui.customer_orders_title',
            path: $locale === 'en' ? '/en/account/orders' : '/account/orders',
            data: [
                'customer' => $customer,
                'orders' => $orders,
                'showArchived' => $showArchived,
                'archivedCount' => $archivedCount,
                'activeTab' => 'orders',
            ],
        );
    }

    public function showOrder(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        string $reference,
    ): View {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();

        $order = Order::query()
            ->with('items')
            ->where('customer_id', $customer->id)
            ->where('reference', $reference)
            ->firstOrFail();

        return $this->renderAccountView(
            view: 'account.orders.show',
            request: $request,
            siteShellData: $siteShellData,
            seoMetaBuilder: $seoMetaBuilder,
            jsonLdBuilder: $jsonLdBuilder,
            locale: $locale,
            titleKey: 'ui.customer_order_detail_title',
            path: ($locale === 'en' ? '/en/account/orders/' : '/account/orders/').$order->reference,
            data: [
                'customer' => $customer,
                'order' => $order,
                'formattedSubtotal' => Money::format($order->subtotal, $locale),
                'formattedDeliveryFee' => Money::format($order->delivery_fee, $locale),
                'formattedTotal' => Money::format($order->total, $locale),
                'activeTab' => 'orders',
            ],
        );
    }

    public function invoice(
        Request $request,
        SiteShellData $siteShellData,
        string $reference,
    ): Response {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();

        $order = Order::query()
            ->with('items')
            ->where('customer_id', $customer->id)
            ->where('reference', $reference)
            ->firstOrFail();

        $shell = $siteShellData->build($locale, $request->getPathInfo());

        return response()
            ->view('orders.invoice', [
                'order' => $order,
                'shell' => $shell,
                'locale' => $locale,
                'backUrl' => route($locale === 'en' ? 'public.en.account.orders.show' : 'public.account.orders.show', [
                    'reference' => $order->reference,
                ]),
                'isAdminView' => false,
            ])
            ->header('Cache-Control', 'private, no-store');
    }

    public function reorder(
        CartService $cart,
        string $reference,
    ): RedirectResponse {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();

        $order = Order::query()
            ->with('items')
            ->where('customer_id', $customer->id)
            ->where('reference', $reference)
            ->firstOrFail();

        $productIds = $order->items
            ->pluck('product_id')
            ->filter(static fn (mixed $id): bool => is_int($id) || is_numeric($id))
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $products = Product::query()
            ->published()
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $addedCount = 0;
        $skippedNames = [];

        foreach ($order->items as $item) {
            $product = $products->get($item->product_id);

            if (! $product instanceof Product || $product->stock_quantity <= 0) {
                $skippedNames[] = $item->product_name;

                continue;
            }

            $qty = min($item->quantity, $product->stock_quantity);
            if ($qty > 0) {
                $cart->add($product->id, $qty);
                $addedCount++;
            }
        }

        $cartRoute = $locale === 'en' ? 'public.en.store.cart' : 'public.store.cart';

        if ($addedCount === 0) {
            return redirect()
                ->route($this->routeName($locale, 'account.orders.show'), ['reference' => $order->reference])
                ->withErrors(['reorder' => __('ui.customer_reorder_none_available')]);
        }

        $flash = count($skippedNames) > 0
            ? __('ui.customer_reorder_partial', ['skipped' => implode('، ', $skippedNames)])
            : __('ui.customer_reorder_success');

        return redirect()
            ->route($cartRoute)
            ->with('cart_notice', $flash);
    }

    public function cancelOrder(OrderPlacementService $placementService, string $reference): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();

        $order = Order::query()
            ->where('customer_id', $customer->id)
            ->where('reference', $reference)
            ->firstOrFail();

        if (! $order->canBeCancelledByCustomer()) {
            return redirect()
                ->back()
                ->withErrors(['order' => __('ui.customer_order_cancel_not_allowed')]);
        }

        $placementService->cancel($order);

        return redirect()
            ->route($this->routeName($locale, 'account.orders'))
            ->with('account_status', __('ui.customer_order_cancelled_success', ['reference' => $order->reference]));
    }

    public function archiveOrder(string $reference): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();

        $order = Order::query()
            ->where('customer_id', $customer->id)
            ->where('reference', $reference)
            ->firstOrFail();

        if (! $order->canBeArchivedByCustomer()) {
            return redirect()
                ->back()
                ->withErrors(['order' => __('ui.customer_order_archive_not_allowed')]);
        }

        $order->forceFill(['customer_archived_at' => now()])->save();

        return redirect()
            ->route($this->routeName($locale, 'account.orders'))
            ->with('account_status', __('ui.customer_order_archived_success', ['reference' => $order->reference]));
    }

    public function unarchiveOrder(string $reference): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();

        $order = Order::query()
            ->where('customer_id', $customer->id)
            ->where('reference', $reference)
            ->firstOrFail();

        $order->forceFill(['customer_archived_at' => null])->save();

        return redirect()
            ->route($this->routeName($locale, 'account.orders'))
            ->with('account_status', __('ui.customer_order_unarchived_success', ['reference' => $order->reference]));
    }

    public function addresses(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
    ): View {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();
        $addresses = $customer->addresses()->get();

        return $this->renderAccountView(
            view: 'account.addresses',
            request: $request,
            siteShellData: $siteShellData,
            seoMetaBuilder: $seoMetaBuilder,
            jsonLdBuilder: $jsonLdBuilder,
            locale: $locale,
            titleKey: 'ui.customer_addresses_title',
            path: $locale === 'en' ? '/en/account/addresses' : '/account/addresses',
            data: [
                'customer' => $customer,
                'addresses' => $addresses,
                'canAddMore' => $addresses->count() < CustomerAddress::MAX_PER_CUSTOMER,
                'activeTab' => 'addresses',
            ],
        );
    }

    public function storeAddress(CustomerAddressRequest $request): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();

        if ($customer->addresses()->count() >= CustomerAddress::MAX_PER_CUSTOMER) {
            return redirect()
                ->route($this->routeName($locale, 'account.addresses'))
                ->withErrors(['address' => __('ui.customer_address_limit_reached')]);
        }

        $validated = $request->validated();
        $isDefault = (bool) ($validated['is_default'] ?? false) || $customer->addresses()->count() === 0;

        DB::transaction(static function () use ($customer, $validated, $isDefault): void {
            if ($isDefault) {
                $customer->addresses()->update(['is_default' => false]);
            }

            $customer->addresses()->create([
                'label' => trim((string) $validated['label']),
                'recipient_name' => trim((string) $validated['recipient_name']),
                'phone' => trim((string) $validated['phone']),
                'city' => trim((string) $validated['city']),
                'address_line' => trim((string) $validated['address_line']),
                'notes' => isset($validated['notes']) && is_string($validated['notes']) && trim($validated['notes']) !== ''
                    ? trim($validated['notes'])
                    : null,
                'is_default' => $isDefault,
            ]);
        });

        return redirect()
            ->route($this->routeName($locale, 'account.addresses'))
            ->with('account_status', __('ui.customer_address_saved'));
    }

    public function updateAddress(CustomerAddressRequest $request, CustomerAddress $address): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();

        if ($address->customer_id !== $customer->id) {
            abort(403);
        }

        $validated = $request->validated();
        $isDefault = (bool) ($validated['is_default'] ?? false);

        DB::transaction(static function () use ($customer, $address, $validated, $isDefault): void {
            if ($isDefault) {
                $customer->addresses()->whereKeyNot($address->id)->update(['is_default' => false]);
            }

            $address->update([
                'label' => trim((string) $validated['label']),
                'recipient_name' => trim((string) $validated['recipient_name']),
                'phone' => trim((string) $validated['phone']),
                'city' => trim((string) $validated['city']),
                'address_line' => trim((string) $validated['address_line']),
                'notes' => isset($validated['notes']) && is_string($validated['notes']) && trim($validated['notes']) !== ''
                    ? trim($validated['notes'])
                    : null,
                'is_default' => $isDefault || $address->is_default,
            ]);
        });

        return redirect()
            ->route($this->routeName($locale, 'account.addresses'))
            ->with('account_status', __('ui.customer_address_saved'));
    }

    public function setDefaultAddress(CustomerAddress $address): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();

        if ($address->customer_id !== $customer->id) {
            abort(403);
        }

        DB::transaction(static function () use ($customer, $address): void {
            $customer->addresses()->update(['is_default' => false]);
            $address->forceFill(['is_default' => true])->save();
        });

        return redirect()
            ->route($this->routeName($locale, 'account.addresses'))
            ->with('account_status', __('ui.customer_address_default_updated'));
    }

    public function destroyAddress(CustomerAddress $address): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();

        if ($address->customer_id !== $customer->id) {
            abort(403);
        }

        $wasDefault = $address->is_default;
        $address->delete();

        if ($wasDefault) {
            $next = $customer->addresses()->first();
            if ($next instanceof CustomerAddress) {
                $next->forceFill(['is_default' => true])->save();
            }
        }

        return redirect()
            ->route($this->routeName($locale, 'account.addresses'))
            ->with('account_status', __('ui.customer_address_deleted'));
    }

    public function profile(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
    ): View {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();

        return $this->renderAccountView(
            view: 'account.profile',
            request: $request,
            siteShellData: $siteShellData,
            seoMetaBuilder: $seoMetaBuilder,
            jsonLdBuilder: $jsonLdBuilder,
            locale: $locale,
            titleKey: 'ui.customer_profile_title',
            path: $locale === 'en' ? '/en/account/profile' : '/account/profile',
            data: [
                'customer' => $customer,
                'hasActiveOrder' => $customer->hasActiveOrder(),
                'activeTab' => 'profile',
            ],
        );
    }

    public function updateProfile(CustomerProfileRequest $request): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();
        $validated = $request->validated();

        $customer->update([
            'name' => trim((string) $validated['name']),
            'phone' => (string) $validated['phone'],
            'email' => (string) $validated['email'],
            'locale' => (string) $validated['locale'],
        ]);

        return redirect()
            ->route($this->routeName($locale, 'account.profile'))
            ->with('account_status', __('ui.customer_profile_updated'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:128', 'confirmed'],
        ]);

        if (! Hash::check((string) $validated['current_password'], $customer->password)) {
            return redirect()
                ->route($this->routeName($locale, 'account.profile'))
                ->withErrors(['current_password' => __('ui.customer_current_password_wrong')]);
        }

        $customer->forceFill([
            'password' => (string) $validated['password'],
        ])->save();

        return redirect()
            ->route($this->routeName($locale, 'account.profile'))
            ->with('account_status', __('ui.customer_password_updated'));
    }

    public function exportData(): Response
    {
        $customer = $this->currentCustomer();
        $customer->load(['addresses', 'orders.items', 'wishlistItems.product']);

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'profile' => [
                'name' => $customer->name,
                'phone' => $customer->phone,
                'email' => $customer->email,
                'locale' => $customer->locale,
                'consent_accepted_at' => $customer->consent_accepted_at?->toIso8601String(),
                'created_at' => $customer->created_at?->toIso8601String(),
            ],
            'addresses' => $customer->addresses->map(static fn (CustomerAddress $a): array => [
                'label' => $a->label,
                'recipient_name' => $a->recipient_name,
                'phone' => $a->phone,
                'city' => $a->city,
                'address_line' => $a->address_line,
                'notes' => $a->notes,
                'is_default' => $a->is_default,
            ])->values()->all(),
            'orders' => $customer->orders->map(static fn (Order $o): array => [
                'reference' => $o->reference,
                'status' => $o->status->value,
                'fulfilment' => $o->fulfilment->value,
                'subtotal_piasters' => $o->subtotal,
                'delivery_fee_piasters' => $o->delivery_fee,
                'total_piasters' => $o->total,
                'created_at' => $o->created_at?->toIso8601String(),
                'items' => $o->items->map(static fn ($i): array => [
                    'product_name' => $i->product_name,
                    'quantity' => $i->quantity,
                    'unit_price_piasters' => $i->unit_price,
                    'line_total_piasters' => $i->line_total,
                ])->values()->all(),
            ])->values()->all(),
            'wishlist_products' => $customer->wishlistItems->map(static fn ($w): array => [
                'product_id' => $w->product_id,
                'slug' => $w->product?->slug,
                'added_at' => $w->created_at?->toIso8601String(),
            ])->values()->all(),
        ];

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '{}';

        return response($json, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="tiqnia-account-data.json"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function destroyAccount(Request $request): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();

        $validated = $request->validate([
            'delete_password' => ['required', 'string'],
        ]);

        if (! Hash::check((string) $validated['delete_password'], $customer->password)) {
            return redirect()
                ->route($this->routeName($locale, 'account.profile'))
                ->withErrors(['delete_password' => __('ui.customer_current_password_wrong')]);
        }

        if ($customer->hasActiveOrder()) {
            return redirect()
                ->route($this->routeName($locale, 'account.profile'))
                ->withErrors(['delete_account' => __('ui.customer_delete_blocked_active_order')]);
        }

        DB::transaction(static function () use ($customer): void {
            // Preserve closed order accounting totals while redacting personal data (PDPL 151/2020).
            Order::query()
                ->where('customer_id', $customer->id)
                ->update([
                    'customer_id' => null,
                    'customer_name' => 'Deleted Customer',
                    'customer_phone' => 'REDACTED',
                    'customer_email' => null,
                    'delivery_address' => null,
                ]);

            StockAlert::query()
                ->where('customer_id', $customer->id)
                ->orWhere('email', mb_strtolower(trim($customer->email)))
                ->delete();

            $customer->delete();
        });

        Auth::guard('customer')->logout();
        $request->session()->regenerateToken();

        return redirect()
            ->route($locale === 'en' ? 'public.en.home' : 'public.home')
            ->with('account_status', __('ui.customer_account_deleted'));
    }

    private function currentCustomer(): Customer
    {
        $customer = Auth::guard('customer')->user();

        if (! $customer instanceof Customer) {
            abort(403);
        }

        return $customer;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function renderAccountView(
        string $view,
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        string $locale,
        string $titleKey,
        string $path,
        array $data,
    ): View {
        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $path,
            baseUrl: $origin,
            pageTitle: (string) __($titleKey, locale: $locale),
            description: (string) __('ui.customer_dashboard_subtitle', locale: $locale),
            noIndex: true,
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
            ],
        );

        return view($view, array_merge([
            'shell' => $shell,
            'locale' => $locale,
            'seo' => $seo,
        ], $data));
    }

    private function routeName(string $locale, string $suffix): string
    {
        return ($locale === 'en' ? 'public.en.' : 'public.').$suffix;
    }
}
