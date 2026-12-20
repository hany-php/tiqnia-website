@extends('layouts.app', [
    'seo' => $seo ?? null,
    'title' => __('ui.track_order_page_title').' | '.$shell->companyName,
    'description' => __('ui.track_order_page_subtitle'),
])

@section('content')
    @php
        $trackAction = url($locale === 'en' ? '/en/track-order' : '/track-order');
    @endphp

    <section class="w-full py-10 md:py-16">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-sm text-[var(--color-text-muted)]">
                <a href="{{ url($locale === 'en' ? '/en' : '/') }}" class="hover:text-[var(--color-primary-text)]">{{ __('ui.breadcrumb_home') }}</a>
                <span aria-hidden="true">/</span>
                <span class="text-[var(--color-text)] font-medium" aria-current="page">{{ __('ui.track_order_page_title') }}</span>
            </nav>

            @if ($errors->any())
                <div role="alert" class="rounded-xl border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-4 py-3 text-sm font-semibold text-[var(--color-error)]">
                    {{ $errors->first() }}
                </div>
            @endif

            <x-orders.track-widget
                :action="$trackAction"
                :query="$query"
                :shell="$shell"
                :heading="__('ui.track_order_page_title')"
                :subheading="__('ui.track_order_page_subtitle')"
                heading-tag="h1"
            />

            @if (! empty($searched))
                <section data-testid="track-order-results" class="space-y-4">
                    <h2 class="text-xl font-bold text-[var(--color-text)]">{{ __('ui.track_order_results_heading') }}</h2>

                    @if (empty($results))
                        <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 text-sm text-[var(--color-text-muted)]">
                            {{ __('ui.track_order_no_results') }}
                        </div>
                    @else
                        <div class="space-y-4">
                            @foreach ($results as $entry)
                                <article class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-5 sm:p-6 shadow-xs space-y-4">
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <p class="text-xs text-[var(--color-text-muted)]">{{ __('ui.store_order_reference') }}</p>
                                            <p class="font-mono text-lg font-extrabold text-[var(--color-text)]" dir="ltr">{{ $entry['maskedReference'] }}</p>
                                        </div>
                                        <span class="inline-flex items-center rounded-full border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-1 text-xs font-bold text-[var(--color-primary-text)]">
                                            {{ $entry['statusLabel'] }}
                                        </span>
                                    </div>

                                    <x-store.order-timeline :status="$entry['status']" />

                                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 border-t border-[var(--color-border)] pt-4 text-sm">
                                        <div class="flex items-baseline gap-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5">
                                            <dt class="text-[var(--color-text-muted)] shrink-0">{{ __('ui.track_order_date') }}:</dt>
                                            <dd class="font-bold text-[var(--color-text)]"><span dir="ltr" class="inline-block">{{ $entry['createdAt'] }}</span></dd>
                                        </div>
                                        @if (! empty($entry['carrierName']))
                                            <div class="flex items-baseline gap-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5">
                                                <dt class="text-[var(--color-text-muted)] shrink-0">{{ __('ui.admin_shipment_carrier') }}:</dt>
                                                <dd class="font-bold text-[var(--color-text)]">{{ $entry['carrierName'] }}</dd>
                                            </div>
                                        @endif
                                        @if (! empty($entry['trackingNumber']))
                                            <div class="flex items-baseline gap-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5">
                                                <dt class="text-[var(--color-text-muted)] shrink-0">{{ __('ui.admin_shipment_tracking_number') }}:</dt>
                                                <dd class="font-mono font-bold text-[var(--color-text)]"><span dir="ltr" class="inline-block">{{ $entry['trackingNumber'] }}</span></dd>
                                            </div>
                                        @endif
                                        @if (! empty($entry['shippedAt']))
                                            <div class="flex items-baseline gap-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5">
                                                <dt class="text-[var(--color-text-muted)] shrink-0">{{ __('ui.shipment_shipped_on') }}:</dt>
                                                <dd class="font-bold text-[var(--color-text)]"><span dir="ltr" class="inline-block">{{ $entry['shippedAt'] }}</span></dd>
                                            </div>
                                        @endif
                                    </dl>

                                    @if (! empty($entry['verifyUrl']))
                                        <div class="pt-1">
                                            <a
                                                href="{{ $entry['verifyUrl'] }}"
                                                class="inline-flex min-h-[42px] items-center gap-2 rounded-xl border border-[var(--color-primary)] px-4 py-2 text-xs sm:text-sm font-bold text-[var(--color-primary)] hover:bg-[var(--color-primary)] hover:text-white transition-colors"
                                            >
                                                <span>{{ __('ui.track_order_view_full_btn') }}</span>
                                                <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
                                            </a>
                                        </div>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                        <p class="text-xs text-[var(--color-text-muted)]">{{ __('ui.track_order_privacy_note') }}</p>
                    @endif
                </section>
            @endif
        </div>
    </section>
@endsection
