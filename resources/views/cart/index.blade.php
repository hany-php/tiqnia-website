{{-- Target path in repo: resources/views/cart/index.blade.php --}}
{{-- SKETCH — same layout conventions as the other public pages.
     $lines: priced cart lines from CartController (unit price + line total
     already recomputed from the database). --}}
@extends('layouts.app', [
    'seo' => $seo ?? null,
    'title' => __('ui.store_cart_title').' | '.$shell->companyName,
    'description' => __('ui.store_cart_subtitle'),
])

@section('content')
    <section class="w-full py-12 md:py-16">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-bold text-[var(--color-text)] mb-8">{{ __('ui.store_cart_title') }}</h1>

            @if ($lines === [])
                <p class="text-[var(--color-text-muted)] py-8">{{ __('ui.store_cart_empty') }}</p>
                <a href="{{ url($locale === 'en' ? '/en/shop' : '/shop') }}" class="inline-block rounded-[var(--radius-card)] bg-[var(--color-primary)] px-6 py-2.5 font-semibold text-white">
                    {{ __('ui.store_continue_shopping') }}
                </a>
            @else
                <div class="space-y-4">
                    @foreach ($lines as $line)
                        <article class="flex gap-4 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-4">
                            @if ($line['cover'] !== null)
                                <a href="{{ $line['url'] }}">
                                    <img src="{{ $line['cover'] }}" alt="{{ $line['name'] }}" width="400" height="300" loading="lazy" class="w-24 h-20 object-cover rounded-[var(--radius-card)] bg-[var(--color-surface)]">
                                </a>
                            @endif
                            <div class="flex-1">
                                <h2 class="font-bold text-[var(--color-text)]">
                                    <a href="{{ $line['url'] }}">{{ $line['name'] }}</a>
                                </h2>
                                <p class="text-sm text-[var(--color-text-muted)]">{{ $line['formattedUnitPrice'] }}</p>
                                @if (! $line['inStock'])
                                    <p class="text-xs font-semibold text-red-600">{{ __('ui.store_cart_out_of_stock') }}</p>
                                @endif
                                <div class="flex items-center gap-3 mt-2">
                                    <form method="POST" action="{{ url($locale === 'en' ? '/en/cart/update' : '/cart/update') }}" class="flex items-center gap-2">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $line['product']->id }}">
                                        <label class="sr-only" for="qty-{{ $line['product']->id }}">{{ __('ui.store_quantity') }}</label>
                                        <input type="number" id="qty-{{ $line['product']->id }}" name="quantity" value="{{ $line['quantity'] }}" min="0" max="99"
                                            class="w-20 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] px-2 py-1.5 text-center text-[var(--color-text)]">
                                        <button type="submit" class="text-sm font-semibold text-[var(--color-primary)]">{{ __('ui.store_update') }}</button>
                                    </form>
                                    <form method="POST" action="{{ url($locale === 'en' ? '/en/cart/remove' : '/cart/remove') }}">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $line['product']->id }}">
                                        <button type="submit" class="text-sm font-semibold text-red-600">{{ __('ui.store_remove') }}</button>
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
                    <a href="{{ url($locale === 'en' ? '/en/checkout' : '/checkout') }}" class="flex-1 text-center rounded-[var(--radius-card)] bg-[var(--color-primary)] px-6 py-3 font-semibold text-white">
                        {{ __('ui.store_go_to_checkout') }}
                    </a>
                    @if (! empty($whatsappUrl ?? ''))
                        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2 rounded-[var(--radius-card)] bg-[#25D366] px-6 py-3 font-semibold text-white">
                            <x-ui.material-icon name="chat" class="w-5 h-5" />
                            {{ __('ui.store_whatsapp_button') }}
                        </a>
                    @endif
                </div>
                {{-- TODO (controller): CartController@index must pass $whatsappUrl
                     (WhatsAppLinkBuilder::build() with ui.store_whatsapp_cart_message).
                     It is intentionally optional here (empty() check) so the page
                     still renders if the number is not configured. --}}
            @endif
        </div>
    </section>
@endsection
