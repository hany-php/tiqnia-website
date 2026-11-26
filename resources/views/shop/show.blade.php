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
                {{-- Product Visual / Placeholder + Gallery --}}
                <div>
                    <x-shop.product-visual :product="$product" variant="hero" :placeholder-style="$placeholderStyle" />

                    @if (! empty($gallery ?? []))
                        <div class="grid grid-cols-3 sm:grid-cols-4 gap-3 mt-4" aria-label="{{ __('ui.store_gallery_heading') }}">
                            @foreach ($gallery as $index => $image)
                                <a
                                    href="{{ $image['full'] }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="block overflow-hidden rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] hover:border-[var(--color-primary)] transition-colors"
                                >
                                    <img
                                        src="{{ $image['thumb'] }}"
                                        alt="{{ $product['name'] }} ({{ $index + 2 }})"
                                        width="400"
                                        height="300"
                                        loading="lazy"
                                        decoding="async"
                                        class="w-full aspect-[4/3] object-cover"
                                    >
                                </a>
                            @endforeach
                        </div>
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

                    @if ($sku !== null)
                        <p class="mb-5 flex flex-wrap items-center gap-2 text-xs sm:text-sm text-[var(--color-text-muted)]">
                            <span class="font-semibold">{{ __('ui.store_sku_label') }}:</span>
                            <code dir="ltr" class="rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-2.5 py-0.5 font-mono text-xs text-[var(--color-text)]">
                                {{ $sku }}
                            </code>
                        </p>
                    @endif

                    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4">
                        <div>
                            @if ($hasPrice)
                                <p class="tiqnia-price-text text-3xl font-extrabold">{{ $product['formattedSalePrice'] }}</p>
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

                    @if ($product['description'] !== '')
                        <p class="text-base text-[var(--color-text)] leading-relaxed mb-7">{{ $product['description'] }}</p>
                    @endif

                    <div class="flex flex-col sm:flex-row gap-3">
                        @if ($canAddToCart)
                            <form method="POST" action="{{ url($locale === 'en' ? '/en/cart/add' : '/cart/add') }}" class="flex items-center gap-3 flex-1">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product['id'] }}">
                                <label class="sr-only" for="quantity">{{ __('ui.store_quantity') }}</label>
                                <input
                                    type="number"
                                    id="quantity"
                                    name="quantity"
                                    value="1"
                                    min="1"
                                    max="{{ min(99, max(1, $product['stockQuantity'])) }}"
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
                    </ul>
                </div>
            </div>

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
