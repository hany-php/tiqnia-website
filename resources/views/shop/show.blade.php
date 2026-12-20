@extends('layouts.app', [
    'seo' => $seo ?? null,
    'title' => $product['name'].' | '.$shell->companyName,
    'description' => $product['description'] !== '' ? $product['description'] : __('ui.store_page_subtitle'),
    'loadMaterialSymbolsFont' => $loadMaterialSymbolsFont ?? false,
])

@section('content')
    @php
        $brand = $product['brand'] ?? null;
        $sku = $product['sku'] ?? null;
        $hasPrice = (bool) ($product['hasPrice'] ?? ($product['salePrice'] > 0));
        $enableCart = (bool) ($storefront['enableCart'] ?? true);
        $enableWhatsapp = (bool) ($storefront['enableWhatsapp'] ?? true);
        $placeholderStyle = (string) ($storefront['placeholderStyle'] ?? 'illustrated');
        $canAddToCart = $enableCart && $product['inStock'] && $hasPrice;
        $categoryFilterUrl = $product['categorySlug'] !== ''
            ? $shopBaseUrl.'?'.http_build_query(['category' => $product['categorySlug']])
            : $shopBaseUrl;
        $brandFilterUrl = $brand !== null
            ? $shopBaseUrl.'?'.http_build_query(['brand' => $brand['slug']])
            : null;
    @endphp

    <section class="w-full py-10 md:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-sm text-[var(--color-text-muted)] mb-6">
                <a href="{{ url($locale === 'en' ? '/en' : '/') }}" class="hover:text-[var(--color-primary)]">{{ __('ui.breadcrumb_home') }}</a>
                <span aria-hidden="true">/</span>
                <a href="{{ $shopBaseUrl }}" class="hover:text-[var(--color-primary)]">{{ __('ui.store_page_title') }}</a>
                @if ($product['categoryName'] !== '')
                    <span aria-hidden="true">/</span>
                    <a href="{{ $categoryFilterUrl }}" class="hover:text-[var(--color-primary)]">{{ $product['categoryName'] }}</a>
                @endif
                <span aria-hidden="true">/</span>
                <span class="text-[var(--color-text)] font-medium" aria-current="page">{{ $product['name'] }}</span>
            </nav>

            @if ($errors->has('cart'))
                <div
                    role="alert"
                    class="mb-6 rounded-xl border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-4 py-3.5 text-sm font-semibold text-[var(--color-error)]"
                >
                    {{ $errors->first('cart') }}
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-12 items-start">
                {{-- Product Visual / Interactive In-Page Gallery & Lightbox --}}
                @php
                    $slides = $mediaSlides ?? [];
                    $slideCount = count($slides);
                @endphp
                <div>
                    @if ($slideCount > 0)
                        <div data-product-gallery data-testid="product-gallery">
                            <div class="group relative w-full aspect-[16/10] sm:aspect-[4/3] lg:aspect-[16/11] overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface)]">
                                <button
                                    type="button"
                                    data-gallery-open-lightbox
                                    data-testid="product-gallery-zoom-trigger"
                                    aria-label="{{ __('ui.store_gallery_zoom') }}"
                                    class="block h-full w-full cursor-zoom-in text-start focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-primary)]"
                                >
                                    <img
                                        src="{{ $slides[0]['full'] }}"
                                        alt="{{ $slides[0]['alt'] }}"
                                        width="1280"
                                        height="800"
                                        fetchpriority="high"
                                        decoding="async"
                                        data-gallery-main-img
                                        data-testid="product-gallery-main-img"
                                        class="h-full w-full object-contain bg-[var(--color-surface)] transition-transform duration-300 group-hover:scale-[1.02] motion-reduce:transform-none"
                                    >
                                </button>

                                <span
                                    aria-hidden="true"
                                    class="pointer-events-none absolute top-3 end-3 inline-flex items-center gap-1.5 rounded-full border border-[var(--color-border)] bg-[var(--color-surface-card)]/90 px-3 py-1.5 text-xs font-semibold text-[var(--color-text)] shadow-xs backdrop-blur-xs"
                                >
                                    <x-ui.material-icon name="zoom_in" class="w-4 h-4 text-[var(--color-primary)]" />
                                    <span>{{ __('ui.store_gallery_zoom') }}</span>
                                </span>

                                @if ($slideCount > 1)
                                    <button
                                        type="button"
                                        data-gallery-prev
                                        data-testid="product-gallery-prev"
                                        aria-label="{{ __('ui.store_gallery_prev') }}"
                                        class="absolute top-1/2 start-3 -translate-y-1/2 inline-flex h-11 w-11 items-center justify-center rounded-full border border-[var(--color-border)] bg-[var(--color-surface-card)]/90 text-[var(--color-text)] shadow-sm backdrop-blur-xs hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
                                    >
                                        <x-ui.material-icon name="chevron_left" class="w-6 h-6" />
                                    </button>

                                    <button
                                        type="button"
                                        data-gallery-next
                                        data-testid="product-gallery-next"
                                        aria-label="{{ __('ui.store_gallery_next') }}"
                                        class="absolute top-1/2 end-3 -translate-y-1/2 inline-flex h-11 w-11 items-center justify-center rounded-full border border-[var(--color-border)] bg-[var(--color-surface-card)]/90 text-[var(--color-text)] shadow-sm backdrop-blur-xs hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
                                    >
                                        <x-ui.material-icon name="chevron_right" class="w-6 h-6" />
                                    </button>

                                    <span
                                        data-gallery-counter
                                        dir="ltr"
                                        class="pointer-events-none absolute bottom-3 end-3 rounded-full bg-slate-900/75 px-3 py-1 text-xs font-bold text-white backdrop-blur-xs"
                                    >
                                        1 / {{ $slideCount }}
                                    </span>
                                @endif
                            </div>

                            @if ($slideCount > 1)
                                <div
                                    class="grid grid-cols-4 sm:grid-cols-5 gap-2.5 mt-3.5"
                                    role="group"
                                    aria-label="{{ __('ui.store_gallery_heading') }}"
                                >
                                    @foreach ($slides as $index => $slide)
                                        <button
                                            type="button"
                                            data-gallery-thumb="{{ $index }}"
                                            data-gallery-full="{{ $slide['full'] }}"
                                            data-gallery-alt="{{ $slide['alt'] }}"
                                            data-testid="product-gallery-thumb-{{ $index }}"
                                            aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"
                                            aria-label="{{ __('ui.store_gallery_view_image', ['number' => $index + 1, 'total' => $slideCount]) }}"
                                            class="tiqnia-gallery-thumb block overflow-hidden rounded-xl border-2 border-[var(--color-border)] bg-[var(--color-surface)] p-0 transition-all hover:border-[var(--color-primary)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-primary)]"
                                        >
                                            <img
                                                src="{{ $slide['thumb'] }}"
                                                alt=""
                                                width="400"
                                                height="300"
                                                loading="eager" fetchpriority="high"
                                                decoding="async"
                                                class="w-full aspect-[4/3] object-cover block"
                                            >
                                        </button>
                                    @endforeach
                                </div>
                            @endif

                            {{-- Native Fullscreen Lightbox Dialog (Stays in Page — Never Opens a New Tab) --}}
                            <dialog
                                id="product-gallery-lightbox"
                                closedby="any"
                                aria-label="{{ __('ui.store_gallery_lightbox_label') }}"
                                data-gallery-lightbox
                                data-testid="product-gallery-lightbox"
                                class="tiqnia-lightbox-dialog"
                            >
                                <div class="flex h-full flex-col">
                                    <div class="flex items-center justify-between gap-4 border-b border-white/15 px-4 py-3 text-white">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <span class="truncate text-sm sm:text-base font-bold">{{ $product['name'] }}</span>
                                            @if ($slideCount > 1)
                                                <span
                                                    data-gallery-lightbox-counter
                                                    dir="ltr"
                                                    class="shrink-0 rounded-full bg-white/15 px-2.5 py-0.5 text-xs font-bold text-white"
                                                >
                                                    1 / {{ $slideCount }}
                                                </span>
                                            @endif
                                        </div>
                                        <button
                                            type="button"
                                            data-gallery-lightbox-close
                                            data-testid="product-gallery-lightbox-close"
                                            autofocus
                                            aria-label="{{ __('ui.store_gallery_close') }}"
                                            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-white/15 text-white hover:bg-white/25 transition-colors"
                                        >
                                            <x-ui.material-icon name="close" class="w-6 h-6" />
                                        </button>
                                    </div>

                                    <div class="relative flex flex-1 items-center justify-center overflow-hidden p-4 sm:p-8" data-gallery-swipe-stage>
                                        <img
                                            src="{{ $slides[0]['full'] }}"
                                            alt="{{ $slides[0]['alt'] }}"
                                            data-gallery-lightbox-img
                                            data-testid="product-gallery-lightbox-img"
                                            class="max-h-[72vh] max-w-full rounded-xl object-contain shadow-2xl select-none"
                                        >

                                        @if ($slideCount > 1)
                                            <button
                                                type="button"
                                                data-gallery-prev
                                                aria-label="{{ __('ui.store_gallery_prev') }}"
                                                class="absolute top-1/2 start-3 sm:start-5 -translate-y-1/2 inline-flex h-12 w-12 items-center justify-center rounded-full bg-slate-900/75 text-white border border-white/20 hover:bg-slate-800 transition-colors"
                                            >
                                                <x-ui.material-icon name="chevron_left" class="w-7 h-7" />
                                            </button>

                                            <button
                                                type="button"
                                                data-gallery-next
                                                aria-label="{{ __('ui.store_gallery_next') }}"
                                                class="absolute top-1/2 end-3 sm:end-5 -translate-y-1/2 inline-flex h-12 w-12 items-center justify-center rounded-full bg-slate-900/75 text-white border border-white/20 hover:bg-slate-800 transition-colors"
                                            >
                                                <x-ui.material-icon name="chevron_right" class="w-7 h-7" />
                                            </button>
                                        @endif
                                    </div>

                                    @if ($slideCount > 1)
                                        <div class="flex items-center justify-center gap-2 overflow-x-auto border-t border-white/15 px-4 py-3">
                                            @foreach ($slides as $index => $slide)
                                                <button
                                                    type="button"
                                                    data-gallery-thumb="{{ $index }}"
                                                    aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"
                                                    aria-label="{{ __('ui.store_gallery_view_image', ['number' => $index + 1, 'total' => $slideCount]) }}"
                                                    class="tiqnia-gallery-thumb h-14 w-20 shrink-0 overflow-hidden rounded-lg border-2 border-white/25 bg-slate-900 p-0 opacity-75 transition-all hover:opacity-100"
                                                >
                                                    <img
                                                        src="{{ $slide['thumb'] }}"
                                                        alt=""
                                                        width="160"
                                                        height="120"
                                                        loading="lazy"
                                                        class="h-full w-full object-cover block"
                                                    >
                                                </button>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </dialog>
                        </div>
                    @else
                        <x-shop.product-visual :product="$product" variant="hero" :placeholder-style="$placeholderStyle" />
                    @endif
                </div>

                {{-- Product Information & Purchase Box --}}
                <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 sm:p-8 shadow-xs">
                    <div class="mb-4 flex flex-wrap items-center gap-2">
                        @if ($product['categoryName'] !== '')
                            <a
                                href="{{ $categoryFilterUrl }}"
                                class="inline-flex items-center gap-1.5 rounded-full border border-[var(--color-border)] bg-[var(--color-surface)] hover:border-[var(--color-primary)] px-3 py-1 text-xs font-semibold text-[var(--color-text)] transition-colors"
                            >
                                <x-ui.material-icon :name="$product['placeholder']['icon'] ?? 'category'" class="w-3.5 h-3.5 text-[var(--color-secondary-dark)]" />
                                <span>{{ $product['categoryName'] }}</span>
                            </a>
                        @endif

                        @if ($brand !== null && $brandFilterUrl !== null)
                            <a
                                href="{{ $brandFilterUrl }}"
                                class="inline-flex items-center gap-1 rounded-full bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-3 py-1 text-xs font-bold text-white transition-colors"
                            >
                                <span>{{ $brand['label'] }}</span>
                            </a>
                        @endif

                        @if (! empty($product['isFeatured']))
                            <span class="inline-flex items-center gap-1 rounded-full border border-[var(--color-accent-border)] bg-[var(--color-accent-tint)] px-3 py-1 text-xs font-bold text-[var(--color-accent-text)]">
                                <x-ui.material-icon name="star" class="w-3.5 h-3.5" />
                                <span>{{ __('ui.store_featured_badge') }}</span>
                            </span>
                        @endif
                    </div>

                    <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-[var(--color-text)] leading-tight mb-4">
                        {{ $product['name'] }}
                    </h1>

                    @if ((int) ($product['reviewsCount'] ?? 0) > 0)
                        <a
                            href="#product-reviews"
                            class="mb-4 inline-flex items-center gap-2 text-sm font-semibold text-[var(--color-text-muted)] hover:text-[var(--color-primary-text)] transition-colors"
                        >
                            <x-shop.rating-stars :rating="$product['reviewsAvg']" size="w-4 h-4" />
                            <span dir="ltr" class="font-bold text-[var(--color-text)]">{{ number_format((float) $product['reviewsAvg'], 1) }}</span>
                            <span>({{ __('ui.review_count_label', ['count' => $product['reviewsCount']]) }})</span>
                        </a>
                    @endif

                    @if ($sku !== null)
                        <p class="mb-5 flex flex-wrap items-center gap-2 text-xs sm:text-sm text-[var(--color-text-muted)]">
                            <span class="font-semibold">{{ __('ui.store_sku_label') }}:</span>
                            <code dir="ltr" class="rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-2.5 py-0.5 font-mono text-xs text-[var(--color-text)]">
                                {{ $sku }}
                            </code>
                        </p>
                    @endif

                    <div class="mb-6 flex flex-col gap-3 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4">
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <div>
                                @if ($hasPrice)
                                    <div class="flex flex-wrap items-baseline gap-3">
                                        <p class="tiqnia-price-text text-3xl font-extrabold">{{ $product['formattedSalePrice'] }}</p>
                                        @if (! empty($product['hasActiveDiscount']) && ! empty($product['formattedCompareAtPrice']))
                                            <p class="text-base font-medium text-[var(--color-text-muted)] line-through">
                                                <span class="sr-only">{{ __('ui.store_was_price') }} </span>{{ $product['formattedCompareAtPrice'] }}
                                            </p>
                                            <span class="inline-flex items-center gap-1 rounded-full border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-2.5 py-0.5 text-xs font-extrabold text-[var(--color-error)]" dir="ltr">
                                                <x-ui.material-icon name="local_offer" class="w-3.5 h-3.5" />
                                                <span>-{{ $product['discountPercent'] }}%</span>
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <p class="text-xl font-bold text-[var(--color-secondary-dark)]">{{ __('ui.store_price_on_request') }}</p>
                                @endif
                            </div>

                            @if ($product['inStock'])
                                <span class="inline-flex items-center gap-1.5 rounded-full border {{ $product['lowStock'] ? 'border-[var(--color-accent-border)] bg-[var(--color-accent-tint)] text-[var(--color-accent-text)]' : 'border-[var(--color-success-border)] bg-[var(--color-success-bg)] text-[var(--color-success)]' }} px-3.5 py-1.5 text-xs sm:text-sm font-bold">
                                    <span class="h-2 w-2 rounded-full bg-current" aria-hidden="true"></span>
                                    <span>{{ $product['lowStock'] ? __('ui.store_low_stock') : __('ui.store_in_stock') }}</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-3.5 py-1.5 text-xs sm:text-sm font-bold text-[var(--color-error)]">
                                    <span>{{ __('ui.store_out_of_stock') }}</span>
                                </span>
                            @endif
                        </div>

                        @if (! empty($product['hasFlashCountdown']) && ! empty($product['saleEndsAtIso']))
                            <div
                                data-tiqnia-countdown
                                data-countdown-target="{{ $product['saleEndsAtIso'] }}"
                                data-testid="product-flash-countdown"
                                class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-[var(--color-accent-border)] bg-[var(--color-accent-tint)] px-3.5 py-2.5 text-xs sm:text-sm text-[var(--color-accent-text)]"
                            >
                                <span class="inline-flex items-center gap-1.5 font-bold">
                                    <x-ui.material-icon name="timer" class="w-4 h-4 shrink-0" />
                                    <span>{{ __('ui.store_flash_offer_ends_in') }}</span>
                                </span>
                                <div data-countdown-grid class="flex items-center gap-2 font-mono font-extrabold" dir="ltr">
                                    <span class="rounded bg-[var(--color-surface-card)] px-2 py-0.5 text-[var(--color-text)]"><span data-countdown-days>0</span>{{ __('ui.store_countdown_d') }}</span>
                                    <span class="rounded bg-[var(--color-surface-card)] px-2 py-0.5 text-[var(--color-text)]"><span data-countdown-hours>0</span>{{ __('ui.store_countdown_h') }}</span>
                                    <span class="rounded bg-[var(--color-surface-card)] px-2 py-0.5 text-[var(--color-text)]"><span data-countdown-minutes>0</span>{{ __('ui.store_countdown_m') }}</span>
                                    <span class="rounded bg-[var(--color-surface-card)] px-2 py-0.5 text-[var(--color-text)]"><span data-countdown-seconds>0</span>{{ __('ui.store_countdown_s') }}</span>
                                </div>
                                <span data-countdown-expired hidden class="font-bold">{{ __('ui.store_flash_offer_ended') }}</span>
                            </div>
                        @endif
                    </div>

                    @if ($product['description'] !== '')
                        <p class="text-base text-[var(--color-text)] leading-relaxed mb-7">{{ $product['description'] }}</p>
                    @endif

                    <div class="flex flex-col sm:flex-row gap-3">
                        @if ($canAddToCart)
                            @php
                                $showSessionCart = session('store.cart', []);
                                $showInCartQty = is_array($showSessionCart) ? (int) ($showSessionCart[$product['id']] ?? 0) : 0;
                                $showMaxCartQty = min(99, max(1, (int) $product['stockQuantity']));
                            @endphp
                            <div data-cart-control data-product-id="{{ $product['id'] }}" class="flex-1 min-w-0">
                                <form
                                    method="POST"
                                    action="{{ url($locale === 'en' ? '/en/cart/add' : '/cart/add') }}"
                                    data-display-class="flex"
                                    @class(['items-center gap-3 w-full', 'flex' => $showInCartQty === 0, 'hidden' => $showInCartQty > 0])
                                >
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product['id'] }}">
                                    <label class="sr-only" for="quantity">{{ __('ui.store_quantity') }}</label>
                                    <input
                                        type="number"
                                        id="quantity"
                                        name="quantity"
                                        value="1"
                                        min="1"
                                        max="{{ $showMaxCartQty }}"
                                        class="w-20 min-h-[48px] rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-2.5 text-center font-bold text-[var(--color-text)]"
                                    >
                                    <button
                                        type="submit"
                                        class="inline-flex flex-1 min-h-[48px] items-center justify-center gap-2 rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-6 py-2.5 font-bold text-white transition-colors"
                                    >
                                        <x-ui.material-icon name="add_shopping_cart" class="w-5 h-5" />
                                        <span>{{ __('ui.store_add_to_cart') }}</span>
                                    </button>
                                </form>

                                <x-shop.cart-stepper
                                    :product-id="$product['id']"
                                    :quantity="$showInCartQty"
                                    :max-quantity="$showMaxCartQty"
                                    :locale="$locale"
                                    height-class="min-h-[48px]"
                                />
                            </div>
                        @endif

                        @if ($enableCart)
                            @php
                                $isProductWishlisted = app(\App\Services\WishlistService::class)->contains((int) $product['id']);
                            @endphp
                            <form
                                method="POST"
                                action="{{ url($locale === 'en' ? '/en/wishlist/toggle' : '/wishlist/toggle') }}"
                                data-wishlist-form="true"
                            >
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product['id'] }}">
                                <button
                                    type="submit"
                                    data-wishlist-button
                                    data-wishlisted="{{ $isProductWishlisted ? 'true' : 'false' }}"
                                    data-testid="product-wishlist-toggle"
                                    aria-pressed="{{ $isProductWishlisted ? 'true' : 'false' }}"
                                    aria-label="{{ $isProductWishlisted ? __('ui.wishlist_remove_label') : __('ui.wishlist_add_label') }}"
                                    @class([
                                        'inline-flex w-full sm:w-auto min-h-[48px] min-w-[48px] items-center justify-center gap-2 rounded-[var(--radius-card)] border px-4 py-2.5 font-semibold transition-colors cursor-pointer',
                                        'border-[var(--color-accent)] bg-[var(--color-accent-tint)] text-[var(--color-accent)]' => $isProductWishlisted,
                                        'border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)] hover:border-[var(--color-accent)] hover:text-[var(--color-accent)]' => ! $isProductWishlisted,
                                    ])
                                >
                                    <x-ui.material-icon :name="$isProductWishlisted ? 'favorite_filled' : 'favorite'" class="w-5 h-5" />
                                    <span class="sm:sr-only">{{ $isProductWishlisted ? __('ui.wishlist_remove_label') : __('ui.wishlist_add_label') }}</span>
                                </button>
                            </form>
                        @endif

                        @if ($product['whatsappUrl'] !== '')
                            <a
                                href="{{ $product['whatsappUrl'] }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center justify-center gap-2 min-h-[48px] rounded-[var(--radius-card)] bg-[var(--color-whatsapp)] hover:bg-[var(--color-whatsapp-hover)] px-6 py-2.5 font-bold text-white transition-colors"
                            >
                                <x-ui.whatsapp-icon class="w-5 h-5" />
                                <span>{{ __('ui.store_whatsapp_button') }}</span>
                            </a>
                        @endif
                    </div>

                    @php
                        $isProductCompared = app(\App\Services\CompareService::class)->contains((int) $product['id']);
                    @endphp
                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <form
                            method="POST"
                            action="{{ url($locale === 'en' ? '/en/compare/toggle' : '/compare/toggle') }}"
                            data-compare-form="true"
                        >
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product['id'] }}">
                            <button
                                type="submit"
                                data-compare-button
                                data-comparing="{{ $isProductCompared ? 'true' : 'false' }}"
                                data-testid="product-compare-toggle"
                                aria-pressed="{{ $isProductCompared ? 'true' : 'false' }}"
                                class="inline-flex min-h-[44px] items-center gap-2 rounded-[var(--radius-card)] border px-4 py-2 text-sm font-semibold transition-colors cursor-pointer {{ $isProductCompared ? 'border-[var(--color-primary)] bg-[var(--color-primary)]/10 text-[var(--color-primary-text)]' : 'border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary-text)]' }}"
                            >
                                <x-ui.material-icon name="compare_arrows" class="w-4 h-4 shrink-0" />
                                <span>{{ $isProductCompared ? __('ui.compare_remove_label') : __('ui.compare_add_label') }}</span>
                            </button>
                        </form>
                        <a
                            href="{{ url($locale === 'en' ? '/en/compare' : '/compare') }}"
                            class="inline-flex min-h-[44px] items-center gap-1.5 text-sm font-semibold text-[var(--color-primary-text)] hover:underline underline-offset-4"
                        >
                            <span>{{ __('ui.compare_view_matrix') }}</span>
                            <x-ui.material-icon name="arrow_forward" class="w-4 h-4" />
                        </a>
                    </div>

                    @if (! $product['inStock'])
                        @php
                            $authCustomer = \Illuminate\Support\Facades\Auth::guard('customer')->user();
                            $prefillEmail = $authCustomer instanceof \App\Models\Customer ? $authCustomer->email : '';
                        @endphp
                        <div class="mt-6 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface)] p-5 space-y-3" data-testid="back-in-stock-box">
                            <div class="flex items-center gap-2 text-[var(--color-primary)]">
                                <x-ui.material-icon name="notifications_active" class="w-5 h-5 shrink-0" />
                                <h2 class="text-sm sm:text-base font-bold text-[var(--color-text)]">
                                    {{ __('ui.stock_alert_heading') }}
                                </h2>
                            </div>
                            <p class="text-xs sm:text-sm text-[var(--color-text-muted)]">
                                {{ __('ui.stock_alert_subtitle') }}
                            </p>

                            @if (session('stock_alert_success'))
                                <div role="status" class="rounded-xl border border-[var(--color-success-border)] bg-[var(--color-success-bg)] px-3.5 py-2.5 text-xs sm:text-sm font-semibold text-[var(--color-success)]">
                                    {{ session('stock_alert_success') }}
                                </div>
                            @endif

                            @if ($errors->has('email') || $errors->has('product_id') || $errors->has('consent'))
                                <div role="alert" class="rounded-xl border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-3.5 py-2.5 text-xs sm:text-sm font-semibold text-[var(--color-error)]">
                                    {{ $errors->first('email') ?: ($errors->first('product_id') ?: $errors->first('consent')) }}
                                </div>
                            @endif

                            <form method="POST" action="{{ url($locale === 'en' ? '/en/stock-alerts' : '/stock-alerts') }}" class="space-y-3">
                                @csrf
                                <x-honeypot />
                                <input type="hidden" name="product_id" value="{{ $product['id'] }}">

                                <div class="flex flex-col sm:flex-row gap-2.5">
                                    <label for="stock-alert-email" class="sr-only">{{ __('ui.contact_email') }}</label>
                                    <input
                                        type="email"
                                        id="stock-alert-email"
                                        name="email"
                                        value="{{ old('email', $prefillEmail) }}"
                                        required
                                        maxlength="150"
                                        dir="ltr"
                                        placeholder="{{ __('ui.stock_alert_email_placeholder') }}"
                                        class="flex-1 min-w-0 w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface-card)] px-3.5 py-2 text-sm text-[var(--color-text)] focus-visible:border-[var(--color-primary)]"
                                    >
                                    <button
                                        type="submit"
                                        class="min-h-[44px] shrink-0 rounded-xl bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-5 py-2 text-sm font-bold text-white transition-colors cursor-pointer"
                                    >
                                        {{ __('ui.stock_alert_submit') }}
                                    </button>
                                </div>

                                <label class="flex items-start gap-2 text-xs text-[var(--color-text-muted)] cursor-pointer">
                                    <input type="checkbox" name="consent" value="1" required class="mt-0.5 h-4 w-4 rounded border-[var(--color-border)] accent-[var(--color-primary)] shrink-0">
                                    <span>
                                        {{ __('ui.stock_alert_consent') }}
                                        <a href="{{ $locale === 'en' ? '/en/privacy' : '/privacy' }}" class="font-semibold text-[var(--color-primary)] underline">
                                            {{ __('ui.privacy_policy_link') }}
                                        </a>
                                    </span>
                                </label>
                            </form>
                        </div>
                    @endif

                    <p class="text-xs text-[var(--color-text-muted)] mt-3">{{ __('ui.store_whatsapp_hint') }}</p>

                    <ul class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-3 border-t border-[var(--color-border)] pt-5 text-xs sm:text-sm text-[var(--color-text-muted)]">
                        <li class="flex items-center gap-2">
                            <x-ui.material-icon name="payments" class="w-4 h-4 text-[var(--color-secondary-dark)]" />
                            <span>{{ __('ui.store_trust_cod') }}</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <x-ui.material-icon name="local_shipping" class="w-4 h-4 text-[var(--color-secondary-dark)]" />
                            <span>{{ __('ui.store_trust_delivery') }}</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <x-ui.material-icon name="verified" class="w-4 h-4 text-[var(--color-secondary-dark)]" />
                            <span>{{ __('ui.store_trust_support') }}</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <x-ui.material-icon name="storefront" class="w-4 h-4 text-[var(--color-secondary-dark)]" />
                            <span>{{ __('ui.fulfilment_pickup') }}</span>
                        </li>
                        @if (! empty($product['warrantyMonths']))
                            <li class="flex items-center gap-2 sm:col-span-2 text-[var(--color-primary-text)] font-semibold">
                                <x-ui.material-icon name="verified_user" class="w-4 h-4 shrink-0" />
                                <span>{{ __('ui.store_warranty_months_badge', ['months' => $product['warrantyMonths']]) }}</span>
                            </li>
                        @endif
                    </ul>
                </div>
            </div>

            {{-- Structured Product Specifications --}}
            @if (! empty($product['specs'] ?? []))
                <section class="mt-14 pt-10 border-t border-[var(--color-border)]" data-testid="product-specs-section">
                    <h2 class="mb-5 text-xl sm:text-2xl font-bold text-[var(--color-text)]">
                        {{ __('ui.specs_section_heading') }}
                    </h2>
                    <div class="overflow-x-auto rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)]">
                        <table class="w-full border-collapse text-sm">
                            <tbody class="divide-y divide-[var(--color-border)]">
                                @foreach ($product['specs'] as $spec)
                                    <tr>
                                        <th scope="row" class="w-1/3 min-w-[140px] bg-[var(--color-surface)]/70 p-4 text-start font-semibold text-[var(--color-text-muted)]">
                                            {{ $spec['label'] }}
                                        </th>
                                        <td class="p-4 text-[var(--color-text)] font-medium">
                                            {{ $spec['value'] }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            {{-- Customer Reviews & Ratings --}}
            <section id="product-reviews" class="mt-14 pt-10 border-t border-[var(--color-border)]" data-testid="product-reviews-section">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                    <div class="lg:col-span-7 space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="text-xl sm:text-2xl font-bold text-[var(--color-text)]">
                                    {{ __('ui.reviews_heading') }}
                                </h2>
                                @if ((int) ($product['reviewsCount'] ?? 0) > 0)
                                    <div class="mt-2 flex flex-wrap items-center gap-2.5 text-sm text-[var(--color-text-muted)]">
                                        <x-shop.rating-stars :rating="$product['reviewsAvg']" size="w-5 h-5" />
                                        <span dir="ltr" class="font-extrabold text-[var(--color-text)]">{{ number_format((float) $product['reviewsAvg'], 1) }} / 5</span>
                                        <span>({{ __('ui.review_count_label', ['count' => $product['reviewsCount']]) }})</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        @if (empty($reviews ?? []))
                            <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface)] p-6 text-sm text-[var(--color-text-muted)]">
                                {{ __('ui.reviews_empty_state') }}
                            </div>
                        @else
                            <div class="space-y-4">
                                @foreach ($reviews as $review)
                                    <article class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-5 space-y-3">
                                        <div class="flex flex-wrap items-start justify-between gap-2">
                                            <div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="font-bold text-[var(--color-text)]">{{ $review['authorName'] }}</span>
                                                    @if ($review['isVerifiedBuyer'])
                                                        <span class="inline-flex items-center gap-1 rounded-full border border-[var(--color-success-border)] bg-[var(--color-success-bg)] px-2.5 py-0.5 text-[11px] font-bold text-[var(--color-success)]">
                                                            <x-ui.material-icon name="verified_user" class="w-3.5 h-3.5" />
                                                            <span>{{ __('ui.review_verified_buyer') }}</span>
                                                        </span>
                                                    @endif
                                                </div>
                                                @if ($review['createdAt'])
                                                    <time class="text-xs text-[var(--color-text-muted)]" dir="ltr">{{ $review['createdAt'] }}</time>
                                                @endif
                                            </div>
                                            <x-shop.rating-stars :rating="$review['rating']" size="w-4 h-4" />
                                        </div>

                                        @if (! empty($review['title']))
                                            <h3 class="text-base font-bold text-[var(--color-text)]">{{ $review['title'] }}</h3>
                                        @endif

                                        <p class="text-sm leading-relaxed text-[var(--color-text)] whitespace-pre-line">{{ $review['body'] }}</p>

                                        @if (! empty($review['adminReply']))
                                            <div class="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-3.5 text-sm">
                                                <p class="mb-1 text-xs font-bold text-[var(--color-primary-text)]">{{ __('ui.review_admin_reply_label') }}</p>
                                                <p class="text-[var(--color-text)] whitespace-pre-line">{{ $review['adminReply'] }}</p>
                                            </div>
                                        @endif
                                    </article>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="lg:col-span-5 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 shadow-xs space-y-4">
                        <div class="flex items-center gap-2 text-[var(--color-primary-text)]">
                            <x-ui.material-icon name="rate_review" class="w-5 h-5 shrink-0" />
                            <h3 class="text-lg font-bold text-[var(--color-text)]">{{ __('ui.review_form_heading') }}</h3>
                        </div>
                        <p class="text-xs sm:text-sm text-[var(--color-text-muted)]">{{ __('ui.review_form_subtitle') }}</p>

                        @if (session('review_submitted'))
                            <div role="status" class="rounded-xl border border-[var(--color-success-border)] bg-[var(--color-success-bg)] px-4 py-3 text-sm font-semibold text-[var(--color-success)]">
                                {{ session('review_submitted') }}
                            </div>
                        @endif

                        @if ($errors->has('review') || $errors->has('author_name') || $errors->has('rating') || $errors->has('body') || $errors->has('title'))
                            <div role="alert" class="rounded-xl border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-4 py-3 text-sm font-semibold text-[var(--color-error)]">
                                {{ $errors->first('review') ?: ($errors->first('author_name') ?: ($errors->first('rating') ?: ($errors->first('body') ?: $errors->first('title')))) }}
                            </div>
                        @endif

                        <form
                            method="POST"
                            action="{{ url(($locale === 'en' ? '/en' : '').'/shop/'.$product['slug'].'/reviews') }}"
                            class="space-y-4"
                            data-testid="product-review-form"
                        >
                            @csrf
                            <x-honeypot />

                            <div>
                                <label for="review-author-name" class="mb-1.5 block text-sm font-semibold text-[var(--color-text)]">
                                    {{ __('ui.review_field_name') }}
                                </label>
                                <input
                                    type="text"
                                    id="review-author-name"
                                    name="author_name"
                                    value="{{ old('author_name', $prefillReviewAuthor ?? '') }}"
                                    required
                                    minlength="2"
                                    maxlength="100"
                                    class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2 text-sm text-[var(--color-text)]"
                                >
                            </div>

                            <div>
                                <label for="review-rating" class="mb-1.5 block text-sm font-semibold text-[var(--color-text)]">
                                    {{ __('ui.review_field_rating') }}
                                </label>
                                <select
                                    id="review-rating"
                                    name="rating"
                                    required
                                    class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2 text-sm text-[var(--color-text)]"
                                >
                                    @for ($star = 5; $star >= 1; $star--)
                                        <option value="{{ $star }}" @selected((int) old('rating', 5) === $star)>
                                            {{ __('ui.review_rating_option', ['stars' => $star]) }}
                                        </option>
                                    @endfor
                                </select>
                            </div>

                            <div>
                                <label for="review-title" class="mb-1.5 block text-sm font-semibold text-[var(--color-text)]">
                                    {{ __('ui.review_field_title') }} <span class="text-xs font-normal text-[var(--color-text-muted)]">({{ __('ui.optional_label') }})</span>
                                </label>
                                <input
                                    type="text"
                                    id="review-title"
                                    name="title"
                                    value="{{ old('title') }}"
                                    maxlength="120"
                                    class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2 text-sm text-[var(--color-text)]"
                                >
                            </div>

                            <div>
                                <label for="review-body" class="mb-1.5 block text-sm font-semibold text-[var(--color-text)]">
                                    {{ __('ui.review_field_body') }}
                                </label>
                                <textarea
                                    id="review-body"
                                    name="body"
                                    rows="4"
                                    required
                                    minlength="10"
                                    maxlength="1500"
                                    class="w-full rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)]"
                                >{{ old('body') }}</textarea>
                            </div>

                            <button
                                type="submit"
                                class="inline-flex w-full min-h-[44px] items-center justify-center gap-2 rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-5 py-2.5 text-sm font-bold text-white transition-colors cursor-pointer"
                            >
                                <x-ui.material-icon name="rate_review" class="w-4 h-4" />
                                <span>{{ __('ui.review_submit_btn') }}</span>
                            </button>
                        </form>
                    </div>
                </div>
            </section>

            {{-- Related Products --}}
            @if (! empty($relatedProducts ?? []))
                <div class="mt-14 pt-10 border-t border-[var(--color-border)]">
                    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-xl sm:text-2xl font-bold text-[var(--color-text)]">
                            {{ __('ui.store_related_products_heading') }}
                        </h2>
                        <a
                            href="{{ $categoryFilterUrl }}"
                            class="inline-flex items-center gap-1.5 text-sm font-semibold text-[var(--color-secondary-dark)] hover:text-[var(--color-primary)] transition-colors"
                        >
                            <span>{{ __('ui.store_back_to_shop') }}</span>
                            <x-ui.material-icon name="arrow_forward" class="w-4 h-4" />
                        </a>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                        @foreach ($relatedProducts as $related)
                            <x-shop.product-card :product="$related" :locale="$locale" :storefront="$storefront ?? []" heading-tag="h3" />
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
