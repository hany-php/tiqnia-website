@extends('layouts.app', [
    'seo' => $seo ?? null,
    'title' => $product['name'].' | '.$shell->companyName,
    'description' => $product['description'] !== '' ? $product['description'] : __('ui.store_page_subtitle'),
])

@section('content')
    <section class="w-full py-12 md:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav aria-label="Breadcrumb" class="text-sm text-[var(--color-text-muted)] mb-6">
                <a href="{{ url($locale === 'en' ? '/en' : '/') }}" class="hover:text-[var(--color-primary)]">{{ __('ui.breadcrumb_home') }}</a>
                <span class="mx-1" aria-hidden="true">/</span>
                <a href="{{ url($locale === 'en' ? '/en/shop' : '/shop') }}" class="hover:text-[var(--color-primary)]">{{ __('ui.store_page_title') }}</a>
                <span class="mx-1" aria-hidden="true">/</span>
                <span class="text-[var(--color-text)]" aria-current="page">{{ $product['name'] }}</span>
            </nav>

            @if ($errors->has('cart'))
                <div
                    role="alert"
                    class="mb-6 rounded-xl border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-4 py-3.5 text-sm font-semibold text-[var(--color-error)]"
                >
                    {{ $errors->first('cart') }}
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-10">
                <div>
                    @if ($product['cover'] !== null)
                        <img
                            src="{{ $product['cover'] }}"
                            alt="{{ $product['name'] }}"
                            width="1280"
                            height="720"
                            fetchpriority="high"
                            decoding="async"
                            class="w-full rounded-[var(--radius-card)] border border-[var(--color-border)] object-cover bg-[var(--color-surface)]"
                        >
                    @endif

                    @if (! empty($gallery ?? []))
                        <div class="grid grid-cols-3 sm:grid-cols-4 gap-3 mt-4" aria-label="{{ __('ui.store_gallery_heading') }}">
                            @foreach ($gallery as $index => $image)
                                <a
                                    href="{{ $image['full'] }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="block overflow-hidden rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)]"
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

                <div>
                    <p class="text-sm text-[var(--color-text-muted)] mb-2">{{ $product['categoryName'] }}</p>
                    <h1 class="text-3xl sm:text-4xl font-bold text-[var(--color-text)] mb-4">{{ $product['name'] }}</h1>
                    <p class="text-3xl font-bold text-[var(--color-primary)] mb-2">{{ $product['formattedSalePrice'] }}</p>

                    @if ($product['inStock'])
                        <p class="text-sm text-[var(--color-text-muted)] mb-6">
                            {{ $product['lowStock'] ? __('ui.store_low_stock') : __('ui.store_in_stock') }}
                        </p>
                    @else
                        <p class="text-sm font-semibold text-[var(--color-error)] mb-6">{{ __('ui.store_out_of_stock') }}</p>
                    @endif

                    @if ($product['description'] !== '')
                        <p class="text-base text-[var(--color-text)] leading-relaxed mb-8">{{ $product['description'] }}</p>
                    @endif

                    <div class="flex flex-col sm:flex-row gap-3">
                        @if ($product['inStock'])
                            <form method="POST" action="{{ url($locale === 'en' ? '/en/cart/add' : '/cart/add') }}" class="flex items-center gap-3">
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
                                    class="w-20 min-h-[48px] rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] px-3 py-2.5 text-center text-[var(--color-text)]"
                                >
                                <button
                                    type="submit"
                                    class="min-h-[48px] rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-6 py-2.5 font-semibold text-white transition-colors"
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
                                class="inline-flex items-center justify-center gap-2 min-h-[48px] rounded-[var(--radius-card)] bg-[var(--color-whatsapp)] hover:bg-[var(--color-whatsapp-hover)] px-6 py-2.5 font-semibold text-white transition-colors"
                            >
                                <x-ui.whatsapp-icon class="w-5 h-5" />
                                <span>{{ __('ui.store_whatsapp_button') }}</span>
                            </a>
                        @endif
                    </div>
                    <p class="text-xs text-[var(--color-text-muted)] mt-3">{{ __('ui.store_whatsapp_hint') }}</p>
                </div>
            </div>
        </div>
    </section>
@endsection
