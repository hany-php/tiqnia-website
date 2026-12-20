@extends('layouts.app', [
    'seo' => $seo ?? null,
    'title' => __('ui.warranty_page_title').' | '.$shell->companyName,
    'description' => __('ui.warranty_page_subtitle'),
])

@section('content')
    @php
        $warrantyAction = url($locale === 'en' ? '/en/warranty' : '/warranty');
    @endphp

    <section class="w-full py-10 md:py-16">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-sm text-[var(--color-text-muted)]">
                <a href="{{ url($locale === 'en' ? '/en' : '/') }}" class="hover:text-[var(--color-primary-text)]">{{ __('ui.breadcrumb_home') }}</a>
                <span aria-hidden="true">/</span>
                <span class="text-[var(--color-text)] font-medium" aria-current="page">{{ __('ui.warranty_page_title') }}</span>
            </nav>

            <div class="space-y-2">
                <div class="inline-flex items-center gap-2 rounded-full border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-1 text-xs font-bold text-[var(--color-primary-text)]">
                    <x-ui.material-icon name="verified_user" class="w-4 h-4" />
                    <span>{{ __('ui.warranty_privacy_badge') }}</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[var(--color-text)]">{{ __('ui.warranty_page_title') }}</h1>
                <p class="text-sm sm:text-base text-[var(--color-text-muted)]">{{ __('ui.warranty_page_subtitle') }}</p>
            </div>

            @if ($errors->any())
                <div role="alert" class="rounded-xl border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-4 py-3 text-sm font-semibold text-[var(--color-error)]">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Lookup by Serial Number --}}
                <form
                    method="POST"
                    action="{{ $warrantyAction }}"
                    data-testid="warranty-serial-form"
                    class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 shadow-xs space-y-4"
                >
                    @csrf
                    <x-honeypot />
                    <input type="hidden" name="mode" value="serial">

                    <h2 class="text-lg font-bold text-[var(--color-text)]">{{ __('ui.warranty_by_serial_heading') }}</h2>
                    <p class="text-xs text-[var(--color-text-muted)]">{{ __('ui.warranty_by_serial_hint') }}</p>

                    <div>
                        <label for="warranty-serial-number" class="mb-1.5 block text-sm font-semibold text-[var(--color-text)]">
                            {{ __('ui.warranty_field_serial') }}
                        </label>
                        <input
                            type="text"
                            id="warranty-serial-number"
                            name="serial_number"
                            value="{{ old('serial_number') }}"
                            required
                            maxlength="100"
                            dir="ltr"
                            placeholder="SN-2026-XXXXXX"
                            class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2 font-mono text-sm uppercase text-[var(--color-text)]"
                        >
                    </div>

                    <button
                        type="submit"
                        class="inline-flex w-full min-h-[44px] items-center justify-center gap-2 rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-5 py-2.5 text-sm font-bold text-white cursor-pointer"
                    >
                        <x-ui.material-icon name="search" class="w-4 h-4" />
                        <span>{{ __('ui.warranty_submit_btn') }}</span>
                    </button>
                </form>

                {{-- Lookup by Order Reference + Phone --}}
                <form
                    method="POST"
                    action="{{ $warrantyAction }}"
                    data-testid="warranty-order-form"
                    class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 shadow-xs space-y-4"
                >
                    @csrf
                    <x-honeypot />
                    <input type="hidden" name="mode" value="order">

                    <h2 class="text-lg font-bold text-[var(--color-text)]">{{ __('ui.warranty_by_order_heading') }}</h2>
                    <p class="text-xs text-[var(--color-text-muted)]">{{ __('ui.warranty_by_order_hint') }}</p>

                    <div>
                        <label for="warranty-order-ref" class="mb-1.5 block text-sm font-semibold text-[var(--color-text)]">
                            {{ __('ui.warranty_field_reference') }}
                        </label>
                        <input
                            type="text"
                            id="warranty-order-ref"
                            name="reference"
                            value="{{ old('reference') }}"
                            required
                            maxlength="9"
                            dir="ltr"
                            placeholder="TQ-AB12CD"
                            class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2 font-mono text-sm uppercase text-[var(--color-text)]"
                        >
                    </div>

                    <div>
                        <label for="warranty-phone" class="mb-1.5 block text-sm font-semibold text-[var(--color-text)]">
                            {{ __('ui.warranty_field_phone') }}
                        </label>
                        <input
                            type="tel"
                            id="warranty-phone"
                            name="phone"
                            value="{{ old('phone') }}"
                            required
                            maxlength="25"
                            dir="ltr"
                            placeholder="010xxxxxxxx"
                            class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2 text-sm text-[var(--color-text)]"
                        >
                    </div>

                    <button
                        type="submit"
                        class="inline-flex w-full min-h-[44px] items-center justify-center gap-2 rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-5 py-2.5 text-sm font-bold text-white cursor-pointer"
                    >
                        <x-ui.material-icon name="verified_user" class="w-4 h-4" />
                        <span>{{ __('ui.warranty_submit_btn') }}</span>
                    </button>
                </form>
            </div>

            @if (! empty($searched))
                <section data-testid="warranty-results" class="space-y-4">
                    <h2 class="text-xl font-bold text-[var(--color-text)]">{{ __('ui.warranty_results_heading') }}</h2>

                    @if (empty($results))
                        <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface)] p-6 text-sm text-[var(--color-text-muted)]">
                            {{ __('ui.warranty_no_results') }}
                        </div>
                    @else
                        <div class="space-y-4">
                            @foreach ($results as $entry)
                                <article class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-5 shadow-xs space-y-3">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <h3 class="text-base sm:text-lg font-bold text-[var(--color-text)]">{{ $entry['productName'] }}</h3>
                                            <p class="mt-1 text-xs text-[var(--color-text-muted)]">
                                                {{ __('ui.warranty_result_reference') }}:
                                                <code dir="ltr" class="font-mono font-bold text-[var(--color-text)]">{{ $entry['maskedReference'] }}</code>
                                            </p>
                                        </div>

                                        @if ($entry['isActive'])
                                            <span class="inline-flex items-center gap-1 rounded-full border border-[var(--color-success-border)] bg-[var(--color-success-bg)] px-3 py-1 text-xs font-bold text-[var(--color-success)]">
                                                <x-ui.material-icon name="verified_user" class="w-3.5 h-3.5" />
                                                <span>{{ __('ui.warranty_status_active') }}</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-full border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-3 py-1 text-xs font-bold text-[var(--color-error)]">
                                                <span>{{ __('ui.warranty_status_expired') }}</span>
                                            </span>
                                        @endif
                                    </div>

                                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 border-t border-[var(--color-border)] pt-3 text-sm">
                                        <div class="flex items-baseline gap-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2">
                                            <dt class="text-[var(--color-text-muted)] shrink-0">{{ __('ui.warranty_field_serial') }}:</dt>
                                            <dd class="font-mono font-bold text-[var(--color-text)]"><span dir="ltr" class="inline-block">{{ $entry['serialNumber'] }}</span></dd>
                                        </div>
                                        <div class="flex items-baseline gap-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2">
                                            <dt class="text-[var(--color-text-muted)] shrink-0">{{ __('ui.warranty_result_start') }}:</dt>
                                            <dd class="font-bold text-[var(--color-text)]"><span dir="ltr" class="inline-block">{{ $entry['startsAt'] }}</span></dd>
                                        </div>
                                        <div class="flex items-baseline gap-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2">
                                            <dt class="text-[var(--color-text-muted)] shrink-0">{{ __('ui.warranty_result_end') }}:</dt>
                                            <dd class="font-bold text-[var(--color-text)]"><span dir="ltr" class="inline-block">{{ $entry['endsAt'] }}</span></dd>
                                        </div>
                                        <div class="flex items-baseline gap-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2">
                                            <dt class="text-[var(--color-text-muted)] shrink-0">{{ __('ui.warranty_result_remaining') }}:</dt>
                                            <dd class="font-bold text-[var(--color-text)]">
                                                {{ $entry['isActive'] ? __('ui.warranty_days_left', ['days' => $entry['daysRemaining']]) : __('ui.warranty_status_expired') }}
                                            </dd>
                                        </div>
                                    </dl>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endif
        </div>
    </section>
@endsection
