@extends('layouts.app', [
    'seo' => $seo ?? null,
    'title' => __('ui.bundles_page_title').' | '.$shell->companyName,
    'description' => __('ui.bundles_page_subtitle'),
])

@section('content')
    <section class="w-full py-10 md:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-sm text-[var(--color-text-muted)] mb-6">
                <a href="{{ url($locale === 'en' ? '/en' : '/') }}" class="hover:text-[var(--color-primary-text)]">{{ __('ui.breadcrumb_home') }}</a>
                <span aria-hidden="true">/</span>
                <span class="text-[var(--color-text)] font-medium" aria-current="page">{{ __('ui.bundles_page_title') }}</span>
            </nav>

            <div class="mb-10 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-[var(--color-text)]">{{ __('ui.bundles_page_title') }}</h1>
                    <p class="mt-2 max-w-2xl text-sm sm:text-base text-[var(--color-text-muted)]">{{ __('ui.bundles_page_subtitle') }}</p>
                </div>
                <a
                    href="{{ url($locale === 'en' ? '/en/shop' : '/shop') }}"
                    class="inline-flex min-h-[44px] items-center gap-2 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] hover:border-[var(--color-primary)] px-4 py-2 text-sm font-semibold text-[var(--color-text)]"
                >
                    <x-ui.material-icon name="storefront" class="w-4 h-4" />
                    <span>{{ __('ui.store_back_to_shop') }}</span>
                </a>
            </div>

            @if ($bundles->isEmpty())
                <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-10 text-center space-y-3">
                    <div class="mx-auto inline-flex h-14 w-14 items-center justify-center rounded-full bg-[var(--color-surface)] text-[var(--color-primary-text)]">
                        <x-ui.material-icon name="inventory" class="w-7 h-7" />
                    </div>
                    <h2 class="text-xl font-bold text-[var(--color-text)]">{{ __('ui.bundles_empty_state') }}</h2>
                    <p class="text-sm text-[var(--color-text-muted)]">{{ __('ui.bundles_empty_hint') }}</p>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($bundles as $bundle)
                        @php
                            $bundleTitle = (string) $bundle->getTranslation('name', $locale, true);
                            $bundleCover = $bundle->coverUrl('card');
                            $effectiveStock = $bundle->effectiveStock();
                            $savingsPercent = $bundle->savingsPercent();
                        @endphp
                        <article class="flex flex-col overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] shadow-xs transition-all hover:border-[var(--color-primary)] hover:shadow-md">
                            <div class="relative aspect-[16/10] overflow-hidden border-b border-[var(--color-border)] bg-[var(--color-surface)]">
                                @if ($bundleCover !== null)
                                    <img
                                        src="{{ $bundleCover }}"
                                        alt="{{ $bundleTitle }}"
                                        width="720"
                                        height="480"
                                        loading="lazy"
                                        class="h-full w-full object-contain"
                                    >
                                @else
                                    <div class="flex h-full w-full items-center justify-center text-[var(--color-primary-text)]">
                                        <x-ui.material-icon name="inventory" class="w-16 h-16 opacity-60" />
                                    </div>
                                @endif

                                @if ($savingsPercent > 0)
                                    <span class="absolute top-3 start-3 inline-flex items-center gap-1 rounded-full border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-2.5 py-1 text-xs font-extrabold text-[var(--color-error)]" dir="ltr">
                                        <x-ui.material-icon name="local_offer" class="w-3.5 h-3.5" />
                                        <span>-{{ $savingsPercent }}%</span>
                                    </span>
                                @endif
                            </div>

                            <div class="flex flex-1 flex-col justify-between p-5 gap-4">
                                <div class="space-y-2">
                                    <h2 class="text-lg font-extrabold text-[var(--color-text)] leading-snug">
                                        <a href="{{ $bundle->publicUrl($locale) }}" class="hover:text-[var(--color-primary-text)]">
                                            {{ $bundleTitle }}
                                        </a>
                                    </h2>
                                    <p class="text-xs font-medium text-[var(--color-text-muted)]">
                                        {{ __('ui.bundle_includes_count', ['count' => $bundle->items->count()]) }}
                                    </p>
                                </div>

                                <div class="space-y-3 border-t border-[var(--color-border)] pt-4">
                                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                                        <div class="flex flex-wrap items-baseline gap-2">
                                            <span class="tiqnia-price-text text-xl font-extrabold">{{ $bundle->formattedBundlePrice($locale) }}</span>
                                            @if ($bundle->savingsAmount() > 0)
                                                <span class="text-xs text-[var(--color-text-muted)] line-through">{{ $bundle->formattedComponentsTotal($locale) }}</span>
                                            @endif
                                        </div>
                                        @if ($effectiveStock > 0)
                                            <span class="text-xs font-bold text-[var(--color-success)]">{{ __('ui.store_in_stock') }}</span>
                                        @else
                                            <span class="text-xs font-bold text-[var(--color-error)]">{{ __('ui.store_out_of_stock') }}</span>
                                        @endif
                                    </div>

                                    <a
                                        href="{{ $bundle->publicUrl($locale) }}"
                                        class="inline-flex w-full min-h-[44px] items-center justify-center gap-2 rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-4 py-2 text-sm font-bold text-white transition-colors"
                                    >
                                        <span>{{ __('ui.bundle_view_details') }}</span>
                                        <x-ui.material-icon name="arrow_forward" class="w-4 h-4" />
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($bundles->hasPages())
                    <div class="mt-10">
                        {{ $bundles->links('components.ui.pagination') }}
                    </div>
                @endif
            @endif
        </div>
    </section>
@endsection
