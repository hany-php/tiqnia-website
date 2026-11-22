{{-- Target path in repo: resources/views/shop/show.blade.php --}}
{{-- SKETCH — same layout conventions as services/show.blade.php.
     $product is a Product::publicDto() array; $productModel is the
     Eloquent model (for the gallery images). cost_price is never in $product. --}}
@extends('layouts.app', [
    'seo' => $seo ?? null,
    'title' => $product['name'].' | '.$shell->companyName,
    'description' => $product['description'] !== '' ? $product['description'] : __('ui.store_page_subtitle'),
])

@section('content')
    <section class="w-full py-12 md:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav class="text-sm text-[var(--color-text-muted)] mb-6">
                <a href="{{ url($locale === 'en' ? '/en' : '/') }}">{{ __('ui.breadcrumb_home') }}</a>
                <span class="mx-1">/</span>
                <a href="{{ url($locale === 'en' ? '/en/shop' : '/shop') }}">{{ __('ui.store_page_title') }}</a>
                <span class="mx-1">/</span>
                <span class="text-[var(--color-text)]">{{ $product['name'] }}</span>
            </nav>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-10">
                <div>
                    @if ($product['cover'] !== null)
                        <img src="{{ $product['cover'] }}" alt="{{ $product['name'] }}" width="1280" height="720"
                            class="w-full rounded-[var(--radius-card)] border border-[var(--color-border)] object-cover bg-[var(--color-surface)]">
                    @endif
                    {{-- TODO: gallery thumbnails from $productModel->getMedia('images') (skip the first = cover). --}}
                </div>

                <div>
                    <p class="text-sm text-[var(--color-text-muted)] mb-2">{{ $product['categoryName'] }}</p>
                    <h1 class="text-3xl sm:text-4xl font-bold text-[var(--color-text)] mb-4">{{ $product['name'] }}</h1>
                    <p class="text-3xl font-bold text-[var(--color-primary)] mb-2">{{ $product['formattedSalePrice'] }}</p>

                    @if ($product['inStock'])
                        <p class="text-sm text-[var(--color-text-muted)] mb-6">
                            {{ $product['lowStock'] ? __('ui.store_low_stock') : __('ui.store_in_stock') }}
                        </p>
                    @else
                        <p class="text-sm font-semibold text-red-600 mb-6">{{ __('ui.store_out_of_stock') }}</p>
                    @endif

                    @if ($product['description'] !== '')
                        <p class="text-base text-[var(--color-text)] leading-relaxed mb-8">{{ $product['description'] }}</p>
                    @endif

                    <div class="flex flex-col sm:flex-row gap-3">
                        @if ($product['inStock'])
                            <form method="POST" action="{{ url($locale === 'en' ? '/en/cart/add' : '/cart/add') }}" class="flex items-center gap-3">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product['id'] }}">
                                {{-- The form posts only the product id + quantity. Never a price. --}}
                                <label class="sr-only" for="quantity">{{ __('ui.store_quantity') }}</label>
                                <input type="number" id="quantity" name="quantity" value="1" min="1" max="99"
                                    class="w-20 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] px-3 py-2.5 text-center text-[var(--color-text)]">
                                <button type="submit" class="rounded-[var(--radius-card)] bg-[var(--color-primary)] px-6 py-2.5 font-semibold text-white">
                                    {{ __('ui.store_add_to_cart') }}
                                </button>
                            </form>
                        @endif

                        @if ($product['whatsappUrl'] !== '')
                            <a href="{{ $product['whatsappUrl'] }}" target="_blank" rel="noopener"
                                class="inline-flex items-center justify-center gap-2 rounded-[var(--radius-card)] bg-[#25D366] px-6 py-2.5 font-semibold text-white">
                                <x-ui.material-icon name="chat" class="w-5 h-5" />
                                {{ __('ui.store_whatsapp_button') }}
                            </a>
                        @endif
                    </div>
                    <p class="text-xs text-[var(--color-text-muted)] mt-3">{{ __('ui.store_whatsapp_hint') }}</p>
                </div>
            </div>
        </div>
    </section>
@endsection
