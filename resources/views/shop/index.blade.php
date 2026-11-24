@extends('layouts.app', [
    'seo' => $seo ?? null,
    'title' => __('ui.store_page_title').' | '.$shell->companyName,
    'description' => __('ui.store_page_subtitle'),
])

@section('content')
    <section class="w-full py-12 md:py-16 border-b border-[var(--color-border)] bg-[var(--color-surface-card)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold text-[var(--color-text)] mb-4">
                {{ __('ui.store_page_title') }}
            </h1>
            <p class="max-w-3xl mx-auto text-base sm:text-lg text-[var(--color-text-muted)] leading-relaxed">
                {{ __('ui.store_page_subtitle') }}
            </p>
        </div>
    </section>

    <section class="w-full py-12 md:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <search class="block mb-8">
                <form method="GET" action="{{ url($locale === 'en' ? '/en/shop' : '/shop') }}" class="flex flex-wrap items-center gap-3">
                    @if ($selectedCategory !== null)
                        <input type="hidden" name="category" value="{{ $selectedCategory }}">
                    @endif
                    <label for="shop-search" class="sr-only">{{ __('ui.store_search_label') }}</label>
                    <input
                        type="search"
                        id="shop-search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="{{ __('ui.store_search_placeholder') }}"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        enterkeyhint="search"
                        class="flex-1 min-w-52 min-h-[48px] rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] px-4 py-2.5 text-[var(--color-text)]"
                    >
                    <label for="shop-sort" class="sr-only">{{ __('ui.store_sort_label') }}</label>
                    <select
                        id="shop-sort"
                        name="sort"
                        class="min-h-[48px] rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] px-3 py-2.5 text-[var(--color-text)]"
                    >
                        <option value="default" @selected($sort === 'default')>{{ __('ui.store_sort_default') }}</option>
                        <option value="price_asc" @selected($sort === 'price_asc')>{{ __('ui.store_sort_price_asc') }}</option>
                        <option value="price_desc" @selected($sort === 'price_desc')>{{ __('ui.store_sort_price_desc') }}</option>
                        <option value="newest" @selected($sort === 'newest')>{{ __('ui.store_sort_newest') }}</option>
                    </select>
                    <button
                        type="submit"
                        class="min-h-[48px] rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-5 py-2.5 font-semibold text-white transition-colors"
                    >
                        {{ __('ui.store_search_button') }}
                    </button>
                </form>
            </search>

            <div class="flex flex-wrap gap-2 mb-8">
                @php
                    $shopBase = $locale === 'en' ? '/en/shop' : '/shop';
                    $sharedParams = array_filter([
                        'q' => $search !== '' ? $search : null,
                        'sort' => $sort !== 'default' ? $sort : null,
                    ]);
                    $allUrl = $sharedParams !== [] ? url($shopBase).'?'.http_build_query($sharedParams) : url($shopBase);
                @endphp
                <a
                    href="{{ $allUrl }}"
                    class="inline-flex items-center min-h-[40px] rounded-full border px-4 py-1.5 text-sm font-medium transition-colors {{ $selectedCategory === null ? 'bg-[var(--color-primary)] text-white border-transparent' : 'border-[var(--color-border)] text-[var(--color-text)] hover:border-[var(--color-primary)]' }}"
                >
                    {{ __('ui.store_all_categories') }}
                </a>
                @foreach ($categories as $category)
                    @php
                        $catParams = array_merge($sharedParams, ['category' => $category['slug']]);
                    @endphp
                    <a
                        href="{{ url($shopBase).'?'.http_build_query($catParams) }}"
                        class="inline-flex items-center min-h-[40px] rounded-full border px-4 py-1.5 text-sm font-medium transition-colors {{ $selectedCategory === $category['slug'] ? 'bg-[var(--color-primary)] text-white border-transparent' : 'border-[var(--color-border)] text-[var(--color-text)] hover:border-[var(--color-primary)]' }}"
                    >
                        {{ $category['name'] }}
                    </a>
                @endforeach
            </div>

            @if ($products === [])
                <p class="text-center text-[var(--color-text-muted)] py-12">{{ __('ui.store_no_products') }}</p>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                    @foreach ($products as $product)
                        <article class="tiqnia-card flex flex-col justify-between overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] shadow-xs">
                            @if ($product['cover'] !== null)
                                <a href="{{ $product['url'] }}">
                                    <img
                                        src="{{ $product['cover'] }}"
                                        alt="{{ $product['name'] }}"
                                        width="720"
                                        height="480"
                                        loading="lazy"
                                        decoding="async"
                                        class="w-full aspect-[16/10] object-cover bg-[var(--color-surface)]"
                                    >
                                </a>
                            @endif
                            <div class="flex flex-1 flex-col justify-between p-5">
                                <div>
                                    <p class="text-xs text-[var(--color-text-muted)] mb-1">{{ $product['categoryName'] }}</p>
                                    <h2 class="text-lg font-bold text-[var(--color-text)] mb-2">
                                        <a href="{{ $product['url'] }}" class="hover:text-[var(--color-primary)]">{{ $product['name'] }}</a>
                                    </h2>
                                    <p class="text-xl font-bold text-[var(--color-primary)] mb-1">{{ $product['formattedSalePrice'] }}</p>
                                    @if ($product['inStock'])
                                        <p class="text-xs text-[var(--color-text-muted)]">
                                            {{ $product['lowStock'] ? __('ui.store_low_stock') : __('ui.store_in_stock') }}
                                        </p>
                                    @else
                                        <p class="text-xs font-semibold text-[var(--color-error)]">{{ __('ui.store_out_of_stock') }}</p>
                                    @endif
                                </div>
                                <div class="flex gap-2 pt-4 mt-4 border-t border-[var(--color-border)]">
                                    @if ($product['inStock'])
                                        <form method="POST" action="{{ url($locale === 'en' ? '/en/cart/add' : '/cart/add') }}" class="flex-1">
                                            @csrf
                                            <input type="hidden" name="product_id" value="{{ $product['id'] }}">
                                            <button
                                                type="submit"
                                                class="w-full min-h-[44px] rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-4 py-2.5 text-sm font-semibold text-white transition-colors"
                                            >
                                                {{ __('ui.store_add_to_cart') }}
                                            </button>
                                        </form>
                                    @endif
                                    @if ($product['whatsappUrl'] !== '')
                                        <a
                                            href="{{ $product['whatsappUrl'] }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center justify-center min-h-[44px] min-w-[44px] rounded-[var(--radius-card)] bg-[var(--color-whatsapp)] hover:bg-[var(--color-whatsapp-hover)] px-3 py-2.5 text-sm font-semibold text-white transition-colors"
                                            aria-label="{{ __('ui.store_whatsapp_button') }}: {{ $product['name'] }}"
                                        >
                                            <x-ui.whatsapp-icon class="w-5 h-5" />
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-10">
                    {{ $paginator->links('components.ui.pagination') }}
                </div>
            @endif
        </div>
    </section>
@endsection
