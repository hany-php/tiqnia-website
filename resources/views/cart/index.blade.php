@extends('layouts.app', [
    'seo' => $seo ?? null,
    'title' => __('ui.store_cart_title').' | '.$shell->companyName,
    'description' => __('ui.store_cart_subtitle'),
])

@section('content')
    <section class="w-full py-12 md:py-16">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-bold text-[var(--color-text)] mb-8">{{ __('ui.store_cart_title') }}</h1>

            @if (session('cart_success'))
                <div
                    role="status"
                    aria-live="polite"
                    class="mb-6 rounded-xl border border-[var(--color-success-border)] bg-[var(--color-success-bg)] px-4 py-3.5 text-sm font-semibold text-[var(--color-success)]"
                >
                    {{ session('cart_success') }}
                </div>
            @endif

            @if ($errors->has('cart'))
                <div
                    role="alert"
                    class="mb-6 rounded-xl border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-4 py-3.5 text-sm font-semibold text-[var(--color-error)]"
                >
                    {{ $errors->first('cart') }}
                </div>
            @endif

            @if ($lines === [])
                <p class="text-[var(--color-text-muted)] py-8">{{ __('ui.store_cart_empty') }}</p>
                <a
                    href="{{ url($locale === 'en' ? '/en/shop' : '/shop') }}"
                    class="inline-flex items-center justify-center min-h-[48px] rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-6 py-2.5 font-semibold text-white transition-colors"
                >
                    {{ __('ui.store_continue_shopping') }}
                </a>
            @else
                <div class="space-y-4">
                    @foreach ($lines as $line)
                        <article class="flex flex-wrap sm:flex-nowrap gap-4 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-4">
                            @if ($line['cover'] !== null)
                                <a href="{{ $line['url'] }}" class="shrink-0">
                                    <img
                                        src="{{ $line['cover'] }}"
                                        alt="{{ $line['name'] }}"
                                        width="400"
                                        height="300"
                                        loading="lazy"
                                        decoding="async"
                                        class="w-24 h-20 object-cover rounded-[var(--radius-card)] bg-[var(--color-surface)]"
                                    >
                                </a>
                            @endif
                            <div class="flex-1 min-w-0">
                                <h2 class="font-bold text-[var(--color-text)]">
                                    <a href="{{ $line['url'] }}" class="hover:text-[var(--color-primary)]">{{ $line['name'] }}</a>
                                </h2>
                                <p class="text-sm text-[var(--color-text-muted)]">{{ $line['formattedUnitPrice'] }}</p>
                                @if (! $line['inStock'])
                                    <p class="text-xs font-semibold text-[var(--color-error)]">{{ __('ui.store_cart_out_of_stock') }}</p>
                                @endif
                                <div class="flex flex-wrap items-center gap-3 mt-2">
                                    <form method="POST" action="{{ url($locale === 'en' ? '/en/cart/update' : '/cart/update') }}" class="flex items-center gap-2">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $line['product']->id }}">
                                        <label class="sr-only" for="qty-{{ $line['product']->id }}">{{ __('ui.store_quantity') }}</label>
                                        <input
                                            type="number"
                                            id="qty-{{ $line['product']->id }}"
                                            name="quantity"
                                            value="{{ $line['quantity'] }}"
                                            min="0"
                                            max="99"
                                            class="w-20 min-h-[44px] rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] px-2 py-1.5 text-center text-[var(--color-text)]"
                                        >
                                        <button type="submit" class="min-h-[44px] px-2 text-sm font-semibold text-[var(--color-primary)] hover:underline">
                                            {{ __('ui.store_update') }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ url($locale === 'en' ? '/en/cart/remove' : '/cart/remove') }}">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $line['product']->id }}">
                                        <button type="submit" class="min-h-[44px] px-2 text-sm font-semibold text-[var(--color-error)] hover:underline">
                                            {{ __('ui.store_remove') }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <p class="font-bold text-[var(--color-text)] whitespace-nowrap">{{ $line['formattedLineTotal'] }}</p>
                        </article>
                    @endforeach
                </div>

                <div class="flex items-center justify-between border-t border-[var(--color-border)] mt-8 pt-6">
                    <span class="text-lg font-bold text-[var(--color-text)]">{{ __('ui.store_subtotal') }}</span>
                    <span class="text-xl font-bold text-[var(--color-primary)]">{{ $formattedSubtotal }}</span>
                </div>

                <div class="flex flex-col sm:flex-row gap-3 mt-6">
                    <a
                        href="{{ url($locale === 'en' ? '/en/checkout' : '/checkout') }}"
                        class="flex-1 inline-flex items-center justify-center min-h-[48px] text-center rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-6 py-3 font-semibold text-white transition-colors"
                    >
                        {{ __('ui.store_go_to_checkout') }}
                    </a>
                    @if (! empty($whatsappUrl ?? ''))
                        <a
                            href="{{ $whatsappUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center justify-center gap-2 min-h-[48px] rounded-[var(--radius-card)] bg-[var(--color-whatsapp)] hover:bg-[var(--color-whatsapp-hover)] px-6 py-3 font-semibold text-white transition-colors"
                        >
                            <x-ui.whatsapp-icon class="w-5 h-5" />
                            <span>{{ __('ui.store_whatsapp_button') }}</span>
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </section>
@endsection
