@props([
    'productId',
    'quantity' => 0,
    'maxQuantity' => 99,
    'locale' => 'ar',
    'heightClass' => 'min-h-[44px]',
])

@php
    $qty = max(0, (int) $quantity);
    $maxQty = max(1, min(99, (int) $maxQuantity));
    $updateUrl = url($locale === 'en' ? '/en/cart/update' : '/cart/update');
    $cartUrl = url($locale === 'en' ? '/en/cart' : '/cart');
    $checkoutUrl = url($locale === 'en' ? '/en/checkout' : '/checkout');
    $decLabel = $qty <= 1
        ? __('ui.store_cart_remove_item', [], $locale)
        : __('ui.store_cart_decrease_qty', [], $locale);
@endphp

<div
    data-cart-stepper="true"
    data-product-id="{{ $productId }}"
    data-qty="{{ $qty }}"
    data-max-qty="{{ $maxQty }}"
    data-update-url="{{ $updateUrl }}"
    data-csrf="{{ csrf_token() }}"
    data-label-decrease="{{ __('ui.store_cart_decrease_qty', [], $locale) }}"
    data-label-remove="{{ __('ui.store_cart_remove_item', [], $locale) }}"
    data-label-increase="{{ __('ui.store_cart_increase_qty', [], $locale) }}"
    data-cart-url="{{ $cartUrl }}"
    data-checkout-url="{{ $checkoutUrl }}"
    data-view-cart-label="{{ __('ui.store_view_cart_btn', [], $locale) }}"
    data-checkout-label="{{ __('ui.store_checkout_button', [], $locale) }}"
    data-testid="cart-stepper-{{ $productId }}"
    @class([
        'w-full items-center justify-between gap-1 rounded-[var(--radius-card)] border border-emerald-600/35 bg-emerald-50/80 px-1.5 py-1 text-emerald-900 dark:border-emerald-500/40 dark:bg-emerald-950/35 dark:text-emerald-200 transition-colors',
        $heightClass,
        'inline-flex' => $qty > 0,
        'hidden' => $qty === 0,
    ])
>
    <button
        type="button"
        data-cart-step="dec"
        data-testid="cart-stepper-dec-{{ $productId }}"
        aria-label="{{ $decLabel }}"
        title="{{ $decLabel }}"
        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg hover:bg-emerald-200/70 dark:hover:bg-emerald-900/60 transition-colors cursor-pointer"
    >
        <span data-icon-remove class="{{ $qty <= 1 ? 'inline-flex text-[var(--color-error)]' : 'hidden' }}">
            <x-ui.material-icon name="delete" class="w-4 h-4" />
        </span>
        <span data-icon-dec class="{{ $qty > 1 ? 'inline-flex' : 'hidden' }}">
            <x-ui.material-icon name="remove" class="w-4 h-4" />
        </span>
    </button>

    <span
        data-cart-stepper-count
        data-testid="cart-stepper-count-{{ $productId }}"
        class="min-w-[2ch] px-1 text-center text-sm font-extrabold tabular-nums select-none"
    >{{ $qty }}</span>

    <button
        type="button"
        data-cart-step="inc"
        data-testid="cart-stepper-inc-{{ $productId }}"
        aria-label="{{ __('ui.store_cart_increase_qty', [], $locale) }}"
        title="{{ __('ui.store_cart_increase_qty', [], $locale) }}"
        @disabled($qty >= $maxQty)
        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg hover:bg-emerald-200/70 dark:hover:bg-emerald-900/60 disabled:opacity-40 disabled:cursor-not-allowed transition-colors cursor-pointer"
    >
        <x-ui.material-icon name="add" class="w-4 h-4" />
    </button>
</div>
