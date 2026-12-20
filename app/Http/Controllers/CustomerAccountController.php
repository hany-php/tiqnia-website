<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\CustomerAddressRequest;
use App\Http\Requests\CustomerProfileRequest;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\Product;
use App\Services\CartService;
use App\Services\CustomerAccount\CustomerAddressService;
use App\Services\CustomerAccount\CustomerOrderService;
use App\Services\CustomerAccount\CustomerPrivacyService;
use App\Services\JsonLdBuilder;
use App\Services\OrderPlacementService;
use App\Services\OrderReturnService;
use App\Services\ProductPresenter;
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
                'latestOrder' => $customer->orders()->whereNull('customer_archived_at')->with('items')->first(),
                'defaultAddress' => $customer->defaultAddress()->first(),
                'ordersCount' => $customer->orders()->whereNull('customer_archived_at')->count(),
                'archivedOrdersCount' => $customer->orders()->whereNotNull('customer_archived_at')->count(),
                'addressesCount' => $customer->addresses()->count(),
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
        ProductPresenter $productPresenter,
    ): View {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();
        $origin = $seoMetaBuilder->resolveOrigin();

        $items = $wishlistService->products()->map(
            static fn (Product $product): array => $productPresenter->publicDto(
                $product,
                $locale,
                $storeSettings->low_stock_threshold,
                $storeSettings->enable_whatsapp_inquiry
                    ? $whatsapp->forProduct((string) $product->getTranslation('name', $locale, true), $origin.$product->publicUrl($locale), $locale)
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
                'archivedCount' => $customer->orders()->whereNotNull('customer_archived_at')->count(),
                'activeTab' => 'orders',
            ],
        );
    }

    public function showOrder(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        OrderReturnService $returnService,
        string $reference,
    ): View {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();
        $order = $this->customerOrderOrFail($customer, $reference, true);
        $order->load(['returns.items', 'items.serials']);
        $returnableQuantities = $returnService->isWithinReturnWindow($order)
            ? $returnService->returnableQuantities($order)
            : [];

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
                'returnableQuantities' => $returnableQuantities,
                'returnWindowDays' => $returnService->windowDays(),
                'canRequestReturn' => $returnableQuantities !== [] && array_sum($returnableQuantities) > 0,
                'activeTab' => 'orders',
            ],
        );
    }

    public function requestReturn(
        Request $request,
        OrderReturnService $returnService,
        string $reference,
    ): RedirectResponse {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();
        $order = $this->customerOrderOrFail($customer, $reference, true);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array'],
            'items.*' => ['nullable', 'integer', 'min:0'],
        ]);

        $quantities = [];
        foreach ($validated['items'] as $orderItemId => $qty) {
            if ((int) $qty > 0) {
                $quantities[(int) $orderItemId] = (int) $qty;
            }
        }

        try {
            $return = $returnService->createReturn(
                order: $order,
                quantitiesByOrderItemId: $quantities,
                reason: (string) $validated['reason'],
                notes: isset($validated['notes']) ? (string) $validated['notes'] : null,
                customerId: $customer->id,
                enforceWindow: true,
            );
        } catch (\LogicException $e) {
            return redirect()
                ->back()
                ->withErrors(['return' => $e->getMessage()]);
        }

        return redirect()
            ->route($this->routeName($locale, 'account.orders.show'), ['reference' => $order->reference])
            ->with('account_success', __('ui.return_request_submitted', ['reference' => $return->reference]));
    }

    public function invoice(Request $request, SiteShellData $siteShellData, string $reference): Response
    {
        $locale = $this->resolveLocale();
        $order = $this->customerOrderOrFail($this->currentCustomer(), $reference, true);

        return response()
            ->view('orders.invoice', [
                'order' => $order,
                'shell' => $siteShellData->build($locale, $request->getPathInfo()),
                'locale' => $locale,
                'backUrl' => route($this->routeName($locale, 'account.orders.show'), ['reference' => $order->reference]),
                'isAdminView' => false,
            ])
            ->header('Cache-Control', 'private, no-store');
    }

    public function reorder(CartService $cart, CustomerOrderService $orderService, string $reference): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $order = $this->customerOrderOrFail($this->currentCustomer(), $reference, true);
        $result = $orderService->reorder($order, $cart);

        if ($result['addedCount'] === 0) {
            return redirect()
                ->route($this->routeName($locale, 'account.orders.show'), ['reference' => $order->reference])
                ->withErrors(['reorder' => __('ui.customer_reorder_none_available')]);
        }

        $flash = count($result['skippedNames']) > 0
            ? __('ui.customer_reorder_partial', ['skipped' => implode('، ', $result['skippedNames'])])
            : __('ui.customer_reorder_success');

        return redirect()
            ->route($locale === 'en' ? 'public.en.store.cart' : 'public.store.cart')
            ->with('cart_notice', $flash);
    }

    public function cancelOrder(OrderPlacementService $placementService, string $reference): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $order = $this->customerOrderOrFail($this->currentCustomer(), $reference);

        if (! $order->canBeCancelledByCustomer()) {
            return redirect()->back()->withErrors(['order' => __('ui.customer_order_cancel_not_allowed')]);
        }

        $placementService->cancel($order);

        return redirect()
            ->route($this->routeName($locale, 'account.orders'))
            ->with('account_status', __('ui.customer_order_cancelled_success', ['reference' => $order->reference]));
    }

    public function archiveOrder(string $reference): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $order = $this->customerOrderOrFail($this->currentCustomer(), $reference);

        if (! $order->canBeArchivedByCustomer()) {
            return redirect()->back()->withErrors(['order' => __('ui.customer_order_archive_not_allowed')]);
        }

        $order->forceFill(['customer_archived_at' => now()])->save();

        return redirect()
            ->route($this->routeName($locale, 'account.orders'))
            ->with('account_status', __('ui.customer_order_archived_success', ['reference' => $order->reference]));
    }

    public function unarchiveOrder(string $reference): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $order = $this->customerOrderOrFail($this->currentCustomer(), $reference);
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

    public function storeAddress(CustomerAddressRequest $request, CustomerAddressService $addressService): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();

        if ($customer->addresses()->count() >= CustomerAddress::MAX_PER_CUSTOMER) {
            return redirect()
                ->route($this->routeName($locale, 'account.addresses'))
                ->withErrors(['address' => __('ui.customer_address_limit_reached')]);
        }

        $addressService->create($customer, $request->validated());

        return redirect()
            ->route($this->routeName($locale, 'account.addresses'))
            ->with('account_status', __('ui.customer_address_saved'));
    }

    public function updateAddress(
        CustomerAddressRequest $request,
        CustomerAddress $address,
        CustomerAddressService $addressService,
    ): RedirectResponse {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();
        abort_if($address->customer_id !== $customer->id, 403);

        $addressService->update($customer, $address, $request->validated());

        return redirect()
            ->route($this->routeName($locale, 'account.addresses'))
            ->with('account_status', __('ui.customer_address_saved'));
    }

    public function setDefaultAddress(CustomerAddress $address, CustomerAddressService $addressService): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();
        abort_if($address->customer_id !== $customer->id, 403);

        $addressService->setDefault($customer, $address);

        return redirect()
            ->route($this->routeName($locale, 'account.addresses'))
            ->with('account_status', __('ui.customer_address_default_updated'));
    }

    public function destroyAddress(CustomerAddress $address, CustomerAddressService $addressService): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();
        abort_if($address->customer_id !== $customer->id, 403);

        $addressService->delete($customer, $address);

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
        $validated = $request->validated();

        $this->currentCustomer()->update([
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

        $customer->forceFill(['password' => (string) $validated['password']])->save();

        return redirect()
            ->route($this->routeName($locale, 'account.profile'))
            ->with('account_status', __('ui.customer_password_updated'));
    }

    public function exportData(CustomerPrivacyService $privacyService): Response
    {
        return response($privacyService->exportPayloadJson($this->currentCustomer()), 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="tiqnia-account-data.json"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function destroyAccount(Request $request, CustomerPrivacyService $privacyService): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $customer = $this->currentCustomer();

        $validated = $request->validate(['delete_password' => ['required', 'string']]);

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

        $privacyService->redactAndDelete($customer);

        Auth::guard('customer')->logout();
        $request->session()->regenerateToken();

        return redirect()
            ->route($locale === 'en' ? 'public.en.home' : 'public.home')
            ->with('account_status', __('ui.customer_account_deleted'));
    }

    private function currentCustomer(): Customer
    {
        $customer = Auth::guard('customer')->user();
        abort_unless($customer instanceof Customer, 403);

        return $customer;
    }

    private function customerOrderOrFail(Customer $customer, string $reference, bool $withItems = false): Order
    {
        return Order::query()
            ->when($withItems, static fn ($q) => $q->with('items'))
            ->where('customer_id', $customer->id)
            ->where('reference', $reference)
            ->firstOrFail();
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
            jsonLdSchemas: [$jsonLdBuilder->localBusiness($shell, $origin, $locale)],
        );

        return view($view, array_merge(['shell' => $shell, 'locale' => $locale, 'seo' => $seo], $data));
    }

    private function routeName(string $locale, string $suffix): string
    {
        return ($locale === 'en' ? 'public.en.' : 'public.').$suffix;
    }
}
