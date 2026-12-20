@props([
    'action',
    'query' => '',
    'shell',
    'heading' => null,
    'subheading' => null,
    'inverted' => false,
    'showHeading' => true,
    'headingTag' => 'h2',
])

@php
    $inputId = 'track-order-query-'.substr(md5((string) $action), 0, 6);
@endphp

<div class="w-full max-w-3xl mx-auto space-y-5">
    @if ($showHeading && ($heading !== null || $subheading !== null))
        <div class="text-center space-y-2">
            @if ($heading !== null && $heading !== '')
                <{{ $headingTag }} @class([
                    'text-2xl sm:text-3xl lg:text-4xl font-extrabold',
                    'text-white' => $inverted,
                    'text-[var(--color-text)]' => ! $inverted,
                ])>
                    {{ $heading }}
                </{{ $headingTag }}>
            @endif
            @if ($subheading !== null && $subheading !== '')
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

    <form
        method="POST"
        action="{{ $action }}"
        data-testid="track-order-form"
        class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-5 sm:p-7 shadow-md space-y-4 text-[var(--color-text)]"
    >
        @csrf
        <x-honeypot />

        <div>
            <label for="{{ $inputId }}" class="block text-sm font-semibold text-[var(--color-text)] mb-2">
                {{ __('ui.track_order_input_label') }}
            </label>
            <div class="flex flex-col sm:flex-row items-stretch gap-3">
                <input
                    type="text"
                    id="{{ $inputId }}"
                    name="query"
                    value="{{ old('query', $query) }}"
                    required
                    minlength="4"
                    maxlength="100"
                    dir="ltr"
                    placeholder="TQ-AB12CD / 010xxxxxxxx / BST-123456"
                    class="flex-1 min-w-0 min-h-[48px] rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-2.5 text-sm sm:text-base text-[var(--color-text)] focus-visible:border-[var(--color-primary)]"
                >
                <button
                    type="submit"
                    class="inline-flex min-h-[48px] shrink-0 items-center justify-center gap-2 rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-7 py-2.5 text-sm sm:text-base font-bold text-white transition-colors cursor-pointer"
                >
                    <x-ui.material-icon name="local_shipping" class="w-5 h-5 shrink-0" />
                    <span>{{ __('ui.track_order_submit_btn') }}</span>
                </button>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 pt-1 text-xs text-[var(--color-text-muted)]">
            <span class="font-semibold text-[var(--color-text)]">{{ __('ui.track_order_hints_label') }}</span>
            <span class="inline-flex items-center gap-1.5 rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-2.5 py-1.5">
                <span>{{ __('ui.track_order_hint_ref') }}</span>
                <code dir="ltr" class="font-mono font-bold text-[var(--color-text)]">TQ-AB12CD</code>
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-2.5 py-1.5">
                <span>{{ __('ui.track_order_hint_phone') }}</span>
                <code dir="ltr" class="font-mono font-bold text-[var(--color-text)]">01xxxxxxxxx</code>
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-2.5 py-1.5">
                <span>{{ __('ui.track_order_hint_tracking') }}</span>
                <code dir="ltr" class="font-mono font-bold text-[var(--color-text)]">EB123456789EG</code>
            </span>
        </div>
    </form>

    @if (! empty($shell->whatsappHref))
        <a
            href="{{ $shell->whatsappHref }}"
            target="_blank"
            rel="noopener noreferrer"
            class="flex items-center justify-center gap-2 min-h-[48px] rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] hover:border-[var(--color-primary)] px-5 py-3 text-sm font-semibold text-[var(--color-text)] transition-colors"
        >
            <x-ui.material-icon name="support_agent" class="w-5 h-5 shrink-0 text-[var(--color-primary)]" />
            <span>{{ __('ui.track_order_whatsapp_help') }}</span>
        </a>
    @endif
</div>
