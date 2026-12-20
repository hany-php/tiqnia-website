@props([
    'eager' => false,
    'product',
    'locale',
    'headingTag' => 'h2',
    'storefront' => [],
])

@php
    $brandBadge = $product['brand']['badge'] ?? null;
    $sku = $product['sku'] ?? null;
    $hasPrice = (bool) ($product['hasPrice'] ?? ($product['salePrice'] > 0));
    $enableCart = (bool) ($storefront['enableCart'] ?? true);
    $enableWhatsapp = (bool) ($storefront['enableWhatsapp'] ?? true);
    $showBrandBadge = (bool) ($storefront['showCardBrandBadge'] ?? true);
    $showSku = (bool) ($storefront['showCardSku'] ?? true);
    $showStockBadge = (bool) ($storefront['showCardStockBadge'] ?? true);
    $cardStyle = (string) ($storefront['cardStyle'] ?? 'elevated');
    $placeholderStyle = (string) ($storefront['placeholderStyle'] ?? 'illustrated');
    $canAddToCart = $enableCart && $product['inStock'] && $hasPrice;
    $isWishlisted = app(\App\Services\WishlistService::class)->contains((int) $product['id']);
    $isCompared = app(\App\Services\CompareService::class)->contains((int) $product['id']);

    $cardChrome = match ($cardStyle) {
        'bordered' => 'border-2 border-[var(--color-border)] bg-[var(--color-surface-card)] hover:border-[var(--color-primary)]',
        'compact' => 'border border-[var(--color-border)] bg-[var(--color-surface-card)] shadow-2xs hover:border-[var(--color-secondary)] hover:shadow-md',
        default => 'border border-[var(--color-border)] bg-[var(--color-surface-card)] shadow-xs hover:-translate-y-1 hover:border-[var(--color-secondary)] hover:shadow-lg motion-reduce:transform-none',
    };
    $bodyPadding = $cardStyle === 'compact' ? 'p-3.5' : 'p-4 sm:p-5';
@endphp

<article class="tiqnia-card tiqnia-product-card group flex flex-col overflow-hidden rounded-[var(--radius-card)] transition-[transform,box-shadow,border-color] duration-200 {{ $cardChrome }}">
    <div class="relative overflow-hidden border-b border-[var(--color-border)]">
        <x-shop.product-visual :product="$product" variant="card" :placeholder-style="$placeholderStyle" :eager="$eager" />

        <div class="pointer-events-none absolute top-3 inset-x-3 z-[2] flex items-start justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5">
                @if ($showBrandBadge && $brandBadge !== null)
                    <span class="inline-flex items-center rounded-full bg-[var(--color-primary)] px-2.5 py-1 text-[11px] font-bold tracking-wide text-white shadow-xs">
                        {{ $brandBadge }}
                    </span>
                @endif
                @if (! empty($product['hasActiveDiscount']) && (int) ($product['discountPercent'] ?? 0) > 0)
                    <span class="inline-flex items-center gap-1 rounded-full border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-2.5 py-1 text-[11px] font-extrabold text-[var(--color-error)] shadow-xs" dir="ltr">
                        <x-ui.material-icon name="local_offer" class="w-3.5 h-3.5" />
                        <span>-{{ $product['discountPercent'] }}%</span>
                    </span>
                @endif
                @if (! empty($product['isFeatured']))
                    <span class="inline-flex items-center gap-1 rounded-full bg-[var(--color-accent-tint)] border border-[var(--color-accent-border)] px-2.5 py-1 text-[11px] font-bold text-[var(--color-accent-text)] shadow-xs">
                        <x-ui.material-icon name="star" class="w-3.5 h-3.5" />
                        <span>{{ __('ui.store_featured_badge') }}</span>
                    </span>
                @endif
            </div>

            @if ($showStockBadge)
                @if ($product['inStock'])
                    <span class="inline-flex items-center gap-1 rounded-full border {{ $product['lowStock'] ? 'border-[var(--color-accent-border)] bg-[var(--color-accent-tint)] text-[var(--color-accent-text)]' : 'border-[var(--color-success-border)] bg-[var(--color-success-bg)] text-[var(--color-success)]' }} px-2.5 py-1 text-[11px] font-semibold shadow-xs">
                        <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
                        <span>{{ $product['lowStock'] ? __('ui.store_low_stock_short') : __('ui.store_in_stock') }}</span>
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 rounded-full border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-2.5 py-1 text-[11px] font-semibold text-[var(--color-error)] shadow-xs">
                        <span>{{ __('ui.store_out_of_stock') }}</span>
                    </span>
                @endif
            @endif
        </div>
    </div>

    <div class="flex flex-1 flex-col justify-between {{ $bodyPadding }}">
        <div>
            <div class="mb-2 flex flex-wrap items-center justify-between gap-2 text-xs text-[var(--color-text-muted)]">
                <span class="font-medium truncate">{{ $product['categoryName'] }}</span>
                @if ($showSku && $sku !== null)
                    <span dir="ltr" class="max-w-full truncate rounded-md bg-[var(--color-surface)] border border-[var(--color-border)] px-2 py-0.5 font-mono text-[11px] text-[var(--color-text-muted)]">
                        {{ $sku }}
                    </span>
                @endif
            </div>

            <{{ $headingTag }} class="mb-3 min-h-[3rem] text-base sm:text-[17px] font-bold leading-snug text-[var(--color-text)] line-clamp-2">
                <a href="{{ $product['url'] }}" class="tiqnia-card-link transition-colors group-hover:text-[var(--color-primary)]">
                    {{ $product['name'] }}
                </a>
            </{{ $headingTag }}>

            <div class="flex flex-wrap items-baseline justify-between gap-2">
                @if ($hasPrice)
                    <div class="flex flex-wrap items-baseline gap-2">
                        <p class="tiqnia-price-text text-xl font-extrabold tracking-tight">
                            {{ $product['formattedSalePrice'] }}
                        </p>
                        @if (! empty($product['hasActiveDiscount']) && ! empty($product['formattedCompareAtPrice']))
                            <p class="text-xs sm:text-sm font-medium text-[var(--color-text-muted)] line-through">
                                <span class="sr-only">{{ __('ui.store_was_price') }} </span>{{ $product['formattedCompareAtPrice'] }}
                            </p>
                        @endif
                    </div>
                @else
                    <p class="text-sm font-bold text-[var(--color-secondary-dark)]">
                        {{ __('ui.store_price_on_request') }}
                    </p>
                @endif

                @if ((int) ($product['reviewsCount'] ?? 0) > 0)
                    <span class="inline-flex items-center gap-1 text-xs font-bold text-[var(--color-text-muted)]" dir="ltr">
                        <x-ui.material-icon name="star_filled" class="w-3.5 h-3.5 text-amber-500" />
                        <span>{{ number_format((float) $product['reviewsAvg'], 1) }}</span>
                        <span>({{ $product['reviewsCount'] }})</span>
                    </span>
                @endif
            </div>
        </div>

        @if ($canAddToCart || ($enableWhatsapp && $product['whatsappUrl'] !== '') || $enableCart)
            <div class="mt-3 flex items-center justify-between gap-2">
                <form
                    method="POST"
                    action="{{ url($locale === 'en' ? '/en/compare/toggle' : '/compare/toggle') }}"
                    data-compare-form="true"
                >
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product['id'] }}">
                    <button
                        type="submit"
                        data-compare-button
                        data-comparing="{{ $isCompared ? 'true' : 'false' }}"
                        aria-pressed="{{ $isCompared ? 'true' : 'false' }}"
                        class="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs font-semibold transition-colors cursor-pointer {{ $isCompared ? 'border-[var(--color-primary)] bg-[var(--color-primary)]/10 text-[var(--color-primary-text)]' : 'border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text-muted)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary-text)]' }}"
                    >
                        <x-ui.material-icon name="compare_arrows" class="w-4 h-4 shrink-0" />
                        <span>{{ $isCompared ? __('ui.compare_remove_short') : __('ui.compare_add_short') }}</span>
                    </button>
                </form>
                <a
                    href="{{ url($locale === 'en' ? '/en/compare' : '/compare') }}"
                    class="text-xs font-semibold text-[var(--color-text-muted)] hover:text-[var(--color-primary-text)] underline-offset-2 hover:underline"
                >
                    {{ __('ui.compare_link_short') }}
                </a>
            </div>
            <footer class="mt-3 flex items-center gap-2 border-t border-[var(--color-border)] pt-3.5">
                @if ($enableCart)
                    <form
                        method="POST"
                        action="{{ url($locale === 'en' ? '/en/wishlist/toggle' : '/wishlist/toggle') }}"
                        data-wishlist-form="true"
                    >
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product['id'] }}">
                        <button
                            type="submit"
                            data-wishlist-button
                            data-wishlisted="{{ $isWishlisted ? 'true' : 'false' }}"
                            data-testid="wishlist-toggle-{{ $product['id'] }}"
                            aria-pressed="{{ $isWishlisted ? 'true' : 'false' }}"
                            aria-label="{{ $isWishlisted ? __('ui.wishlist_remove_label') : __('ui.wishlist_add_label') }}"
                            @class([
                                'inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[var(--radius-card)] border px-2.5 py-2 transition-colors cursor-pointer',
                                'border-[var(--color-accent)] bg-[var(--color-accent-tint)] text-[var(--color-accent)]' => $isWishlisted,
                                'border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text-muted)] hover:border-[var(--color-accent)] hover:text-[var(--color-accent)]' => ! $isWishlisted,
                            ])
                        >
                            <x-ui.material-icon :name="$isWishlisted ? 'favorite_filled' : 'favorite'" class="w-5 h-5" />
                        </button>
                    </form>
                @endif

                @if ($canAddToCart)
                    @php
                        $sessionCart = session('store.cart', []);
                        $inCartQty = is_array($sessionCart) ? (int) ($sessionCart[$product['id']] ?? 0) : 0;
                        $totalCartQty = is_array($sessionCart) ? array_sum(array_map('intval', $sessionCart)) : 0;
                        $maxCartQty = min(99, max(1, (int) ($product['stockQuantity'] ?? 99)));
                    @endphp
                    <div data-cart-control data-product-id="{{ $product['id'] }}" class="flex-1 min-w-0">
                        <form
                            method="POST"
                            action="{{ url($locale === 'en' ? '/en/cart/add' : '/cart/add') }}"
                            data-ajax-cart-form="true"
                            data-product-id="{{ $product['id'] }}"
                            data-cart-total="{{ $totalCartQty }}"
                            data-cart-summary="{{ __('ui.store_floating_cart_summary', ['count' => $totalCartQty]) }}"
                            data-cart-url="{{ $locale === 'en' ? '/en/cart' : '/cart' }}"
                            data-checkout-url="{{ $locale === 'en' ? '/en/checkout' : '/checkout' }}"
                            data-view-cart-label="{{ __('ui.store_view_cart_btn') }}"
                            data-checkout-label="{{ __('ui.store_checkout_button') }}"
                            @class(['w-full', 'block' => $inCartQty === 0, 'hidden' => $inCartQty > 0])
                        >
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product['id'] }}">
                            <button
                                type="submit"
                                data-in-cart="false"
                                class="inline-flex w-full min-h-[44px] items-center justify-center gap-2 rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-3.5 py-2.5 text-sm font-semibold text-white transition-colors cursor-pointer"
                            >
                                <x-ui.material-icon name="add_shopping_cart" class="w-4 h-4 shrink-0" />
                                <span>{{ __('ui.store_add_to_cart') }}</span>
                            </button>
                        </form>

                        <x-shop.cart-stepper
                            :product-id="$product['id']"
                            :quantity="$inCartQty"
                            :max-quantity="$maxCartQty"
                            :locale="$locale"
                            height-class="min-h-[44px]"
                        />
                    </div>

                    @if ($enableWhatsapp && $product['whatsappUrl'] !== '')
                        <a
                            href="{{ $product['whatsappUrl'] }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[var(--radius-card)] bg-[var(--color-whatsapp)] hover:bg-[var(--color-whatsapp-hover)] px-3 py-2.5 text-sm font-semibold text-white transition-colors"
                            aria-label="{{ __('ui.store_whatsapp_button') }}: {{ $product['name'] }}"
                        >
                            <x-ui.whatsapp-icon class="w-5 h-5" />
                        </a>
                    @endif
                @elseif ($enableWhatsapp && $product['whatsappUrl'] !== '')
                    <a
                        href="{{ $product['whatsappUrl'] }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex flex-1 min-h-[44px] items-center justify-center gap-2 rounded-[var(--radius-card)] bg-[var(--color-whatsapp)] hover:bg-[var(--color-whatsapp-hover)] px-4 py-2.5 text-sm font-semibold text-white transition-colors"
                    >
                        <x-ui.whatsapp-icon class="w-4 h-4" />
                        <span>{{ __('ui.store_whatsapp_button') }}</span>
                    </a>
                @endif
            </footer>
        @endif
    </div>
</article>
