@extends('layouts.app', [
    'seo' => $seo ?? null,
    'title' => $title.' | '.$shell->companyName,
    'description' => $description !== '' ? $description : __('ui.bundles_page_subtitle'),
])

@section('content')
    @php
        $bundlesUrl = url($locale === 'en' ? '/en/bundles' : '/bundles');
        $galleryImages = $bundle->galleryImages($locale);
        $savingsAmount = $bundle->savingsAmount();
        $savingsPercent = $bundle->savingsPercent();
    @endphp

    <section class="w-full py-10 md:py-16">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-sm text-[var(--color-text-muted)] mb-6">
                <a href="{{ url($locale === 'en' ? '/en' : '/') }}" class="hover:text-[var(--color-primary-text)]">{{ __('ui.breadcrumb_home') }}</a>
                <span aria-hidden="true">/</span>
                <a href="{{ $bundlesUrl }}" class="hover:text-[var(--color-primary-text)]">{{ __('ui.bundles_page_title') }}</a>
                <span aria-hidden="true">/</span>
                <span class="text-[var(--color-text)] font-medium" aria-current="page">{{ $title }}</span>
            </nav>

            @if ($errors->has('cart'))
                <div role="alert" class="mb-6 rounded-xl border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-4 py-3 text-sm font-semibold text-[var(--color-error)]">
                    {{ $errors->first('cart') }}
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-start">
                <div class="space-y-3" data-product-gallery>
                    <div class="relative overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-white dark:bg-[var(--color-surface)] aspect-[4/3]">
                        @if (count($galleryImages) > 0)
                            <img
                                src="{{ $galleryImages[0]['url'] }}"
                                alt="{{ $galleryImages[0]['alt'] }}"
                                width="1280"
                                height="720"
                                fetchpriority="high"
                                data-gallery-main-img
                                class="h-full w-full object-contain p-2"
                            >
                            @if (count($galleryImages) > 1)
                                <span
                                    data-gallery-counter
                                    dir="ltr"
                                    class="absolute bottom-3 end-3 rounded-full bg-slate-900/75 px-3 py-1 text-xs font-bold text-white"
                                >
                                    1 / {{ count($galleryImages) }}
                                </span>
                                <button
                                    type="button"
                                    data-gallery-prev
                                    aria-label="{{ __('ui.store_gallery_prev') }}"
                                    class="absolute top-1/2 start-3 -translate-y-1/2 inline-flex h-10 w-10 items-center justify-center rounded-full border border-[var(--color-border)] bg-white/90 text-[var(--color-text)] shadow-sm hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] cursor-pointer"
                                >
                                    <x-ui.material-icon name="chevron_left" class="w-5 h-5" />
                                </button>
                                <button
                                    type="button"
                                    data-gallery-next
                                    aria-label="{{ __('ui.store_gallery_next') }}"
                                    class="absolute top-1/2 end-3 -translate-y-1/2 inline-flex h-10 w-10 items-center justify-center rounded-full border border-[var(--color-border)] bg-white/90 text-[var(--color-text)] shadow-sm hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] cursor-pointer"
                                >
                                    <x-ui.material-icon name="chevron_right" class="w-5 h-5" />
                                </button>
                            @endif
                        @else
                            <div class="flex h-full w-full items-center justify-center text-[var(--color-primary-text)]">
                                <x-ui.material-icon name="inventory" class="w-20 h-20 opacity-60" />
                            </div>
                        @endif
                    </div>

                    @if (count($galleryImages) > 1)
                        <div class="grid grid-cols-4 sm:grid-cols-5 gap-2.5">
                            @foreach ($galleryImages as $idx => $slide)
                                <button
                                    type="button"
                                    data-gallery-thumb="{{ $idx }}"
                                    data-gallery-full="{{ $slide['url'] }}"
                                    data-gallery-alt="{{ $slide['alt'] }}"
                                    aria-pressed="{{ $idx === 0 ? 'true' : 'false' }}"
                                    class="aspect-square overflow-hidden rounded-xl border-2 border-[var(--color-border)] bg-white dark:bg-[var(--color-surface)] p-1 transition-colors aria-pressed:border-[var(--color-primary)] hover:border-[var(--color-primary)]/70 cursor-pointer"
                                >
                                    <img
                                        src="{{ $slide['thumb'] }}"
                                        alt="{{ $slide['alt'] }}"
                                        width="160"
                                        height="160"
                                        loading="lazy"
                                        class="h-full w-full object-contain"
                                    >
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 sm:p-8 shadow-xs space-y-6">
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-1 text-xs font-bold text-[var(--color-primary-text)] mb-3">
                            <x-ui.material-icon name="inventory" class="w-3.5 h-3.5" />
                            <span>{{ __('ui.bundle_badge') }}</span>
                        </span>
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-[var(--color-text)] leading-tight">{{ $title }}</h1>
                        @if ($description !== '')
                            <p class="mt-3 text-sm sm:text-base text-[var(--color-text-muted)] leading-relaxed">{{ $description }}</p>
                        @endif
                    </div>

                    <div class="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-baseline gap-3">
                                <p class="tiqnia-price-text text-3xl font-extrabold">{{ $bundle->formattedBundlePrice($locale) }}</p>
                                @if ($savingsAmount > 0)
                                    <p class="text-base text-[var(--color-text-muted)] line-through">{{ $bundle->formattedComponentsTotal($locale) }}</p>
                                    <span class="inline-flex items-center gap-1 rounded-full border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-2.5 py-0.5 text-xs font-extrabold text-[var(--color-error)]" dir="ltr">
                                        -{{ $savingsPercent }}%
                                    </span>
                                @endif
                            </div>
                            @if ($savingsAmount > 0)
                                <p class="mt-1 text-xs font-bold text-[var(--color-success)]">
                                    {{ __('ui.bundle_you_save', ['amount' => $bundle->formattedSavingsAmount($locale)]) }}
                                </p>
                            @endif
                        </div>

                        @if ($effectiveStock > 0)
                            <span class="inline-flex items-center rounded-full border border-[var(--color-success-border)] bg-[var(--color-success-bg)] px-3 py-1 text-xs font-bold text-[var(--color-success)]">
                                {{ __('ui.bundle_sets_available', ['count' => $effectiveStock]) }}
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-full border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-3 py-1 text-xs font-bold text-[var(--color-error)]">
                                {{ __('ui.store_out_of_stock') }}
                            </span>
                        @endif
                    </div>

                    @if ($enableCart && $effectiveStock > 0)
                        <form
                            method="POST"
                            action="{{ url(($locale === 'en' ? '/en' : '').'/bundles/'.$bundle->slug.'/add-to-cart') }}"
                            class="flex flex-wrap items-center gap-3"
                        >
                            @csrf
                            <label for="bundle-qty" class="sr-only">{{ __('ui.store_quantity') }}</label>
                            <input
                                type="number"
                                id="bundle-qty"
                                name="quantity"
                                value="1"
                                min="1"
                                max="{{ min(20, $effectiveStock) }}"
                                class="w-20 min-h-[48px] rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-center font-bold text-[var(--color-text)]"
                            >
                            <button
                                type="submit"
                                class="inline-flex flex-1 min-h-[48px] items-center justify-center gap-2 rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-6 py-2.5 font-bold text-white transition-colors cursor-pointer"
                            >
                                <x-ui.material-icon name="add_shopping_cart" class="w-5 h-5" />
                                <span>{{ __('ui.bundle_add_to_cart') }}</span>
                            </button>
                        </form>
                    @endif

                    <div class="border-t border-[var(--color-border)] pt-5 space-y-3">
                        <div>
                            <h2 class="text-base font-bold text-[var(--color-text)]">{{ __('ui.bundle_components_heading') }}</h2>
                            <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">{{ __('ui.bundle_effective_stock_hint') }}</p>
                        </div>
                        <ul class="divide-y divide-[var(--color-border)] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)]/50">
                            @foreach ($bundle->items as $item)
                                @if ($item->product !== null)
                                    @php
                                        $itemThumb = $item->product->coverUrl('thumb');
                                        $itemSets = intdiv(max(0, (int) $item->product->stock_quantity), max(1, (int) $item->quantity));
                                    @endphp
                                    <li class="flex flex-wrap items-center justify-between gap-3 p-3.5 text-sm">
                                        <div class="flex items-center gap-3 min-w-0">
                                            @if ($itemThumb !== null)
                                                <img
                                                    src="{{ $itemThumb }}"
                                                    alt="{{ $item->product->getTranslation('name', $locale, true) }}"
                                                    width="48"
                                                    height="48"
                                                    loading="lazy"
                                                    class="h-12 w-12 shrink-0 rounded-lg border border-[var(--color-border)] bg-white object-contain p-0.5"
                                                >
                                            @else
                                                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-primary-text)]">
                                                    <x-ui.material-icon name="inventory" class="w-5 h-5 opacity-60" />
                                                </span>
                                            @endif
                                            <div class="min-w-0">
                                                <a href="{{ $item->product->publicUrl($locale) }}" class="block font-semibold text-[var(--color-text)] hover:text-[var(--color-primary-text)] truncate">
                                                    {{ $item->product->getTranslation('name', $locale, true) }}
                                                </a>
                                                <span class="text-xs text-[var(--color-text-muted)]">
                                                    {{ __('ui.bundle_component_stock', ['stock' => $item->product->stock_quantity, 'sets' => $itemSets]) }}
                                                </span>
                                            </div>
                                        </div>
                                        <span class="font-mono text-xs font-bold text-[var(--color-text-muted)] shrink-0" dir="ltr">
                                            × {{ $item->quantity }} · {{ \App\Support\Money::format($item->product->sale_price * $item->quantity, $locale) }}
                                        </span>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
