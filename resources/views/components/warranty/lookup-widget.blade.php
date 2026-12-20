@props([
    'action',
    'heading' => null,
    'subheading' => null,
    'inverted' => false,
    'showHeading' => false,
    'headingTag' => 'h2',
])

@php
    $prefix = 'wl-'.substr(md5((string) $action), 0, 5);
@endphp

<div class="w-full space-y-6">
    @if ($showHeading && (($heading ?? '') !== '' || ($subheading ?? '') !== ''))
        <div class="max-w-3xl mx-auto text-center space-y-2">
            @if (($heading ?? '') !== '')
                <{{ $headingTag }} @class([
                    'text-2xl sm:text-3xl lg:text-4xl font-bold',
                    'text-white' => $inverted,
                    'text-[var(--color-text)]' => ! $inverted,
                ])>
                    {{ $heading }}
                </{{ $headingTag }}>
            @endif
            @if (($subheading ?? '') !== '')
                <p @class([
                    'text-sm sm:text-base leading-relaxed',
                    'text-slate-200' => $inverted,
                    'text-[var(--color-text-muted)]' => ! $inverted,
                ])>
                    {{ $subheading }}
                </p>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-[var(--color-text)]">
        <form
            method="POST"
            action="{{ $action }}"
            data-testid="warranty-serial-form"
            class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 shadow-xs space-y-4"
        >
            @csrf
            <x-honeypot />
            <input type="hidden" name="mode" value="serial">

            <h3 class="text-lg font-bold text-[var(--color-text)]">{{ __('ui.warranty_by_serial_heading') }}</h3>
            <p class="text-xs text-[var(--color-text-muted)]">{{ __('ui.warranty_by_serial_hint') }}</p>

            <div>
                <label for="{{ $prefix }}-serial" class="mb-1.5 block text-sm font-semibold text-[var(--color-text)]">
                    {{ __('ui.warranty_field_serial') }}
                </label>
                <input
                    type="text"
                    id="{{ $prefix }}-serial"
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

        <form
            method="POST"
            action="{{ $action }}"
            data-testid="warranty-order-form"
            class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 shadow-xs space-y-4"
        >
            @csrf
            <x-honeypot />
            <input type="hidden" name="mode" value="order">

            <h3 class="text-lg font-bold text-[var(--color-text)]">{{ __('ui.warranty_by_order_heading') }}</h3>
            <p class="text-xs text-[var(--color-text-muted)]">{{ __('ui.warranty_by_order_hint') }}</p>

            <div>
                <label for="{{ $prefix }}-ref" class="mb-1.5 block text-sm font-semibold text-[var(--color-text)]">
                    {{ __('ui.warranty_field_reference') }}
                </label>
                <input
                    type="text"
                    id="{{ $prefix }}-ref"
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
                <label for="{{ $prefix }}-phone" class="mb-1.5 block text-sm font-semibold text-[var(--color-text)]">
                    {{ __('ui.warranty_field_phone') }}
                </label>
                <input
                    type="tel"
                    id="{{ $prefix }}-phone"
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
</div>
