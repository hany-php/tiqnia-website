@extends('layouts.app')

@section('content')
    <section class="py-16 sm:py-24">
        <div class="max-w-xl mx-auto px-4 sm:px-6 text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-[var(--color-primary)]/10 text-[var(--color-primary)] mb-6">
                <x-ui.material-icon name="wifi_off" class="w-8 h-8" />
            </div>

            <h1 class="text-2xl sm:text-3xl font-bold text-[var(--color-text)] mb-3">
                {{ __('ui.pwa_offline_title') }}
            </h1>

            <p class="text-base text-[var(--color-text-muted)] leading-relaxed mb-8">
                {{ __('ui.pwa_offline_subtitle') }}
            </p>

            <div class="flex flex-wrap items-center justify-center gap-3 mb-10">
                <button
                    type="button"
                    data-pwa-retry
                    class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2.5 rounded-xl bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] text-white font-semibold text-sm transition-colors"
                >
                    <x-ui.material-icon name="refresh" class="w-5 h-5" />
                    <span>{{ __('ui.pwa_offline_retry') }}</span>
                </button>

                <a
                    href="{{ $shell->isRtl ? '/' : '/en' }}"
                    class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2.5 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] font-medium text-sm transition-colors"
                >
                    <span>{{ __('ui.pwa_offline_home') }}</span>
                </a>
            </div>

            <div class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 text-start space-y-3">
                <p class="text-sm font-semibold text-[var(--color-text)]">
                    {{ __('ui.pwa_offline_contact_hint') }}
                </p>
                <div class="flex flex-col sm:flex-row sm:items-center gap-3 text-sm">
                    <a
                        href="{{ $shell->phoneHref }}"
                        class="inline-flex items-center gap-2 min-h-[44px] text-[var(--color-secondary-dark)] hover:text-[var(--color-primary)] font-semibold"
                    >
                        <x-ui.material-icon name="call" class="w-4 h-4 shrink-0" />
                        <span dir="ltr">{{ $shell->phone }}</span>
                    </a>
                    <span class="hidden sm:inline text-[var(--color-border)]">|</span>
                    <span class="inline-flex items-center gap-2 text-[var(--color-text-muted)]">
                        <x-ui.material-icon name="location_on" class="w-4 h-4 shrink-0 text-[var(--color-primary)]" />
                        <span>{{ $shell->address }}</span>
                    </span>
                </div>
            </div>
        </div>
    </section>
@endsection
