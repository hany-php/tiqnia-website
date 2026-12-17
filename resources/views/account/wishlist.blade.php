@extends('layouts.app', [
    'seo' => $seo,
    'title' => __('ui.wishlist_title').' | '.$shell->companyName,
    'description' => __('ui.wishlist_subtitle'),
])

@section('content')
    <section class="py-10 md:py-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                @include('account.partials.nav', ['customer' => $customer, 'locale' => $locale, 'activeTab' => $activeTab])

                <div class="lg:col-span-9 space-y-6">
                    <header class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <h1 class="text-2xl font-bold text-[var(--color-text)]">{{ __('ui.wishlist_title') }}</h1>
                            <p class="text-sm text-[var(--color-text-muted)] mt-1">{{ __('ui.wishlist_subtitle') }}</p>
                        </div>
                        <a
                            href="{{ url($locale === 'en' ? '/en/shop' : '/shop') }}"
                            class="inline-flex min-h-[42px] items-center gap-1.5 rounded-xl border border-[var(--color-border)] px-4 py-2 text-xs font-bold text-[var(--color-text)] hover:border-[var(--color-primary)] transition-colors"
                        >
                            <span>{{ __('ui.store_continue_shopping') }}</span>
                        </a>
                    </header>

                    @if ($items === [])
                        <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-10 text-center space-y-3">
                            <p class="font-bold text-[var(--color-text)]">{{ __('ui.wishlist_empty_title') }}</p>
                            <p class="text-sm text-[var(--color-text-muted)]">{{ __('ui.wishlist_empty_hint') }}</p>
                        </div>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
                            @foreach ($items as $item)
                                <x-shop.product-card :product="$item" :locale="$locale" :storefront="$storefront" heading-tag="h2" />
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
