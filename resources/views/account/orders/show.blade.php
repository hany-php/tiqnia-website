@extends('layouts.app', [
    'seo' => $seo,
    'title' => __('ui.customer_order_detail_title').' #'.$order->reference.' | '.$shell->companyName,
    'description' => __('ui.customer_dashboard_subtitle'),
])

@php
    $prefix = $locale === 'en' ? 'public.en.' : 'public.';
@endphp

@section('content')
    <section class="py-10 md:py-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                @include('account.partials.nav', ['customer' => $customer, 'locale' => $locale, 'activeTab' => $activeTab])

                <div class="lg:col-span-9 space-y-6">
                    <header class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <a href="{{ route($prefix.'account.orders') }}" class="text-xs font-semibold text-[var(--color-primary)] hover:underline">
                                ← {{ __('ui.customer_nav_orders') }}
                            </a>
                            <h1 class="text-2xl font-bold text-[var(--color-text)] mt-1" dir="ltr">#{{ $order->reference }}</h1>
                            <p class="text-xs text-[var(--color-text-muted)] mt-0.5">{{ $order->created_at?->format('Y-m-d H:i') }}</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <span class="inline-flex items-center rounded-full bg-[var(--color-primary)]/10 px-3 py-1 text-xs font-bold text-[var(--color-primary)]">
                                {{ $order->status->getLabel() }}
                            </span>
                            <a
                                href="{{ route($prefix.'account.orders.invoice', ['reference' => $order->reference]) }}"
                                target="_blank"
                                rel="opener"
                                data-testid="account-order-invoice-link"
                                class="inline-flex min-h-[42px] items-center gap-1.5 rounded-xl border border-[var(--color-border)] px-3.5 py-2 text-xs font-bold text-[var(--color-text)] hover:border-[var(--color-primary)] transition-colors"
                            >
                                <x-ui.material-icon name="receipt_long" class="h-4 w-4" />
                                <span>{{ __('ui.invoice_print_btn') }}</span>
                            </a>
                            <form method="POST" action="{{ route($prefix.'account.orders.reorder', ['reference' => $order->reference]) }}">
                                @csrf
                                <button type="submit" class="inline-flex min-h-[42px] items-center gap-1.5 rounded-xl bg-[var(--color-primary)] px-4 py-2 text-xs font-bold text-white hover:bg-[var(--color-primary-hover)] transition-colors cursor-pointer">
                                    <x-ui.material-icon name="refresh" class="h-4 w-4" />
                                    <span>{{ __('ui.customer_reorder_btn') }}</span>
                                </button>
                            </form>
                            @if ($order->canBeCancelledByCustomer())
                                <form method="POST" action="{{ route($prefix.'account.orders.cancel', ['reference' => $order->reference]) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex min-h-[42px] items-center rounded-xl border border-red-200 px-3.5 py-2 text-xs font-bold text-red-600 hover:bg-red-50 transition-colors cursor-pointer">
                                        {{ __('ui.customer_order_cancel_btn') }}
                                    </button>
                                </form>
                            @endif
                            @if ($order->customer_archived_at !== null)
                                <form method="POST" action="{{ route($prefix.'account.orders.unarchive', ['reference' => $order->reference]) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex min-h-[42px] items-center rounded-xl border border-[var(--color-border)] px-3.5 py-2 text-xs font-bold text-[var(--color-text)] hover:border-[var(--color-primary)] transition-colors cursor-pointer">
                                        {{ __('ui.customer_order_unarchive_btn') }}
                                    </button>
                                </form>
                            @elseif ($order->canBeArchivedByCustomer())
                                <form method="POST" action="{{ route($prefix.'account.orders.archive', ['reference' => $order->reference]) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex min-h-[42px] items-center rounded-xl border border-[var(--color-border)] px-3.5 py-2 text-xs font-bold text-[var(--color-text-muted)] hover:border-red-300 hover:text-red-600 transition-colors cursor-pointer">
                                        {{ __('ui.customer_order_archive_btn') }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </header>

                    @if ($errors->any())
                        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

                    <x-store.order-timeline :status="$order->status" />

                    <x-store.shipment-info :carrier="$order->carrier_name" :tracking="$order->tracking_number" :shipped-at="$order->shipped_at?->timezone('Africa/Cairo')->format('Y-m-d')" />

                    <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 space-y-2.5 text-sm">
                        <div class="flex flex-wrap justify-between gap-2">
                            <span class="text-[var(--color-text-muted)]">{{ __('ui.store_checkout_fulfilment') }}</span>
                            <span class="font-bold text-[var(--color-text)]">{{ $order->fulfilment->getLabel() }}</span>
                        </div>
                        @if ($order->shipping_zone_name)
                            <div class="flex flex-wrap justify-between gap-2">
                                <span class="text-[var(--color-text-muted)]">{{ __('ui.store_checkout_shipping_zone') }}</span>
                                <span class="font-semibold text-[var(--color-text)]">{{ $order->shipping_zone_name }}</span>
                            </div>
                        @endif
                        @if ($order->delivery_address)
                            <div class="flex flex-wrap justify-between gap-2">
                                <span class="text-[var(--color-text-muted)]">{{ __('ui.store_checkout_address') }}</span>
                                <span class="font-semibold text-[var(--color-text)]">{{ $order->delivery_address }}</span>
                            </div>
                        @endif
                    </div>

                    <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 space-y-4">
                        <h2 class="text-lg font-bold text-[var(--color-text)]">{{ __('ui.customer_order_items_heading') }}</h2>
                        <div class="divide-y divide-[var(--color-border)]">
                            @foreach ($order->items as $item)
                                <div class="py-3 flex items-center justify-between gap-4 text-sm">
                                    <div>
                                        <p class="font-semibold text-[var(--color-text)]">{{ $item->product_name }}</p>
                                        <p class="text-xs text-[var(--color-text-muted)]">
                                            {{ $item->quantity }} × {{ \App\Support\Money::format($item->unit_price, $locale) }}
                                        </p>
                                    </div>
                                    <span class="font-bold text-[var(--color-text)]">{{ \App\Support\Money::format($item->line_total, $locale) }}</span>
                                </div>
                            @endforeach
                        </div>

                        <div class="pt-4 border-t border-[var(--color-border)] space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-[var(--color-text-muted)]">{{ __('ui.store_subtotal') }}</span>
                                <span class="font-semibold text-[var(--color-text)]">{{ $formattedSubtotal }}</span>
                            </div>
                            @if ($order->discount_amount > 0)
                                <div class="flex justify-between text-emerald-700 dark:text-emerald-400">
                                    <span>{{ __('ui.store_coupon_discount') }}@if ($order->coupon_code) (<span dir="ltr" class="font-mono font-bold">{{ $order->coupon_code }}</span>)@endif</span>
                                    <span class="font-bold" dir="ltr">-{{ \App\Support\Money::format($order->discount_amount, $locale) }}</span>
                                </div>
                            @endif
                            <div class="flex justify-between">
                                <span class="text-[var(--color-text-muted)]">{{ __('ui.store_delivery_fee') }}</span>
                                <span class="font-semibold text-[var(--color-text)]">{{ $formattedDeliveryFee }}</span>
                            </div>
                            <div class="flex justify-between text-base font-bold pt-2 border-t border-[var(--color-border)]">
                                <span class="text-[var(--color-text)]">{{ __('ui.store_total') }}</span>
                                <span class="text-[var(--color-primary)]">{{ $formattedTotal }}</span>
                            </div>
                        </div>
                    </div>

                    @if ($order->relationLoaded('returns') && $order->returns->isNotEmpty())
                        <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 space-y-3">
                            <h2 class="text-lg font-bold text-[var(--color-text)]">{{ __('ui.return_existing_heading') }}</h2>
                            @foreach ($order->returns as $ret)
                                <div class="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 flex flex-wrap items-center justify-between gap-2 text-sm">
                                    <div>
                                        <p class="font-mono font-bold text-[var(--color-text)]" dir="ltr">{{ $ret->reference }}</p>
                                        <p class="text-xs text-[var(--color-text-muted)]">{{ $ret->reason }}</p>
                                    </div>
                                    <div class="text-end">
                                        <span class="font-bold text-[var(--color-primary-text)]">{{ $ret->status->getLabel() }}</span>
                                        <p class="text-xs text-[var(--color-text-muted)]">{{ \App\Support\Money::format($ret->refund_amount, $locale) }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if (! empty($canRequestReturn))
                        <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 space-y-4">
                            <div>
                                <h2 class="text-lg font-bold text-[var(--color-text)]">{{ __('ui.return_request_heading') }}</h2>
                                <p class="text-xs text-[var(--color-text-muted)] mt-1">{{ __('ui.return_request_hint', ['days' => $returnWindowDays ?? 14]) }}</p>
                            </div>
                            @if ($errors->has('return'))
                                <div role="alert" class="rounded-xl border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-4 py-3 text-sm font-semibold text-[var(--color-error)]">
                                    {{ $errors->first('return') }}
                                </div>
                            @endif
                            <form
                                method="POST"
                                action="{{ route($locale === 'en' ? 'public.en.account.orders.returns.store' : 'public.account.orders.returns.store', ['reference' => $order->reference]) }}"
                                class="space-y-3"
                            >
                                @csrf
                                <div class="space-y-2">
                                    @foreach ($order->items as $item)
                                        @php $maxRet = (int) ($returnableQuantities[$item->id] ?? 0); @endphp
                                        @if ($maxRet > 0)
                                            <div class="flex items-center justify-between gap-3 text-sm">
                                                <label for="ret-item-{{ $item->id }}" class="font-medium text-[var(--color-text)]">{{ $item->product_name }} ({{ $maxRet }})</label>
                                                <input
                                                    type="number"
                                                    id="ret-item-{{ $item->id }}"
                                                    name="items[{{ $item->id }}]"
                                                    value="0"
                                                    min="0"
                                                    max="{{ $maxRet }}"
                                                    class="w-20 min-h-[40px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-2 text-center font-bold text-[var(--color-text)]"
                                                >
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                                <div>
                                    <label for="ret-reason" class="block text-sm font-semibold text-[var(--color-text)] mb-1">{{ __('ui.return_field_reason') }}</label>
                                    <input
                                        type="text"
                                        id="ret-reason"
                                        name="reason"
                                        required
                                        maxlength="120"
                                        class="w-full min-h-[42px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm text-[var(--color-text)]"
                                    >
                                </div>
                                <div>
                                    <label for="ret-notes" class="block text-sm font-semibold text-[var(--color-text)] mb-1">{{ __('ui.return_field_notes') }}</label>
                                    <textarea
                                        id="ret-notes"
                                        name="notes"
                                        rows="2"
                                        maxlength="1000"
                                        class="w-full rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-2 text-sm text-[var(--color-text)]"
                                    ></textarea>
                                </div>
                                <button
                                    type="submit"
                                    class="inline-flex min-h-[44px] items-center justify-center rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-5 py-2 text-sm font-bold text-white cursor-pointer"
                                >
                                    {{ __('ui.return_request_submit') }}
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
