{{-- Target path in repo: resources/views/order/show.blade.php --}}
{{-- SKETCH. Two states, decided by OrderController:
     - $verified === false: a phone-check form (the reference alone shows
       nothing, not even the customer name).
     - $verified === true: $order DTO (reference, status, items, totals). --}}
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
                <p class="rounded-[var(--radius-card)] bg-green-50 border border-green-200 text-green-800 px-4 py-3 mb-6">
                    {{ __('ui.store_order_placed') }}
                </p>
            @endif

            @if (! $verified)
                <form method="POST" action="{{ url(($locale === 'en' ? '/en/order/' : '/order/').$reference.'/verify') }}" class="space-y-4">
                    @csrf
                    <p class="text-[var(--color-text)]">{{ __('ui.store_order_verify_hint') }}</p>
                    <div>
                        <label for="phone" class="block font-semibold text-[var(--color-text)] mb-1">{{ __('ui.store_checkout_phone') }} *</label>
                        <input type="tel" id="phone" name="phone" required maxlength="30" dir="ltr"
                            class="w-full rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] px-4 py-2.5 text-[var(--color-text)]">
                    </div>
                    <button type="submit" class="rounded-[var(--radius-card)] bg-[var(--color-primary)] px-6 py-2.5 font-semibold text-white">
                        {{ __('ui.store_order_verify_button') }}
                    </button>
                </form>
            @else
                <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 space-y-3">
                    <p class="flex justify-between"><span class="text-[var(--color-text-muted)]">{{ __('ui.store_checkout_name') }}</span><span class="font-bold text-[var(--color-text)]">{{ $order['customerName'] }}</span></p>
                    <p class="flex justify-between"><span class="text-[var(--color-text-muted)]">{{ __('ui.admin_order_status') }}</span><span class="font-bold text-[var(--color-text)]">{{ $order['statusLabel'] }}</span></p>
                    <p class="flex justify-between"><span class="text-[var(--color-text-muted)]">{{ __('ui.store_checkout_fulfilment') }}</span><span class="font-bold text-[var(--color-text)]">{{ $order['fulfilmentLabel'] }}</span></p>
                    @if ($order['deliveryAddress'] !== null)
                        <p class="flex justify-between"><span class="text-[var(--color-text-muted)]">{{ __('ui.store_checkout_address') }}</span><span class="font-bold text-[var(--color-text)]">{{ $order['deliveryAddress'] }}</span></p>
                    @endif
                    <div class="border-t border-[var(--color-border)] pt-3">
                        @foreach ($order['items'] as $item)
                            <p class="flex justify-between text-sm text-[var(--color-text)] py-1">
                                <span>{{ $item['name'] }} × {{ $item['quantity'] }}</span>
                                <span>{{ $item['lineTotal'] }}</span>
                            </p>
                        @endforeach
                    </div>
                    <p class="flex justify-between border-t border-[var(--color-border)] pt-3"><span class="text-[var(--color-text-muted)]">{{ __('ui.store_subtotal') }}</span><span>{{ $order['subtotal'] }}</span></p>
                    <p class="flex justify-between"><span class="text-[var(--color-text-muted)]">{{ __('ui.store_delivery_fee') }}</span><span>{{ $order['deliveryFee'] }}</span></p>
                    <p class="flex justify-between text-lg font-bold text-[var(--color-text)]"><span>{{ __('ui.store_total') }}</span><span>{{ $order['total'] }}</span></p>
                    <p class="text-xs text-[var(--color-text-muted)] pt-2">{{ __('ui.store_checkout_cod_note') }}</p>
                </div>
            @endif
        </div>
    </section>
@endsection
