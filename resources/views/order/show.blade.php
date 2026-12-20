@extends('layouts.app', [
    'seo' => $seo ?? null,
    'title' => __('ui.store_order_title').' | '.$shell->companyName,
    'description' => __('ui.store_order_subtitle'),
])

@section('content')
    <section class="w-full py-12 md:py-16">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-bold text-[var(--color-text)] mb-2">{{ __('ui.store_order_title') }}</h1>
            <p class="text-[var(--color-text-muted)] mb-8">{{ __('ui.store_order_reference') }}: <span class="font-mono font-bold text-[var(--color-text)]" dir="ltr">{{ $reference }}</span></p>

            @if (session('order_placed'))
                <div
                    data-testid="order-placed-alert"
                    role="status"
                    aria-live="polite"
                    class="rounded-[var(--radius-card)] bg-[var(--color-success-bg)] border border-[var(--color-success-border)] text-[var(--color-success)] px-4 py-3.5 text-sm font-semibold mb-6"
                >
                    <p>{{ __('ui.store_order_placed') }}</p>
                    @if (! empty($quickWhatsappUrl))
                        <a
                            href="{{ $quickWhatsappUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-3 inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-lg bg-[#25D366] hover:bg-[#1fb857] text-white text-sm font-bold transition-colors"
                        >
                            <x-ui.material-icon name="chat" class="w-4 h-4 shrink-0" />
                            <span>{{ __('ui.store_order_confirm_whatsapp') }}</span>
                        </a>
                    @endif
                </div>
            @endif

            @if (! $verified)
                <form method="POST" action="{{ url(($locale === 'en' ? '/en/order/' : '/order/').$reference.'/verify') }}" class="space-y-4">
                    @csrf
                    <p class="text-[var(--color-text)]">{{ __('ui.store_order_verify_hint') }}</p>
                    <div>
                        <label for="order-verify-phone" class="block text-sm font-semibold text-[var(--color-text)] mb-1.5">
                            {{ __('ui.store_checkout_phone') }}
                            <span class="text-[var(--color-error)]" aria-hidden="true">*</span>
                            <span class="sr-only">({{ __('ui.required_indicator') }})</span>
                        </label>
                        <input
                            type="tel"
                            id="order-verify-phone"
                            name="phone"
                            value="{{ old('phone') }}"
                            required
                            maxlength="30"
                            dir="ltr"
                            inputmode="tel"
                            autocomplete="tel"
                            autocorrect="off"
                            autocapitalize="none"
                            spellcheck="false"
                            class="w-full min-h-[48px] rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] px-4 py-2.5 text-[var(--color-text)]"
                        >
                        @error('phone')
                            <p class="text-xs font-medium text-[var(--color-error)] mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>
                    <button
                        type="submit"
                        class="min-h-[48px] rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-6 py-2.5 font-semibold text-white transition-colors"
                    >
                        {{ __('ui.store_order_verify_button') }}
                    </button>
                </form>
            @else
                <div class="mb-6">
                    <x-store.order-timeline :status="$order['status']" />
                </div>

                <x-store.shipment-info class="mb-6" :carrier="$order['carrierName']" :tracking="$order['trackingNumber']" :shipped-at="$order['shippedAt']" />

                <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 space-y-3">
                    <p class="flex justify-between gap-2"><span class="text-[var(--color-text-muted)]">{{ __('ui.store_checkout_name') }}</span><span class="font-bold text-[var(--color-text)]">{{ $order['customerName'] }}</span></p>
                    <p class="flex justify-between gap-2"><span class="text-[var(--color-text-muted)]">{{ __('ui.admin_order_status') }}</span><span class="font-bold text-[var(--color-text)]">{{ $order['statusLabel'] }}</span></p>
                    <p class="flex justify-between gap-2"><span class="text-[var(--color-text-muted)]">{{ __('ui.store_checkout_fulfilment') }}</span><span class="font-bold text-[var(--color-text)]">{{ $order['fulfilmentLabel'] }}</span></p>
                    @if (! empty($order['shippingZoneName']))
                        <p class="flex justify-between gap-2"><span class="text-[var(--color-text-muted)]">{{ __('ui.store_checkout_shipping_zone') }}</span><span class="font-bold text-[var(--color-text)]">{{ $order['shippingZoneName'] }}</span></p>
                    @endif
                    @if ($order['deliveryAddress'] !== null)
                        <p class="flex justify-between gap-2"><span class="text-[var(--color-text-muted)]">{{ __('ui.store_checkout_address') }}</span><span class="font-bold text-[var(--color-text)]">{{ $order['deliveryAddress'] }}</span></p>
                    @endif
                    @if (! empty($order['notes']))
                        <p class="flex justify-between gap-2"><span class="text-[var(--color-text-muted)]">{{ __('ui.store_checkout_notes') }}</span><span class="font-medium text-[var(--color-text)] text-end">{{ $order['notes'] }}</span></p>
                    @endif
                    <div class="border-t border-[var(--color-border)] pt-3">
                        @foreach ($order['items'] as $item)
                            <p class="flex justify-between gap-2 text-sm text-[var(--color-text)] py-1">
                                <span>{{ $item['name'] }} × {{ $item['quantity'] }}</span>
                                <span class="whitespace-nowrap">{{ $item['lineTotal'] }}</span>
                            </p>
                        @endforeach
                    </div>
                    <p class="flex justify-between border-t border-[var(--color-border)] pt-3"><span class="text-[var(--color-text-muted)]">{{ __('ui.store_subtotal') }}</span><span>{{ $order['subtotal'] }}</span></p>
                    @if (! empty($order['discountAmount']))
                        <p class="flex justify-between text-emerald-700 dark:text-emerald-400">
                            <span>{{ __('ui.store_coupon_discount') }}@if (! empty($order['couponCode'])) (<span dir="ltr" class="font-mono font-bold">{{ $order['couponCode'] }}</span>)@endif</span>
                            <span dir="ltr">-{{ $order['discountAmount'] }}</span>
                        </p>
                    @endif
                    <p class="flex justify-between"><span class="text-[var(--color-text-muted)]">{{ __('ui.store_delivery_fee') }}</span><span>{{ $order['deliveryFee'] }}</span></p>
                    <p class="flex justify-between text-lg font-bold text-[var(--color-text)]"><span>{{ __('ui.store_total') }}</span><span>{{ $order['total'] }}</span></p>
                    <p class="text-xs text-[var(--color-text-muted)] pt-2">{{ __('ui.store_checkout_cod_note') }}</p>
                    <div class="pt-3 flex flex-wrap items-center gap-3">
                        <a
                            href="{{ route($locale === 'en' ? 'public.en.store.order.invoice' : 'public.store.order.invoice', ['reference' => $order['reference']]) }}"
                            target="_blank"
                            rel="opener"
                            data-testid="order-invoice-link"
                            class="inline-flex items-center justify-center gap-2 w-full sm:w-auto min-h-[48px] px-5 py-2.5 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface)] hover:border-[var(--color-primary)] text-[var(--color-text)] font-bold text-sm transition-colors"
                        >
                            <x-ui.material-icon name="receipt_long" class="w-4 h-4 shrink-0" />
                            <span>{{ __('ui.invoice_view_btn') }}</span>
                        </a>
                        @if (! empty($order['whatsappUrl']))
                            <a
                                href="{{ $order['whatsappUrl'] }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center justify-center gap-2 w-full sm:w-auto min-h-[48px] px-5 py-2.5 rounded-[var(--radius-card)] bg-[#25D366] hover:bg-[#1fb857] text-white font-bold text-sm transition-colors"
                            >
                                <x-ui.material-icon name="chat" class="w-4 h-4 shrink-0" />
                                <span>{{ __('ui.store_order_confirm_whatsapp') }}</span>
                            </a>
                        @endif
                    </div>
                </div>

                @if (! empty($canClaimGuestOrder))
                    <div class="mt-6 rounded-[var(--radius-card)] border border-[var(--color-primary)]/30 bg-[var(--color-primary)]/5 p-6 space-y-4">
                        <div class="space-y-1">
                            <h2 class="text-lg font-bold text-[var(--color-text)]">{{ __('ui.customer_claim_order_heading') }}</h2>
                            <p class="text-sm text-[var(--color-text-muted)]">{{ __('ui.customer_claim_order_subtitle') }}</p>
                        </div>

                        <form method="POST" action="{{ route($locale === 'en' ? 'public.en.account.register.store' : 'public.account.register.store') }}" class="space-y-3">
                            @csrf
                            <x-honeypot />
                            <input type="hidden" name="claim_order_reference" value="{{ $reference }}">
                            <input type="hidden" name="name" value="{{ $claimCustomerName }}">
                            <input type="hidden" name="phone" value="{{ $claimCustomerPhone }}">

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div class="space-y-1">
                                    <label for="claim-email" class="block text-xs font-semibold text-[var(--color-text)]">{{ __('ui.contact_email') }}</label>
                                    <input id="claim-email" name="email" type="email" dir="ltr" value="{{ old('email', $claimCustomerEmail) }}" required class="w-full min-h-[42px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-2 text-sm text-[var(--color-text)]">
                                </div>
                                <div class="space-y-1">
                                    <label for="claim-pass" class="block text-xs font-semibold text-[var(--color-text)]">{{ __('ui.customer_field_password') }}</label>
                                    <input id="claim-pass" name="password" type="password" required minlength="8" autocomplete="new-password" class="w-full min-h-[42px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-2 text-sm text-[var(--color-text)]">
                                </div>
                                <div class="space-y-1">
                                    <label for="claim-pass-confirm" class="block text-xs font-semibold text-[var(--color-text)]">{{ __('ui.customer_field_password_confirm') }}</label>
                                    <input id="claim-pass-confirm" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" class="w-full min-h-[42px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-2 text-sm text-[var(--color-text)]">
                                </div>
                            </div>

                            <label class="flex items-center gap-2 text-xs text-[var(--color-text-muted)] cursor-pointer">
                                <input type="checkbox" name="consent" value="1" required class="h-4 w-4 rounded border-[var(--color-border)] text-[var(--color-primary)]">
                                <span>
                                    {{ __('ui.customer_consent_prefix') }}
                                    <a href="{{ $locale === 'en' ? '/en/privacy' : '/privacy' }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-[var(--color-primary)] hover:underline">
                                        {{ __('ui.privacy_policy_link') }}
                                    </a>
                                </span>
                            </label>

                            <button type="submit" class="inline-flex min-h-[42px] items-center gap-2 rounded-xl bg-[var(--color-primary)] px-5 py-2 text-sm font-bold text-white hover:bg-[var(--color-primary-hover)] transition-colors cursor-pointer">
                                <span>{{ __('ui.customer_claim_order_btn') }}</span>
                            </button>
                        </form>
                    </div>
                @endif
            @endif
        </div>
    </section>
@endsection
