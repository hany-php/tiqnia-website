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
                    <header class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 flex flex-wrap items-center justify-between gap-4">
                        <h1 class="text-2xl font-bold text-[var(--color-text)]">{{ __('ui.customer_orders_title') }}</h1>
                        <div class="flex items-center gap-2">
                            <a
                                href="{{ route($prefix.'account.orders') }}"
                                @class([
                                    'inline-flex min-h-[38px] items-center rounded-xl px-3.5 py-1.5 text-xs font-bold transition-colors',
                                    'bg-[var(--color-primary)] text-white' => ! ($showArchived ?? false),
                                    'border border-[var(--color-border)] text-[var(--color-text)] hover:border-[var(--color-primary)]' => ($showArchived ?? false),
                                ])
                            >
                                {{ __('ui.customer_orders_tab_active') }}
                            </a>
                            <a
                                href="{{ route($prefix.'account.orders', ['archived' => 1]) }}"
                                @class([
                                    'inline-flex min-h-[38px] items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-bold transition-colors',
                                    'bg-[var(--color-primary)] text-white' => ($showArchived ?? false),
                                    'border border-[var(--color-border)] text-[var(--color-text)] hover:border-[var(--color-primary)]' => ! ($showArchived ?? false),
                                ])
                            >
                                <span>{{ __('ui.customer_orders_tab_archived') }}</span>
                                @if (($archivedCount ?? 0) > 0)
                                    <span class="inline-flex h-5 min-w-[20px] items-center justify-center rounded-full bg-black/15 px-1.5 text-[11px]">{{ $archivedCount }}</span>
                                @endif
                            </a>
                        </div>
                    </header>

                    @if (session('account_status'))
                        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                            {{ session('account_status') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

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
                                        @if ($order->canBeCancelledByCustomer())
                                            <form method="POST" action="{{ route($prefix.'account.orders.cancel', ['reference' => $order->reference]) }}">
                                                @csrf
                                                <button type="submit" class="inline-flex min-h-[40px] items-center rounded-xl border border-red-200 px-3 py-1.5 text-xs font-bold text-red-600 hover:bg-red-50 transition-colors cursor-pointer">
                                                    {{ __('ui.customer_order_cancel_btn') }}
                                                </button>
                                            </form>
                                        @endif
                                        @if ($order->customer_archived_at !== null)
                                            <form method="POST" action="{{ route($prefix.'account.orders.unarchive', ['reference' => $order->reference]) }}">
                                                @csrf
                                                <button type="submit" class="inline-flex min-h-[40px] items-center rounded-xl border border-[var(--color-border)] px-3 py-1.5 text-xs font-bold text-[var(--color-text)] hover:border-[var(--color-primary)] transition-colors cursor-pointer">
                                                    {{ __('ui.customer_order_unarchive_btn') }}
                                                </button>
                                            </form>
                                        @elseif ($order->canBeArchivedByCustomer())
                                            <form method="POST" action="{{ route($prefix.'account.orders.archive', ['reference' => $order->reference]) }}">
                                                @csrf
                                                <button type="submit" class="inline-flex min-h-[40px] items-center rounded-xl border border-[var(--color-border)] px-3 py-1.5 text-xs font-bold text-[var(--color-text-muted)] hover:border-red-300 hover:text-red-600 transition-colors cursor-pointer">
                                                    {{ __('ui.customer_order_archive_btn') }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>

                        <div>{{ $orders->links('components.ui.pagination') }}</div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
