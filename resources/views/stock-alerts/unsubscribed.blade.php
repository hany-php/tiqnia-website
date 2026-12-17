@extends('layouts.app', [
    'seo' => $seo ?? null,
    'title' => __('ui.stock_alert_unsubscribed_title').' | '.$shell->companyName,
    'description' => __('ui.stock_alert_unsubscribed_body'),
])

@section('content')
    <section class="w-full py-16">
        <div class="max-w-xl mx-auto px-4 text-center space-y-5">
            <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-8 space-y-4 shadow-xs">
                <h1 class="text-2xl font-bold text-[var(--color-text)]">{{ __('ui.stock_alert_unsubscribed_title') }}</h1>
                <p class="text-sm text-[var(--color-text-muted)]">
                    {{ $removed ? __('ui.stock_alert_unsubscribed_body') : __('ui.stock_alert_unsubscribed_missing') }}
                </p>
                <a
                    href="{{ url($locale === 'en' ? '/en/shop' : '/shop') }}"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-6 py-2.5 text-sm font-bold text-white transition-colors"
                >
                    {{ __('ui.store_back_to_shop') }}
                </a>
            </div>
        </div>
    </section>
@endsection
