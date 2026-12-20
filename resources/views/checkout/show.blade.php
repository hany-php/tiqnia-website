@extends('layouts.app', [
    'seo' => $seo ?? null,
    'title' => __('ui.store_checkout_title').' | '.$shell->companyName,
    'description' => __('ui.store_checkout_subtitle'),
])

@section('content')
    <section class="w-full py-12 md:py-16">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <h1 id="checkout-form-heading" class="text-3xl font-bold text-[var(--color-text)] mb-4">
                {{ __('ui.store_checkout_title') }}
            </h1>

            @if (! empty($customer))
                <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 flex flex-wrap items-center justify-between gap-2">
                    <span>{{ __('ui.customer_checkout_logged_in_as', ['name' => $customer->name]) }}</span>
                    <a href="{{ url($locale === 'en' ? '/en/account/addresses' : '/account/addresses') }}" class="font-bold underline">
                        {{ __('ui.customer_manage_addresses') }}
                    </a>
                </div>
            @elseif (! empty($customerAccountsEnabled))
                <div class="mb-6 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface-card)] px-4 py-3 text-sm text-[var(--color-text-muted)] flex flex-wrap items-center justify-between gap-2">
                    <span>{{ __('ui.customer_checkout_guest_prompt') }}</span>
                    <a href="{{ url($locale === 'en' ? '/en/account/login' : '/account/login') }}" class="font-bold text-[var(--color-primary)] hover:underline">
                        {{ __('ui.customer_login_submit') }}
                    </a>
                </div>
            @endif

            @if ($errors->has('checkout_form') || $errors->has('cf-turnstile-response') || $errors->has('cart') || $errors->has('coupon_code'))
                <div
                    data-testid="checkout-error-alert"
                    role="alert"
                    class="mb-6 rounded-xl border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-4 py-3.5 text-sm font-semibold text-[var(--color-error)]"
                >
                    {{ $errors->first('checkout_form') ?: ($errors->first('cf-turnstile-response') ?: ($errors->first('cart') ?: $errors->first('coupon_code'))) }}
                </div>
            @endif

            <div
                data-checkout-summary
                data-subtotal="{{ (int) $subtotal }}"
                data-discount="{{ (int) ($discountAmount ?? 0) }}"
                data-delivery-fee="{{ (int) $deliveryFee }}"
                data-currency="{{ $locale === 'en' ? 'EGP' : 'ج.م' }}"
                data-free-label="{{ __('ui.store_delivery_free') }}"
                class="grid grid-cols-1 lg:grid-cols-5 gap-8"
            >
                <div class="lg:col-span-3">
                    <form
                        method="POST"
                        action="{{ url($locale === 'en' ? '/en/checkout' : '/checkout') }}"
                        aria-labelledby="checkout-form-heading"
                        data-tiqnia-contact-form
                        class="space-y-5"
                    >
                        @csrf
                        <x-honeypot />
                        @if (! empty($appliedCouponCode))
                            <input type="hidden" name="coupon_code" value="{{ $appliedCouponCode }}">
                        @endif

                        <div>
                            <label for="checkout-name" class="block text-sm font-semibold text-[var(--color-text)] mb-1.5">
                                {{ __('ui.store_checkout_name') }}
                                <span class="text-[var(--color-error)]" aria-hidden="true">*</span>
                                <span class="sr-only">({{ __('ui.required_indicator') }})</span>
                            </label>
                            <input
                                type="text"
                                id="checkout-name"
                                name="name"
                                value="{{ old('name', $defaultAddress->recipient_name ?? $customer->name ?? '') }}"
                                required
                                minlength="2"
                                maxlength="120"
                                autocomplete="name"
                                enterkeyhint="next"
                                data-error="checkout-name-error"
                                @if ($errors->has('name')) data-server-invalid="true" @endif
                                class="tiqnia-form-control w-full min-h-[48px] rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] px-4 py-2.5 text-[var(--color-text)] focus-visible:border-[var(--color-primary)]"
                            >
                            <p id="checkout-name-error" class="tiqnia-form-error items-center gap-1.5 mt-1.5 text-xs font-medium text-[var(--color-error)]">
                                <span role="img" aria-label="{{ __('ui.error_prefix') }}">⚠</span>
                                <span>{{ $errors->first('name') ?: __('ui.store_checkout_error_name') }}</span>
                            </p>
                        </div>

                        <div>
                            <label for="checkout-phone" class="block text-sm font-semibold text-[var(--color-text)] mb-1.5">
                                {{ __('ui.store_checkout_phone') }}
                                <span class="text-[var(--color-error)]" aria-hidden="true">*</span>
                                <span class="sr-only">({{ __('ui.required_indicator') }})</span>
                            </label>
                            <input
                                type="tel"
                                id="checkout-phone"
                                name="phone"
                                value="{{ old('phone', $defaultAddress->phone ?? $customer->phone ?? '') }}"
                                required
                                pattern="[0-9+\-\s\(\)]{7,25}"
                                maxlength="30"
                                dir="ltr"
                                inputmode="tel"
                                autocomplete="tel"
                                autocorrect="off"
                                autocapitalize="none"
                                spellcheck="false"
                                enterkeyhint="next"
                                data-error="checkout-phone-error"
                                @if ($errors->has('phone')) data-server-invalid="true" @endif
                                class="tiqnia-form-control w-full min-h-[48px] rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] px-4 py-2.5 text-[var(--color-text)] focus-visible:border-[var(--color-primary)]"
                            >
                            <p id="checkout-phone-error" class="tiqnia-form-error items-center gap-1.5 mt-1.5 text-xs font-medium text-[var(--color-error)]">
                                <span role="img" aria-label="{{ __('ui.error_prefix') }}">⚠</span>
                                <span>{{ $errors->first('phone') ?: __('ui.store_checkout_error_phone') }}</span>
                            </p>
                        </div>

                        <div>
                            <label for="checkout-email" class="block text-sm font-semibold text-[var(--color-text)] mb-1.5">
                                {{ __('ui.store_checkout_email') }}
                            </label>
                            <input
                                type="email"
                                id="checkout-email"
                                name="email"
                                value="{{ old('email', $customer->email ?? '') }}"
                                maxlength="150"
                                dir="ltr"
                                autocomplete="email"
                                data-error="checkout-email-error"
                                @if ($errors->has('email')) data-server-invalid="true" @endif
                                class="tiqnia-form-control w-full min-h-[48px] rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] px-4 py-2.5 text-[var(--color-text)] focus-visible:border-[var(--color-primary)]"
                            >
                            <p id="checkout-email-error" class="tiqnia-form-error items-center gap-1.5 mt-1.5 text-xs font-medium text-[var(--color-error)]">
                                <span role="img" aria-label="{{ __('ui.error_prefix') }}">⚠</span>
                                <span>{{ $errors->first('email') ?: __('ui.contact_error_email') }}</span>
                            </p>
                        </div>

                        <fieldset class="space-y-2">
                            <legend class="text-sm font-semibold text-[var(--color-text)] mb-2">
                                {{ __('ui.store_checkout_fulfilment') }}
                                <span class="text-[var(--color-error)]" aria-hidden="true">*</span>
                                <span class="sr-only">({{ __('ui.required_indicator') }})</span>
                            </legend>
                            <label for="fulfilment-pickup" class="flex items-center gap-3 min-h-[48px] px-4 py-2.5 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] cursor-pointer">
                                <input
                                    type="radio"
                                    id="fulfilment-pickup"
                                    name="fulfilment"
                                    value="pickup"
                                    class="h-4 w-4 accent-[var(--color-primary)]"
                                    @checked(old('fulfilment', 'pickup') === 'pickup')
                                >
                                <span class="text-sm font-medium text-[var(--color-text)]">{{ __('ui.fulfilment_pickup') }}</span>
                            </label>
                            <label for="fulfilment-delivery" class="flex items-center gap-3 min-h-[48px] px-4 py-2.5 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] cursor-pointer">
                                <input
                                    type="radio"
                                    id="fulfilment-delivery"
                                    name="fulfilment"
                                    value="tahta_delivery"
                                    class="h-4 w-4 accent-[var(--color-primary)]"
                                    @checked(old('fulfilment') === 'tahta_delivery')
                                >
                                <span class="text-sm font-medium text-[var(--color-text)]">
                                    {{ __('ui.fulfilment_tahta_delivery') }}
                                    @if (empty($shippingZones))
                                        @if ($deliveryFee > 0)
                                            ({{ $formattedDeliveryFee }})
                                        @else
                                            ({{ __('ui.store_delivery_free') }})
                                        @endif
                                    @endif
                                </span>
                            </label>
                            @error('fulfilment')
                                <p class="text-xs font-medium text-[var(--color-error)] mt-1">{{ $message }}</p>
                            @enderror
                        </fieldset>

                        @if (! empty($shippingZones))
                            @php
                                $selectedZoneId = old('shipping_zone_id', $shippingZones[0]['id'] ?? null);
                                $isDeliverySelected = old('fulfilment', 'pickup') === 'tahta_delivery';
                            @endphp
                            <div
                                data-checkout-zone-wrapper
                                class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-4 space-y-2 @if (! $isDeliverySelected) hidden @endif"
                            >
                                <label for="checkout-shipping-zone" class="block text-sm font-semibold text-[var(--color-text)]">
                                    {{ __('ui.store_checkout_shipping_zone') }}
                                    <span class="text-[var(--color-error)]" aria-hidden="true">*</span>
                                </label>
                                <select
                                    id="checkout-shipping-zone"
                                    name="shipping_zone_id"
                                    data-checkout-zone
                                    class="tiqnia-form-control w-full min-h-[46px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2 text-sm text-[var(--color-text)] focus-visible:border-[var(--color-primary)]"
                                >
                                    @foreach ($shippingZones as $zone)
                                        <option
                                            value="{{ $zone['id'] }}"
                                            data-effective-fee="{{ $zone['effectiveFee'] }}"
                                            data-eta="{{ $zone['estimatedDelivery'] }}"
                                            data-free-threshold="{{ $zone['formattedThreshold'] ?? '' }}"
                                            data-free-applied="{{ $zone['isFreeByThreshold'] ? '1' : '0' }}"
                                            @selected((string) $selectedZoneId === (string) $zone['id'])
                                        >
                                            {{ $zone['name'] }} — {{ $zone['formattedEffectiveFee'] }}@if ($zone['estimatedDelivery'] !== '') ({{ $zone['estimatedDelivery'] }})@endif
                                        </option>
                                    @endforeach
                                </select>
                                <p data-checkout-zone-meta class="text-xs text-[var(--color-text-muted)]"></p>
                                @error('shipping_zone_id')
                                    <p class="text-xs font-medium text-[var(--color-error)]">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif

                        <div>
                            <label for="checkout-address" class="block text-sm font-semibold text-[var(--color-text)] mb-1">
                                {{ __('ui.store_checkout_address') }}
                                <span data-checkout-address-required class="text-[var(--color-error)] @if (old('fulfilment', 'pickup') !== 'tahta_delivery') hidden @endif" aria-hidden="true">*</span>
                            </label>
                            <span id="checkout-address-hint" class="block text-xs text-[var(--color-text-muted)] mb-1.5">
                                {{ __('ui.store_checkout_address_hint') }}
                            </span>
                            <textarea
                                id="checkout-address"
                                name="delivery_address"
                                data-checkout-address
                                @if (old('fulfilment', 'pickup') === 'tahta_delivery') required @endif
                                rows="2"
                                maxlength="300"
                                autocomplete="street-address"
                                aria-describedby="checkout-address-hint"
                                data-error="checkout-address-error"
                                @if ($errors->has('delivery_address')) data-server-invalid="true" @endif
                                class="tiqnia-form-control w-full rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] px-4 py-2.5 text-[var(--color-text)] focus-visible:border-[var(--color-primary)]"
                            >{{ old('delivery_address', isset($defaultAddress) && $defaultAddress !== null ? $defaultAddress->formattedFullAddress() : '') }}</textarea>
                            <p id="checkout-address-error" class="tiqnia-form-error items-center gap-1.5 mt-1.5 text-xs font-medium text-[var(--color-error)]">
                                <span role="img" aria-label="{{ __('ui.error_prefix') }}">⚠</span>
                                <span>{{ $errors->first('delivery_address') ?: __('ui.store_checkout_error_address') }}</span>
                            </p>
                        </div>

                        <div>
                            <label for="checkout-notes" class="block text-sm font-semibold text-[var(--color-text)] mb-1.5">
                                {{ __('ui.store_checkout_notes') }}
                            </label>
                            <textarea
                                id="checkout-notes"
                                name="notes"
                                rows="3"
                                maxlength="500"
                                class="tiqnia-form-control w-full rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] px-4 py-2.5 text-[var(--color-text)] focus-visible:border-[var(--color-primary)]"
                            >{{ old('notes') }}</textarea>
                        </div>

                        <div>
                            <div class="flex items-start gap-3">
                                <input
                                    type="checkbox"
                                    id="checkout-consent"
                                    name="consent"
                                    value="1"
                                    required
                                    @checked((bool) old('consent'))
                                    aria-describedby="checkout-privacy-note"
                                    data-error="checkout-consent-error"
                                    @if ($errors->has('consent')) data-server-invalid="true" @endif
                                    class="tiqnia-form-control mt-1 h-5 w-5 rounded border-[var(--color-border)] accent-[var(--color-primary)] shrink-0"
                                >
                                <label for="checkout-consent" class="text-sm text-[var(--color-text)] leading-relaxed cursor-pointer">
                                    {{ __('ui.store_checkout_consent') }}
                                </label>
                            </div>
                            <p id="checkout-consent-error" class="tiqnia-form-error items-center gap-1.5 mt-1.5 text-xs font-medium text-[var(--color-error)]">
                                <span role="img" aria-label="{{ __('ui.error_prefix') }}">⚠</span>
                                <span>{{ $errors->first('consent') ?: __('ui.store_checkout_error_consent') }}</span>
                            </p>
                            <p id="checkout-privacy-note" class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-[var(--color-text-muted)]">
                                <a
                                    href="{{ $locale === 'en' ? '/en/privacy' : '/privacy' }}"
                                    data-testid="checkout-privacy-link"
                                    class="font-semibold text-[var(--color-primary)] underline underline-offset-4 hover:text-[var(--color-primary-hover)]"
                                >
                                    {{ __('ui.privacy_policy_link') }}
                                </a>
                                <span aria-hidden="true">·</span>
                                <a
                                    href="{{ $locale === 'en' ? '/en/return-policy' : '/return-policy' }}"
                                    data-testid="checkout-return-policy-link"
                                    class="font-semibold text-[var(--color-primary)] underline underline-offset-4 hover:text-[var(--color-primary-hover)]"
                                >
                                    {{ __('ui.return_policy_link') }}
                                </a>
                            </p>
                        </div>

                        @if ($turnstileSiteKey !== null)
                            <div>
                                <div class="cf-turnstile" data-sitekey="{{ $turnstileSiteKey }}"></div>
                                <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                            </div>
                        @endif

                        <button
                            type="submit"
                            class="w-full min-h-[48px] rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-6 py-3 font-semibold text-white transition-colors disabled:opacity-60"
                        >
                            {{ __('ui.store_place_order') }}
                        </button>
                        <p class="text-xs text-[var(--color-text-muted)] text-center">{{ __('ui.store_checkout_cod_note') }}</p>
                    </form>
                </div>

                <aside class="lg:col-span-2">
                    <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-5">
                        <h2 class="font-bold text-[var(--color-text)] mb-4">{{ __('ui.store_order_summary') }}</h2>
                        @foreach ($lines as $line)
                            <p class="flex justify-between gap-2 text-sm text-[var(--color-text)] py-1.5">
                                <span>{{ $line['product']->getTranslation('name', $locale, true) }} × {{ $line['quantity'] }}</span>
                                <span class="whitespace-nowrap">{{ \App\Support\Money::format($line['lineTotal'], $locale) }}</span>
                            </p>
                        @endforeach
                        @foreach (($bundleLines ?? []) as $bundleLine)
                            @php
                                $bModel = $bundleLine['bundle'];
                                $bQty = (int) $bundleLine['quantity'];
                                $bOriginal = $bModel->componentsTotal() * $bQty;
                                $bSavings = $bModel->savingsAmount() * $bQty;
                            @endphp
                            <div class="py-2 border-b border-[var(--color-border)]/60 last:border-b-0 space-y-1">
                                <p class="flex justify-between gap-2 text-sm text-[var(--color-text)]">
                                    <span>
                                        <span class="me-1 inline-flex items-center rounded bg-[var(--color-surface)] border border-[var(--color-border)] px-1.5 py-0.5 text-[10px] font-bold text-[var(--color-primary-text)]">{{ __('ui.bundle_badge') }}</span>
                                        {{ $bModel->getTranslation('name', $locale, true) }} × {{ $bQty }}
                                    </span>
                                    <span class="whitespace-nowrap font-bold">{{ \App\Support\Money::format($bundleLine['lineTotal'], $locale) }}</span>
                                </p>
                                @if ($bSavings > 0)
                                    <p class="flex items-center justify-between gap-2 text-[11px]">
                                        <span class="font-bold text-[var(--color-success)]">{{ __('ui.bundle_you_save', ['amount' => \App\Support\Money::format($bSavings, $locale)]) }}</span>
                                        <span class="text-[var(--color-text-muted)] line-through">{{ \App\Support\Money::format($bOriginal, $locale) }}</span>
                                    </p>
                                @endif
                                <ul class="ps-3 space-y-0.5 text-[11px] text-[var(--color-text-muted)]">
                                    @foreach ($bModel->items as $bItem)
                                        @if ($bItem->product !== null)
                                            <li class="flex justify-between gap-2">
                                                <span class="truncate">{{ $bItem->product->getTranslation('name', $locale, true) }} × {{ max(1, (int) $bItem->quantity) * $bQty }}</span>
                                                <span class="whitespace-nowrap">{{ \App\Support\Money::format($bItem->product->sale_price * max(1, (int) $bItem->quantity) * $bQty, $locale) }}</span>
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                        <div class="border-t border-[var(--color-border)] pt-3 mt-3 space-y-2 text-sm">
                            <p class="flex justify-between text-[var(--color-text-muted)]">
                                <span>{{ __('ui.store_subtotal') }}</span>
                                <span class="font-semibold text-[var(--color-text)]">{{ $formattedSubtotal }}</span>
                            </p>
                            @if (! empty($appliedCouponCode) && ($discountAmount ?? 0) > 0)
                                <p class="flex justify-between text-emerald-700 dark:text-emerald-400">
                                    <span>{{ __('ui.store_coupon_discount') }} (<span dir="ltr" class="font-mono font-bold">{{ $appliedCouponCode }}</span>)</span>
                                    <span class="font-bold" dir="ltr">-{{ $formattedDiscountAmount }}</span>
                                </p>
                            @endif
                            <p class="flex justify-between text-[var(--color-text-muted)]">
                                <span>{{ __('ui.store_delivery_fee') }}</span>
                                <span class="font-semibold text-[var(--color-text)]" data-checkout-delivery>{{ old('fulfilment', 'pickup') === 'tahta_delivery' && $deliveryFee > 0 ? $formattedDeliveryFee : __('ui.store_delivery_free') }}</span>
                            </p>
                            <p class="flex justify-between border-t border-[var(--color-border)] pt-2.5 text-base font-extrabold text-[var(--color-text)]">
                                <span>{{ __('ui.store_total') }}</span>
                                <span class="tiqnia-price-text" data-checkout-total>{{ old('fulfilment', 'pickup') === 'tahta_delivery' && $deliveryFee > 0 ? \App\Support\Money::format(($netSubtotal ?? $subtotal) + $deliveryFee, $locale) : ($formattedNetSubtotal ?? $formattedSubtotal) }}</span>
                            </p>
                        </div>
                        <div class="mt-4 border-t border-[var(--color-border)] pt-4 space-y-2">
                            @if (session('coupon_success'))
                                <p role="status" class="text-xs font-semibold text-[var(--color-success)]">{{ session('coupon_success') }}</p>
                            @endif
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
                                    <label for="checkout-coupon-code" class="sr-only">{{ __('ui.store_coupon_code_label') }}</label>
                                    <input
                                        type="text"
                                        id="checkout-coupon-code"
                                        name="coupon_code"
                                        maxlength="40"
                                        dir="ltr"
                                        placeholder="{{ __('ui.store_coupon_placeholder') }}"
                                        class="min-h-[40px] min-w-0 w-full flex-1 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-1.5 text-sm uppercase text-[var(--color-text)] focus-visible:border-[var(--color-primary)]"
                                    >
                                    <button
                                        type="submit"
                                        class="min-h-[40px] shrink-0 rounded-xl border border-[var(--color-primary)] px-3 py-1.5 text-xs font-bold text-[var(--color-primary)] hover:bg-[var(--color-primary)] hover:text-white transition-colors cursor-pointer"
                                    >
                                        {{ __('ui.store_coupon_apply') }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <div class="mt-5 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-5">
                        <h2 class="text-sm font-bold text-[var(--color-text)]">{{ __('ui.abandoned_cart_optin_heading') }}</h2>
                        <p class="mt-1 text-xs leading-relaxed text-[var(--color-text-muted)]">{{ __('ui.abandoned_cart_optin_hint') }}</p>

                        @if (session('abandoned_cart_saved'))
                            <p role="status" class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800">
                                {{ session('abandoned_cart_saved') }}
                            </p>
                        @endif

                        @if ($errors->has('abandoned_cart'))
                            <p role="alert" class="mt-3 rounded-lg border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-3 py-2 text-xs font-semibold text-[var(--color-error)]">
                                {{ $errors->first('abandoned_cart') }}
                            </p>
                        @endif

                        <form
                            method="POST"
                            action="{{ url($locale === 'en' ? '/en/checkout/remind' : '/checkout/remind') }}"
                            class="mt-3 space-y-3"
                            data-testid="abandoned-cart-optin-form"
                        >
                            @csrf
                            <x-honeypot />
                            <div>
                                <label for="remind-name" class="sr-only">{{ __('ui.store_checkout_name') }}</label>
                                <input
                                    type="text"
                                    id="remind-name"
                                    name="customer_name"
                                    value="{{ old('customer_name', $customer->name ?? '') }}"
                                    maxlength="100"
                                    placeholder="{{ __('ui.store_checkout_name') }}"
                                    class="min-h-[40px] w-full rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-1.5 text-sm text-[var(--color-text)] focus-visible:border-[var(--color-primary)]"
                                >
                            </div>
                            <div>
                                <label for="remind-phone" class="sr-only">{{ __('ui.store_checkout_phone') }}</label>
                                <input
                                    type="tel"
                                    id="remind-phone"
                                    name="contact_phone"
                                    value="{{ old('contact_phone', $customer->phone ?? '') }}"
                                    maxlength="30"
                                    dir="ltr"
                                    inputmode="tel"
                                    placeholder="{{ __('ui.store_checkout_phone') }}"
                                    class="min-h-[40px] w-full rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-1.5 text-sm text-[var(--color-text)] focus-visible:border-[var(--color-primary)]"
                                >
                            </div>
                            <div>
                                <label for="remind-email" class="sr-only">{{ __('ui.store_checkout_email') }}</label>
                                <input
                                    type="email"
                                    id="remind-email"
                                    name="contact_email"
                                    value="{{ old('contact_email', $customer->email ?? '') }}"
                                    maxlength="150"
                                    dir="ltr"
                                    placeholder="{{ __('ui.store_checkout_email') }}"
                                    class="min-h-[40px] w-full rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-1.5 text-sm text-[var(--color-text)] focus-visible:border-[var(--color-primary)]"
                                >
                            </div>
                            <label for="remind-consent" class="flex items-start gap-2.5 text-xs leading-relaxed text-[var(--color-text-muted)] cursor-pointer">
                                <input
                                    type="checkbox"
                                    id="remind-consent"
                                    name="consent"
                                    value="1"
                                    required
                                    class="mt-0.5 h-4 w-4 shrink-0 rounded border-[var(--color-border)] accent-[var(--color-primary)]"
                                >
                                <span>{{ __('ui.abandoned_cart_optin_consent') }}</span>
                            </label>
                            <button
                                type="submit"
                                class="min-h-[40px] w-full rounded-xl border border-[var(--color-primary)] px-4 py-2 text-xs font-bold text-[var(--color-primary)] transition-colors hover:bg-[var(--color-primary)] hover:text-white cursor-pointer"
                            >
                                {{ __('ui.abandoned_cart_optin_submit') }}
                            </button>
                        </form>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection
