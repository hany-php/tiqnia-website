{{-- Target path in repo: resources/views/checkout/show.blade.php --}}
{{-- SKETCH — same conventions as resources/views/contact/show.blade.php
     (form fields, error display, honeypot fields, Turnstile widget).
     The form posts NO prices: only name/phone/fulfilment/address/notes. --}}
@extends('layouts.app', [
    'seo' => $seo ?? null,
    'title' => __('ui.store_checkout_title').' | '.$shell->companyName,
    'description' => __('ui.store_checkout_subtitle'),
])

@section('content')
    <section class="w-full py-12 md:py-16">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-bold text-[var(--color-text)] mb-8">{{ __('ui.store_checkout_title') }}</h1>

            <div class="grid grid-cols-1 lg:grid-cols-5 gap-8">
                <div class="lg:col-span-3">
                    <form method="POST" action="{{ url($locale === 'en' ? '/en/checkout' : '/checkout') }}" class="space-y-5">
                        @csrf
                        {{-- TODO: honeypot fields — copy the exact field rendering from
                             resources/views/contact/show.blade.php (Spatie honeypot:
                             company_website + valid_from, 3s minimum fill time). --}}

                        <div>
                            <label for="name" class="block font-semibold text-[var(--color-text)] mb-1">{{ __('ui.store_checkout_name') }} *</label>
                            <input type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="120"
                                class="w-full rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] px-4 py-2.5 text-[var(--color-text)]">
                            @error('name')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="phone" class="block font-semibold text-[var(--color-text)] mb-1">{{ __('ui.store_checkout_phone') }} *</label>
                            <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" required maxlength="30" dir="ltr"
                                class="w-full rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] px-4 py-2.5 text-[var(--color-text)]">
                            @error('phone')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>

                        <fieldset>
                            <legend class="font-semibold text-[var(--color-text)] mb-2">{{ __('ui.store_checkout_fulfilment') }} *</legend>
                            <label class="flex items-center gap-2 py-1">
                                <input type="radio" name="fulfilment" value="pickup" @checked(old('fulfilment', 'pickup') === 'pickup')>
                                {{ __('ui.fulfilment_pickup') }}
                            </label>
                            <label class="flex items-center gap-2 py-1">
                                <input type="radio" name="fulfilment" value="tahta_delivery" @checked(old('fulfilment') === 'tahta_delivery')>
                                {{ __('ui.fulfilment_tahta_delivery') }}
                                @if ($deliveryFee > 0)
                                    ({{ $formattedDeliveryFee }})
                                @else
                                    ({{ __('ui.store_delivery_free') }})
                                @endif
                            </label>
                            @error('fulfilment')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </fieldset>

                        <div>
                            <label for="delivery_address" class="block font-semibold text-[var(--color-text)] mb-1">{{ __('ui.store_checkout_address') }}</label>
                            <textarea id="delivery_address" name="delivery_address" rows="2" maxlength="300"
                                class="w-full rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] px-4 py-2.5 text-[var(--color-text)]">{{ old('delivery_address') }}</textarea>
                            <p class="text-xs text-[var(--color-text-muted)] mt-1">{{ __('ui.store_checkout_address_hint') }}</p>
                            @error('delivery_address')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="notes" class="block font-semibold text-[var(--color-text)] mb-1">{{ __('ui.store_checkout_notes') }}</label>
                            <textarea id="notes" name="notes" rows="3" maxlength="500"
                                class="w-full rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] px-4 py-2.5 text-[var(--color-text)]">{{ old('notes') }}</textarea>
                        </div>

                        <label class="flex items-start gap-2 text-sm text-[var(--color-text)]">
                            <input type="checkbox" name="consent" value="1" @checked(old('consent'))>
                            {{ __('ui.store_checkout_consent') }}
                        </label>
                        @error('consent')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror

                        {{-- TODO: Turnstile widget — copy from contact/show.blade.php, using $turnstileSiteKey. --}}

                        <button type="submit" class="w-full rounded-[var(--radius-card)] bg-[var(--color-primary)] px-6 py-3 font-semibold text-white">
                            {{ __('ui.store_place_order') }}
                        </button>
                        <p class="text-xs text-[var(--color-text-muted)] text-center">{{ __('ui.store_checkout_cod_note') }}</p>
                    </form>
                </div>

                <aside class="lg:col-span-2">
                    <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-5">
                        <h2 class="font-bold text-[var(--color-text)] mb-4">{{ __('ui.store_order_summary') }}</h2>
                        @foreach ($lines as $line)
                            <p class="flex justify-between text-sm text-[var(--color-text)] py-1">
                                <span>{{ $line['product']->getTranslation('name', $locale, true) }} × {{ $line['quantity'] }}</span>
                                <span>{{ \App\Support\Money::format($line['lineTotal'], $locale) }}</span>
                            </p>
                        @endforeach
                        <p class="flex justify-between border-t border-[var(--color-border)] pt-3 mt-3 font-bold text-[var(--color-text)]">
                            <span>{{ __('ui.store_subtotal') }}</span>
                            <span>{{ $formattedSubtotal }}</span>
                        </p>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection
