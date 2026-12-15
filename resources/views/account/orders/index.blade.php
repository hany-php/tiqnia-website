@extends('layouts.app', [
    'seo' => $seo,
    'title' => __('ui.customer_orders_title').' | '.$shell->companyName,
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
                    <header class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6">
                        <h1 class="text-2xl font-bold text-[var(--color-text)]">{{ __('ui.customer_orders_title') }}</h1>
                    </header>

                    @if ($orders->isEmpty())
                        <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-8 text-center space-y-4">
                            <p class="text-[var(--color-text-muted)]">{{ __('ui.customer_no_orders_yet') }}</p>
                            <a href="{{ route($prefix.'store.index') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-[var(--color-primary)] px-5 py-2.5 text-sm font-bold text-white hover:bg-[var(--color-primary-hover)] transition-colors">
                                <span>{{ __('ui.customer_browse_store') }}</span>
                            </a>
                        </div>
                    @else
                        <div class="space-y-4">
                            @foreach ($orders as $order)
                                <article class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a
                                                href="{{ route($prefix.'account.orders.show', ['reference' => $order->reference]) }}"
                                                class="font-bold text-[var(--color-primary)] hover:underline"
                                                dir="ltr"
                                            >
                                                #{{ $order->reference }}
                                            </a>
                                            <span class="inline-flex items-center rounded-full bg-[var(--color-primary)]/10 px-2.5 py-0.5 text-xs font-bold text-[var(--color-primary)]">
                                                {{ $order->status->getLabel() }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-[var(--color-text-muted)]">
                                            {{ $order->created_at?->format('Y-m-d H:i') }} · {{ $order->items_count }} {{ __('ui.customer_items_count_label') }}
                                        </p>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-3">
                                        <span class="font-bold text-[var(--color-primary)]">{{ \App\Support\Money::format($order->total, $locale) }}</span>
                                        <a href="{{ route($prefix.'account.orders.show', ['reference' => $order->reference]) }}" class="inline-flex min-h-[40px] items-center rounded-xl border border-[var(--color-border)] px-3.5 py-1.5 text-xs font-bold text-[var(--color-text)] hover:border-[var(--color-primary)] transition-colors">
                                            {{ __('ui.customer_view_order_details') }}
                                        </a>
                                        <form method="POST" action="{{ route($prefix.'account.orders.reorder', ['reference' => $order->reference]) }}">
                                            @csrf
                                            <button type="submit" class="inline-flex min-h-[40px] items-center gap-1 rounded-xl bg-[var(--color-primary)] px-3.5 py-1.5 text-xs font-bold text-white hover:bg-[var(--color-primary-hover)] transition-colors cursor-pointer">
                                                <x-ui.material-icon name="refresh" class="h-4 w-4" />
                                                <span>{{ __('ui.customer_reorder_btn') }}</span>
                                            </button>
                                        </form>
                                    </div>
                                </article>
                            @endforeach
                        </div>

                        <div>{{ $orders->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
