{{-- Target path in repo: resources/views/shop/index.blade.php --}}
{{-- SKETCH — structure follows resources/views/services/index.blade.php:
     @extends('layouts.app') + @section('content'), CSS custom properties,
     logical Tailwind properties, <x-ui.material-icon>, __('ui.*') keys.
     $products is a list of Product::publicDto() arrays; $paginator is the
     LengthAwarePaginator (links rendered with $paginator->links()). --}}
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
            {{-- Filters: category chips + search + sort (GET, no JS needed). --}}
            <form method="GET" action="{{ url($locale === 'en' ? '/en/shop' : '/shop') }}" class="flex flex-wrap items-center gap-3 mb-8">
                <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('ui.store_search_placeholder') }}"
                    class="flex-1 min-w-52 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] px-4 py-2.5 text-[var(--color-text)]">
                <select name="sort" class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] px-3 py-2.5 text-[var(--color-text)]">
                    <option value="default" @selected($sort === 'default')>{{ __('ui.store_sort_default') }}</option>
                    <option value="price_asc" @selected($sort === 'price_asc')>{{ __('ui.store_sort_price_asc') }}</option>
                    <option value="price_desc" @selected($sort === 'price_desc')>{{ __('ui.store_sort_price_desc') }}</option>
                    <option value="newest" @selected($sort === 'newest')>{{ __('ui.store_sort_newest') }}</option>
                </select>
                <button type="submit" class="rounded-[var(--radius-card)] bg-[var(--color-primary)] px-5 py-2.5 font-semibold text-white">
                    {{ __('ui.store_search_button') }}
                </button>
            </form>

            <div class="flex flex-wrap gap-2 mb-8">
                <a href="{{ url($locale === 'en' ? '/en/shop' : '/shop') }}"
                    class="rounded-full border px-4 py-1.5 text-sm {{ $selectedCategory === null ? 'bg-[var(--color-primary)] text-white border-transparent' : 'border-[var(--color-border)] text-[var(--color-text)]' }}">
                    {{ __('ui.store_all_categories') }}
                </a>
                @foreach ($categories as $category)
                    <a href="{{ url(($locale === 'en' ? '/en/shop' : '/shop').'?category='.$category['slug']) }}"
                        class="rounded-full border px-4 py-1.5 text-sm {{ $selectedCategory === $category['slug'] ? 'bg-[var(--color-primary)] text-white border-transparent' : 'border-[var(--color-border)] text-[var(--color-text)]' }}">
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
                                    <img src="{{ $product['cover'] }}" alt="{{ $product['name'] }}" width="720" height="480" loading="lazy" decoding="async" class="w-full aspect-[16/10] object-cover bg-[var(--color-surface)]">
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
                                        <p class="text-xs font-semibold text-red-600">{{ __('ui.store_out_of_stock') }}</p>
                                    @endif
                                </div>
                                <div class="flex gap-2 pt-4 mt-4 border-t border-[var(--color-border)]">
                                    @if ($product['inStock'])
                                        <form method="POST" action="{{ url($locale === 'en' ? '/en/cart/add' : '/cart/add') }}" class="flex-1">
                                            @csrf
                                            <input type="hidden" name="product_id" value="{{ $product['id'] }}">
                                            {{-- The form posts only the product id + quantity. Never a price. --}}
                                            <button type="submit" class="w-full rounded-[var(--radius-card)] bg-[var(--color-primary)] px-4 py-2.5 font-semibold text-white">
                                                {{ __('ui.store_add_to_cart') }}
                                            </button>
                                        </form>
                                    @endif
                                    @if ($product['whatsappUrl'] !== '')
                                        <a href="{{ $product['whatsappUrl'] }}" target="_blank" rel="noopener"
                                            class="inline-flex items-center justify-center rounded-[var(--radius-card)] border border-[var(--color-border)] px-3 py-2.5 text-sm font-semibold text-[var(--color-text)]"
                                            aria-label="{{ __('ui.store_whatsapp_button') }}">
                                            <x-ui.material-icon name="chat" class="w-5 h-5" />
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-10">
                    {{ $paginator->links() }}
                </div>
            @endif
        </div>
    </section>
@endsection
