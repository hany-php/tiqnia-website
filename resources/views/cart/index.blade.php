@extends('layouts.app', [
    'seo' => $seo ?? null,
    'title' => __('ui.store_cart_title').' | '.$shell->companyName,
    'description' => __('ui.store_cart_subtitle'),
    'loadMaterialSymbolsFont' => $loadMaterialSymbolsFont ?? false,
])

@section('content')
    @php
        $shopUrl = url($locale === 'en' ? '/en/shop' : '/shop');
        $checkoutUrl = url($locale === 'en' ? '/en/checkout' : '/checkout');
        $cartClearUrl = url($locale === 'en' ? '/en/cart/clear' : '/cart/clear');
    @endphp

    <section class="w-full py-10 md:py-14">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-sm text-[var(--color-text-muted)] mb-5">
                <a href="{{ url($locale === 'en' ? '/en' : '/') }}" class="hover:text-[var(--color-primary)]">{{ __('ui.breadcrumb_home') }}</a>
                <span aria-hidden="true">/</span>
                <a href="{{ $shopUrl }}" class="hover:text-[var(--color-primary)]">{{ __('ui.store_page_title') }}</a>
                <span aria-hidden="true">/</span>
                <span class="text-[var(--color-text)] font-medium" aria-current="page">{{ __('ui.store_cart_title') }}</span>
            </nav>

            <div class="mb-7 flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-[var(--color-text)]">
                        {{ __('ui.store_cart_title') }}
                    </h1>
                    @if ($lines !== [] || ($bundleLines ?? []) !== [])
                        <span class="inline-flex items-center rounded-full bg-[var(--color-primary)]/10 border border-[var(--color-primary)]/25 px-3 py-1 text-xs sm:text-sm font-bold text-[var(--color-text)]">
                            {{ __('ui.store_cart_items_badge', ['count' => $itemCount]) }}
                        </span>
                    @endif
                </div>

                @if ($lines !== [] || ($bundleLines ?? []) !== [])
                    <div class="flex flex-wrap items-center gap-2.5">
                        <a
                            href="{{ $shopUrl }}"
                            class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface-card)] hover:border-[var(--color-primary)] px-4 py-2 text-sm font-semibold text-[var(--color-text)] transition-colors"
                        >
                            <x-ui.material-icon name="arrow_back" class="w-4 h-4" />
                            <span>{{ __('ui.store_continue_shopping') }}</span>
                        </a>

                        <button
                            type="button"
                            data-cart-clear-open
                            data-testid="cart-clear-trigger"
                            class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border border-[var(--color-error-border)] bg-[var(--color-error-bg)] hover:bg-[var(--color-error)] hover:text-white px-4 py-2 text-sm font-semibold text-[var(--color-error)] transition-colors"
                        >
                            <x-ui.material-icon name="delete_sweep" class="w-4 h-4" />
                            <span>{{ __('ui.store_cart_clear_all') }}</span>
                        </button>
                    </div>
                @endif
            </div>

            @if (session('cart_success'))
                <div
                    role="status"
                    aria-live="polite"
                    class="mb-6 flex items-center gap-2.5 rounded-xl border border-[var(--color-success-border)] bg-[var(--color-success-bg)] px-4 py-3.5 text-sm font-semibold text-[var(--color-success)]"
                >
                    <x-ui.material-icon name="check_circle" class="w-5 h-5" />
                    <span>{{ session('cart_success') }}</span>
                </div>
            @endif

            @if ($errors->has('cart'))
                <div
                    role="alert"
                    class="mb-6 rounded-xl border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-4 py-3.5 text-sm font-semibold text-[var(--color-error)]"
                >
                    {{ $errors->first('cart') }}
                </div>
            @endif

            @if ($lines === [] && ($bundleLines ?? []) === [])
                <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] px-6 py-16 text-center shadow-xs">
                    <div class="mx-auto mb-5 flex h-20 w-20 items-center justify-center rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-primary)]">
                        <x-ui.material-icon name="shopping_cart" class="w-10 h-10" />
                    </div>
                    <h2 class="text-xl sm:text-2xl font-bold text-[var(--color-text)] mb-2">
                        {{ __('ui.store_cart_empty') }}
                    </h2>
                    <p class="mx-auto max-w-md text-sm sm:text-base text-[var(--color-text-muted)] mb-7">
                        {{ __('ui.store_cart_empty_hint') }}
                    </p>
                    <a
                        href="{{ $shopUrl }}"
                        class="inline-flex items-center justify-center gap-2 min-h-[48px] rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-7 py-3 font-bold text-white transition-colors"
                    >
                        <x-ui.material-icon name="storefront" class="w-5 h-5" />
                        <span>{{ __('ui.store_continue_shopping') }}</span>
                    </a>
                </div>
            @else
                <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_360px] gap-8 items-start">
                    {{-- Cart Items List --}}
                    <div class="space-y-4">
                        @foreach (($bundleLines ?? []) as $bundleLine)
                            <article class="flex flex-col sm:flex-row gap-4 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-4 sm:p-5 shadow-xs">
                                <a href="{{ $bundleLine['url'] }}" aria-label="{{ $bundleLine['name'] }}" class="relative h-28 w-full sm:w-36 shrink-0 overflow-hidden rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)]">
                                    <x-bundles.cover-collage :bundle="$bundleLine['bundle']" :locale="$locale" :title="$bundleLine['name']" />
                                    @if (($bundleLine['savingsPercent'] ?? 0) > 0)
                                        <span class="absolute top-1.5 start-1.5 rounded-full border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-2 py-0.5 text-[11px] font-extrabold text-[var(--color-error)]" dir="ltr">
                                            -{{ $bundleLine['savingsPercent'] }}%
                                        </span>
                                    @endif
                                </a>

                                <div class="flex flex-1 flex-col justify-between gap-3 min-w-0">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <span class="mb-1 inline-flex items-center gap-1 rounded-full bg-[var(--color-surface)] border border-[var(--color-border)] px-2.5 py-0.5 text-[11px] font-bold text-[var(--color-primary-text)]">
                                                <x-ui.material-icon name="inventory" class="w-3.5 h-3.5" />
                                                <span>{{ __('ui.bundle_badge') }}</span>
                                            </span>
                                            <h2 class="text-base sm:text-lg font-bold text-[var(--color-text)] leading-snug">
                                                <a href="{{ $bundleLine['url'] }}" class="hover:text-[var(--color-primary-text)] transition-colors">
                                                    {{ $bundleLine['name'] }}
                                                </a>
                                            </h2>
                                            <p class="mt-1 text-xs text-[var(--color-text-muted)]">
                                                {{ __('ui.bundle_includes_count', ['count' => $bundleLine['componentsCount']]) }}
                                            </p>
                                            @if (! $bundleLine['inStock'])
                                                <p class="mt-1 inline-flex items-center gap-1 rounded-full border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-2.5 py-0.5 text-xs font-semibold text-[var(--color-error)]">
                                                    {{ __('ui.store_cart_out_of_stock') }}
                                                </p>
                                            @endif
                                        </div>

                                        <div class="text-end shrink-0">
                                            <p class="tiqnia-price-text text-lg sm:text-xl font-extrabold whitespace-nowrap">
                                                {{ $bundleLine['formattedLineTotal'] }}
                                            </p>
                                            @if (($bundleLine['savingsLine'] ?? 0) > 0)
                                                <p class="text-xs text-[var(--color-text-muted)] line-through whitespace-nowrap">
                                                    {{ $bundleLine['formattedOriginalLineTotal'] }}
                                                </p>
                                                <p class="mt-0.5 inline-flex items-center gap-1 rounded-full border border-[var(--color-success-border)] bg-[var(--color-success-bg)] px-2 py-0.5 text-[11px] font-bold text-[var(--color-success)] whitespace-nowrap">
                                                    <x-ui.material-icon name="local_offer" class="w-3 h-3" />
                                                    <span>{{ __('ui.bundle_you_save', ['amount' => $bundleLine['formattedSavingsLine']]) }}</span>
                                                </p>
                                            @endif
                                        </div>
                                    </div>

                                    @if (! empty($bundleLine['components']))
                                        <ul class="divide-y divide-[var(--color-border)] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)]/60">
                                            @foreach ($bundleLine['components'] as $component)
                                                <li class="flex items-center justify-between gap-2.5 px-3 py-2 text-xs">
                                                    <div class="flex items-center gap-2 min-w-0">
                                                        @if (! empty($component['thumb']))
                                                            <img src="{{ $component['thumb'] }}" alt="{{ $component['name'] }}" width="32" height="32" loading="lazy" class="h-8 w-8 shrink-0 rounded-md border border-[var(--color-border)] bg-white object-contain p-0.5">
                                                        @endif
                                                        <a href="{{ $component['url'] }}" class="font-semibold text-[var(--color-text)] hover:text-[var(--color-primary-text)] truncate">
                                                            {{ $component['name'] }}
                                                        </a>
                                                    </div>
                                                    <span class="text-[11px] font-bold text-[var(--color-text-muted)] shrink-0 whitespace-nowrap">
                                                        <span dir="ltr">× {{ $component['quantity'] }}</span> · {{ $component['formattedLineTotal'] }}
                                                    </span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif

                                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[var(--color-border)] pt-3">
                                        <form method="POST" action="{{ url($locale === 'en' ? '/en/cart/bundle/update' : '/cart/bundle/update') }}" class="flex items-center gap-2">
                                            @csrf
                                            <input type="hidden" name="bundle_id" value="{{ $bundleLine['bundle']->id }}">
                                            <label class="sr-only" for="bundle-qty-{{ $bundleLine['bundle']->id }}">{{ __('ui.store_quantity') }}</label>
                                            <input
                                                type="number"
                                                id="bundle-qty-{{ $bundleLine['bundle']->id }}"
                                                name="quantity"
                                                value="{{ $bundleLine['quantity'] }}"
                                                min="0"
                                                max="{{ $bundleLine['maxQuantity'] }}"
                                                class="h-10 w-16 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] text-center text-sm font-bold text-[var(--color-text)]"
                                            >
                                            <button type="submit" class="min-h-[40px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] hover:border-[var(--color-primary)] px-3 py-1.5 text-xs sm:text-sm font-semibold text-[var(--color-text)] cursor-pointer">
                                                {{ __('ui.store_update') }}
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ url($locale === 'en' ? '/en/cart/bundle/remove' : '/cart/bundle/remove') }}">
                                            @csrf
                                            <input type="hidden" name="bundle_id" value="{{ $bundleLine['bundle']->id }}">
                                            <button type="submit" class="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs sm:text-sm font-semibold text-[var(--color-error)] hover:bg-[var(--color-error-bg)] cursor-pointer">
                                                <x-ui.material-icon name="delete" class="w-4 h-4" />
                                                <span>{{ __('ui.store_remove') }}</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        @endforeach

                        @foreach ($lines as $line)
                            <article class="flex flex-col sm:flex-row gap-4 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-4 sm:p-5 shadow-xs transition-colors hover:border-[var(--color-secondary)]">
                                <a href="{{ $line['url'] }}" aria-label="{{ $line['name'] }}" class="block w-full sm:w-32 shrink-0 overflow-hidden rounded-xl">
                                    <x-shop.product-visual
                                        :product="$line"
                                        variant="thumb"
                                        :placeholder-style="$placeholderStyle ?? 'illustrated'"
                                    />
                                </a>

                                <div class="flex flex-1 flex-col justify-between gap-3 min-w-0">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            @if ($line['categoryName'] !== '')
                                                <p class="text-xs font-medium text-[var(--color-text-muted)] mb-1">
                                                    {{ $line['categoryName'] }}
                                                    @if ($line['sku'] !== null)
                                                        <span class="mx-1" aria-hidden="true">·</span>
                                                        <code dir="ltr" class="font-mono text-[11px]">{{ $line['sku'] }}</code>
                                                    @endif
                                                </p>
                                            @endif

                                            <h2 class="text-base sm:text-lg font-bold text-[var(--color-text)] leading-snug">
                                                <a href="{{ $line['url'] }}" class="hover:text-[var(--color-primary)] transition-colors">
                                                    {{ $line['name'] }}
                                                </a>
                                            </h2>

                                            <p class="mt-1 text-sm text-[var(--color-text-muted)]">
                                                {{ __('ui.store_cart_unit_price') }}: <strong class="text-[var(--color-text)]">{{ $line['formattedUnitPrice'] }}</strong>
                                            </p>

                                            @if (! $line['inStock'])
                                                <p class="mt-1 inline-flex items-center gap-1 rounded-full border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-2.5 py-0.5 text-xs font-semibold text-[var(--color-error)]">
                                                    {{ __('ui.store_cart_out_of_stock') }}
                                                </p>
                                            @endif
                                        </div>

                                        <p class="tiqnia-price-text text-lg sm:text-xl font-extrabold whitespace-nowrap">
                                            {{ $line['formattedLineTotal'] }}
                                        </p>
                                    </div>

                                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[var(--color-border)] pt-3">
                                        <form method="POST" action="{{ url($locale === 'en' ? '/en/cart/update' : '/cart/update') }}" class="flex items-center gap-2" data-cart-qty-form>
                                            @csrf
                                            <input type="hidden" name="product_id" value="{{ $line['product']->id }}">
                                            <label class="sr-only" for="qty-{{ $line['product']->id }}">{{ __('ui.store_quantity') }}</label>
                                            <div class="inline-flex items-center overflow-hidden rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)]">
                                                <button
                                                    type="button"
                                                    data-qty-step="-1"
                                                    aria-label="{{ __('ui.store_cart_decrease_qty') }}"
                                                    class="inline-flex h-10 w-10 items-center justify-center text-[var(--color-text)] hover:bg-[var(--color-surface-card)] transition-colors"
                                                >
                                                    <x-ui.material-icon name="remove" class="w-4 h-4" />
                                                </button>
                                                <input
                                                    type="number"
                                                    id="qty-{{ $line['product']->id }}"
                                                    name="quantity"
                                                    value="{{ $line['quantity'] }}"
                                                    min="0"
                                                    max="{{ $line['maxQuantity'] }}"
                                                    class="h-10 w-14 border-0 bg-transparent text-center text-sm font-bold text-[var(--color-text)] focus:outline-none"
                                                >
                                                <button
                                                    type="button"
                                                    data-qty-step="1"
                                                    aria-label="{{ __('ui.store_cart_increase_qty') }}"
                                                    class="inline-flex h-10 w-10 items-center justify-center text-[var(--color-text)] hover:bg-[var(--color-surface-card)] transition-colors"
                                                >
                                                    <x-ui.material-icon name="add" class="w-4 h-4" />
                                                </button>
                                            </div>
                                            <button
                                                type="submit"
                                                class="min-h-[40px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] hover:border-[var(--color-primary)] px-3 py-1.5 text-xs sm:text-sm font-semibold text-[var(--color-text)] transition-colors"
                                            >
                                                {{ __('ui.store_update') }}
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ url($locale === 'en' ? '/en/cart/remove' : '/cart/remove') }}">
                                            @csrf
                                            <input type="hidden" name="product_id" value="{{ $line['product']->id }}">
                                            <button
                                                type="submit"
                                                class="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs sm:text-sm font-semibold text-[var(--color-error)] hover:bg-[var(--color-error-bg)] transition-colors"
                                            >
                                                <x-ui.material-icon name="delete" class="w-4 h-4" />
                                                <span>{{ __('ui.store_remove') }}</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        @endforeach

                        <noscript>
                            <form method="POST" action="{{ $cartClearUrl }}" class="pt-2">
                                @csrf
                                <button
                                    type="submit"
                                    class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-4 py-2 text-sm font-semibold text-[var(--color-error)]"
                                >
                                    {{ __('ui.store_cart_clear_all') }}
                                </button>
                            </form>
                        </noscript>
                    </div>

                    {{-- Sticky Order Summary Card --}}
                    <aside class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 shadow-xs lg:sticky lg:top-24">
                        <h2 class="text-lg font-extrabold text-[var(--color-text)] pb-4 border-b border-[var(--color-border)]">
                            {{ __('ui.store_order_summary') }}
                        </h2>

                        <dl class="mt-4 space-y-3 text-sm">
                            <div class="flex items-center justify-between gap-2 text-[var(--color-text-muted)]">
                                <dt>{{ __('ui.store_cart_items_count_label') }}</dt>
                                <dd class="font-semibold text-[var(--color-text)]">{{ $itemCount }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-2 text-[var(--color-text-muted)]">
                                <dt>{{ __('ui.store_subtotal') }}</dt>
                                <dd class="font-semibold text-[var(--color-text)]">{{ $formattedSubtotal }}</dd>
                            </div>
                            @if (($totalBundleSavings ?? 0) > 0)
                                <div class="flex items-center justify-between gap-2 text-[var(--color-success)]">
                                    <dt class="inline-flex items-center gap-1 font-semibold">
                                        <x-ui.material-icon name="local_offer" class="w-4 h-4" />
                                        <span>{{ __('ui.bundle_cart_total_savings') }}</span>
                                    </dt>
                                    <dd class="font-extrabold whitespace-nowrap"><span dir="ltr">-{{ number_format($totalBundleSavings / 100, 2) }}</span> {{ $locale === 'en' ? 'EGP' : 'ج.م' }}</dd>
                                </div>
                            @endif
                            @if (! empty($appliedCouponCode) && ($discountAmount ?? 0) > 0)
                                <div class="flex items-center justify-between gap-2 text-emerald-700 dark:text-emerald-400">
                                    <dt>{{ __('ui.store_coupon_discount') }} (<span dir="ltr" class="font-mono font-bold">{{ $appliedCouponCode }}</span>)</dt>
                                    <dd class="font-bold" dir="ltr">-{{ $formattedDiscountAmount }}</dd>
                                </div>
                            @endif
                            <div class="flex items-center justify-between gap-2 border-t border-[var(--color-border)] pt-3 text-base">
                                <dt class="font-bold text-[var(--color-text)]">{{ __('ui.store_subtotal') }}</dt>
                                <dd class="tiqnia-price-text text-xl font-extrabold">{{ $formattedNetSubtotal ?? $formattedSubtotal }}</dd>
                            </div>
                        </dl>

                        {{-- Promo Coupon Form --}}
                        <div class="mt-4 border-t border-[var(--color-border)] pt-4 space-y-2">
                            @if (session('coupon_success'))
                                <p role="status" class="text-xs font-semibold text-[var(--color-success)]">{{ session('coupon_success') }}</p>
                            @endif
                            @if (! empty($couponNotice))
                                <p role="status" class="text-xs font-semibold text-[var(--color-error)]">{{ $couponNotice }}</p>
                            @endif
                            @error('coupon_code')
                                <p role="alert" class="text-xs font-semibold text-[var(--color-error)]">{{ $message }}</p>
                            @enderror

                            @if (! empty($appliedCouponCode))
                                <div class="flex items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3 py-2 text-xs">
                                    <span class="font-bold text-emerald-800" dir="ltr">{{ $appliedCouponCode }}</span>
                                    <form method="POST" action="{{ url($locale === 'en' ? '/en/cart/coupon/remove' : '/cart/coupon/remove') }}">
                                        @csrf
                                        <button type="submit" class="font-semibold text-[var(--color-error)] hover:underline cursor-pointer">
                                            {{ __('ui.store_coupon_remove') }}
                                        </button>
                                    </form>
                                </div>
                            @else
                                <form method="POST" action="{{ url($locale === 'en' ? '/en/cart/coupon' : '/cart/coupon') }}" class="flex min-w-0 items-center gap-2">
                                    @csrf
                                    <label for="cart-coupon-code" class="sr-only">{{ __('ui.store_coupon_code_label') }}</label>
                                    <input
                                        type="text"
                                        id="cart-coupon-code"
                                        name="coupon_code"
                                        maxlength="40"
                                        dir="ltr"
                                        placeholder="{{ __('ui.store_coupon_placeholder') }}"
                                        class="min-h-[42px] min-w-0 w-full flex-1 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-2 text-sm uppercase text-[var(--color-text)] focus-visible:border-[var(--color-primary)]"
                                    >
                                    <button
                                        type="submit"
                                        class="min-h-[42px] shrink-0 rounded-xl border border-[var(--color-primary)] px-3.5 py-2 text-xs font-bold text-[var(--color-primary)] hover:bg-[var(--color-primary)] hover:text-white transition-colors cursor-pointer"
                                    >
                                        {{ __('ui.store_coupon_apply') }}
                                    </button>
                                </form>
                            @endif
                        </div>
                        <p class="mt-3 text-xs text-[var(--color-text-muted)] leading-relaxed">
                            {{ __('ui.store_cart_delivery_calculated_at_checkout', ['fee' => $formattedDeliveryFee]) }}
                        </p>

                        <div class="mt-6 flex flex-col gap-3">
                            <a
                                href="{{ $checkoutUrl }}"
                                class="inline-flex min-h-[48px] w-full items-center justify-center gap-2 rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-6 py-3 font-bold text-white transition-colors"
                            >
                                <x-ui.material-icon name="check_circle" class="w-5 h-5" />
                                <span>{{ __('ui.store_go_to_checkout') }}</span>
                            </a>

                            @if (! empty($whatsappUrl ?? ''))
                                <a
                                    href="{{ $whatsappUrl }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-[48px] w-full items-center justify-center gap-2 rounded-[var(--radius-card)] bg-[var(--color-whatsapp)] hover:bg-[var(--color-whatsapp-hover)] px-6 py-3 font-bold text-white transition-colors"
                                >
                                    <x-ui.whatsapp-icon class="w-5 h-5" />
                                    <span>{{ __('ui.store_whatsapp_button') }}</span>
                                </a>
                            @endif
                        </div>

                        <ul class="mt-5 space-y-2 border-t border-[var(--color-border)] pt-4 text-xs text-[var(--color-text-muted)]">
                            <li class="flex items-center gap-2">
                                <x-ui.material-icon name="payments" class="w-4 h-4 text-[var(--color-secondary-dark)]" />
                                <span>{{ __('ui.store_trust_cod') }}</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <x-ui.material-icon name="local_shipping" class="w-4 h-4 text-[var(--color-secondary-dark)]" />
                                <span>{{ __('ui.store_trust_delivery') }}</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <x-ui.material-icon name="verified" class="w-4 h-4 text-[var(--color-secondary-dark)]" />
                                <span>{{ __('ui.store_trust_support') }}</span>
                            </li>
                        </ul>
                    </aside>
                </div>

                {{-- Native Confirmation Modal Dialog for Clearing the Entire Cart --}}
                <dialog
                    id="cart-clear-dialog"
                    closedby="any"
                    aria-labelledby="cart-clear-dialog-title"
                    data-testid="cart-clear-dialog"
                    class="tiqnia-confirm-dialog"
                >
                    <div class="p-6">
                        <div class="mb-4 flex items-center gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[var(--color-error-bg)] text-[var(--color-error)]">
                                <x-ui.material-icon name="delete_sweep" class="w-6 h-6" />
                            </span>
                            <h2 id="cart-clear-dialog-title" class="text-lg font-bold text-[var(--color-text)]">
                                {{ __('ui.store_cart_clear_confirm_title') }}
                            </h2>
                        </div>
                        <p class="text-sm text-[var(--color-text-muted)] leading-relaxed mb-6">
                            {{ __('ui.store_cart_clear_confirm_body') }}
                        </p>
                        <div class="flex flex-wrap items-center justify-end gap-3">
                            <button
                                type="button"
                                data-cart-clear-cancel
                                autofocus
                                class="min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] hover:border-[var(--color-primary)] px-4 py-2 text-sm font-semibold text-[var(--color-text)] transition-colors"
                            >
                                {{ __('ui.store_cart_clear_cancel') }}
                            </button>
                            <form method="POST" action="{{ $cartClearUrl }}">
                                @csrf
                                <button
                                    type="submit"
                                    data-testid="cart-clear-confirm-btn"
                                    class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl bg-[var(--color-error)] hover:opacity-90 px-4 py-2 text-sm font-bold text-white transition-opacity"
                                >
                                    <x-ui.material-icon name="delete_sweep" class="w-4 h-4" />
                                    <span>{{ __('ui.store_cart_clear_confirm_btn') }}</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </dialog>
            @endif
        </div>
    </section>
@endsection
