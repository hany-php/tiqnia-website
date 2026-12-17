@extends('layouts.app', [
    'seo' => $seo ?? null,
    'title' => __('ui.wishlist_title').' | '.$shell->companyName,
    'description' => __('ui.wishlist_subtitle'),
])

@section('content')
    @php
        $shopUrl = url($locale === 'en' ? '/en/shop' : '/shop');
    @endphp

    <section class="w-full py-10 md:py-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-7 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[var(--color-text)]">{{ __('ui.wishlist_title') }}</h1>
                    <p class="mt-1 text-sm text-[var(--color-text-muted)]">{{ __('ui.wishlist_subtitle') }}</p>
                </div>

                <a
                    href="{{ $shopUrl }}"
                    class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface-card)] hover:border-[var(--color-primary)] px-4 py-2 text-sm font-semibold text-[var(--color-text)] transition-colors"
                >
                    <x-ui.material-icon name="storefront" class="w-4 h-4" />
                    <span>{{ __('ui.store_continue_shopping') }}</span>
                </a>
            </div>

            @if (session('wishlist_status'))
                <div role="status" class="mb-6 rounded-xl border border-[var(--color-success-border)] bg-[var(--color-success-bg)] px-4 py-3 text-sm font-semibold text-[var(--color-success)]">
                    {{ session('wishlist_status') }}
                </div>
            @endif

            @if ($items === [])
                <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] px-6 py-16 text-center shadow-xs">
                    <div class="mx-auto mb-5 flex h-18 w-18 items-center justify-center rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-accent)]">
                        <x-ui.material-icon name="favorite" class="w-9 h-9" />
                    </div>
                    <h2 class="text-xl font-bold text-[var(--color-text)] mb-2">{{ __('ui.wishlist_empty_title') }}</h2>
                    <p class="mx-auto max-w-md text-sm text-[var(--color-text-muted)] mb-6">{{ __('ui.wishlist_empty_hint') }}</p>
                    <a
                        href="{{ $shopUrl }}"
                        class="inline-flex items-center justify-center gap-2 min-h-[48px] rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-6 py-3 font-bold text-white transition-colors"
                    >
                        <span>{{ __('ui.store_continue_shopping') }}</span>
                    </a>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                    @foreach ($items as $item)
                        <x-shop.product-card :product="$item" :locale="$locale" :storefront="$storefront" heading-tag="h2" />
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
