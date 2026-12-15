@extends('layouts.app', [
    'seo' => $seo,
    'title' => __('ui.customer_dashboard_title').' | '.$shell->companyName,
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
                        <h1 class="text-2xl font-bold text-[var(--color-text)]">
                            {{ __('ui.customer_welcome_heading', ['name' => $customer->name]) }}
                        </h1>
                        <p class="text-sm text-[var(--color-text-muted)] mt-1">
                            {{ __('ui.customer_dashboard_subtitle') }}
                        </p>
                    </header>

                    @if (session('account_status'))
                        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                            {{ session('account_status') }}
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <a href="{{ route($prefix.'account.orders') }}" class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-5 hover:border-[var(--color-primary)] transition-colors flex items-center justify-between gap-4">
                            <div>
                                <p class="text-xs font-semibold text-[var(--color-text-muted)]">{{ __('ui.customer_nav_orders') }}</p>
                                <p class="text-3xl font-bold text-[var(--color-text)] mt-1">{{ $ordersCount }}</p>
                            </div>
                            <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-[var(--color-primary)]/10 text-[var(--color-primary)]">
                                <x-ui.material-icon name="receipt_long" class="h-6 w-6" />
                            </span>
                        </a>

                        <a href="{{ route($prefix.'account.addresses') }}" class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-5 hover:border-[var(--color-primary)] transition-colors flex items-center justify-between gap-4">
                            <div>
                                <p class="text-xs font-semibold text-[var(--color-text-muted)]">{{ __('ui.customer_nav_addresses') }}</p>
                                <p class="text-3xl font-bold text-[var(--color-text)] mt-1">{{ $addressesCount }}</p>
                            </div>
                            <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-[var(--color-primary)]/10 text-[var(--color-primary)]">
                                <x-ui.material-icon name="location_on" class="h-6 w-6" />
                            </span>
                        </a>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="text-lg font-bold text-[var(--color-text)]">{{ __('ui.customer_latest_order') }}</h2>
                                <a href="{{ route($prefix.'account.orders') }}" class="text-xs font-semibold text-[var(--color-primary)] hover:underline">
                                    {{ __('ui.customer_view_all_orders') }}
                                </a>
                            </div>

                            @if ($latestOrder)
                                <div class="space-y-2 text-sm">
                                    <a
                                        href="{{ route($prefix.'account.orders.show', ['reference' => $latestOrder->reference]) }}"
                                        class="inline-block font-bold text-[var(--color-primary)] hover:underline"
                                        dir="ltr"
                                    >
                                        #{{ $latestOrder->reference }}
                                    </a>
                                    <p class="text-[var(--color-text-muted)]">{{ $latestOrder->created_at?->format('Y-m-d') }}</p>
                                    <p class="font-bold text-[var(--color-primary)]">{{ \App\Support\Money::format($latestOrder->total, $locale) }}</p>
                                    <a href="{{ route($prefix.'account.orders.show', ['reference' => $latestOrder->reference]) }}" class="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl bg-[var(--color-primary)] px-4 py-2 text-xs font-bold text-white hover:bg-[var(--color-primary-hover)] transition-colors">
                                        <span>{{ __('ui.customer_view_order_details') }}</span>
                                    </a>
                                </div>
                            @else
                                <p class="text-sm text-[var(--color-text-muted)]">{{ __('ui.customer_no_orders_yet') }}</p>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route($prefix.'store.index') }}" class="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl bg-[var(--color-primary)] px-4 py-2 text-xs font-bold text-white hover:bg-[var(--color-primary-hover)] transition-colors">
                                        <span>{{ __('ui.customer_browse_store') }}</span>
                                    </a>
                                    @if (($archivedOrdersCount ?? 0) > 0)
                                        <a href="{{ route($prefix.'account.orders', ['archived' => 1]) }}" class="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-[var(--color-border)] px-4 py-2 text-xs font-bold text-[var(--color-text)] hover:border-[var(--color-primary)] transition-colors">
                                            <span>{{ __('ui.customer_orders_tab_archived') }} ({{ $archivedOrdersCount }})</span>
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="text-lg font-bold text-[var(--color-text)]">{{ __('ui.customer_default_address') }}</h2>
                                <a href="{{ route($prefix.'account.addresses') }}" class="text-xs font-semibold text-[var(--color-primary)] hover:underline">
                                    {{ __('ui.customer_manage_addresses') }}
                                </a>
                            </div>

                            @if ($defaultAddress)
                                <div class="space-y-1.5 text-sm">
                                    <p class="font-bold text-[var(--color-text)]">{{ $defaultAddress->label }} — {{ $defaultAddress->recipient_name }}</p>
                                    <p class="text-[var(--color-text-muted)]">{{ $defaultAddress->formattedFullAddress() }}</p>
                                    <p class="text-xs text-[var(--color-text-muted)]" dir="ltr">{{ $defaultAddress->phone }}</p>
                                </div>
                            @else
                                <p class="text-sm text-[var(--color-text-muted)]">{{ __('ui.customer_no_addresses_yet') }}</p>
                                <a href="{{ route($prefix.'account.addresses') }}" class="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-[var(--color-border)] px-4 py-2 text-xs font-bold text-[var(--color-text)] hover:border-[var(--color-primary)] transition-colors">
                                    <span>{{ __('ui.customer_add_address_btn') }}</span>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
