@extends('layouts.app', [
    'seo' => $seo ?? null,
])

@section('content')
    <section class="w-full py-14 md:py-24">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <span class="inline-flex items-center px-4 py-1.5 rounded-full text-sm font-medium bg-[var(--color-accent-tint)] text-[var(--color-accent-text)] border border-[var(--color-accent-border)] mb-6">
                {{ __('ui.phase_badge') }}
            </span>

            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold text-[var(--color-text)] leading-tight mb-6">
                {{ $shell->tagline }}
            </h1>

            <p class="text-lg sm:text-xl text-[var(--color-text-muted)] leading-relaxed max-w-2xl mx-auto mb-10">
                {{ __('ui.subheadline') }}
            </p>

            <div class="flex flex-wrap items-center justify-center gap-4">
                <a
                    href="{{ $shell->whatsappHref }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-3 rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] text-white font-semibold transition-colors"
                >
                    <span>{{ __('ui.whatsapp_cta') }}</span>
                    <x-ui.material-icon name="arrow_forward" class="w-5 h-5 shrink-0" />
                </a>
                <a
                    href="{{ $shell->phoneHref }}"
                    class="inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-3 rounded-[var(--radius-card)] border border-[var(--color-secondary-dark)] text-[var(--color-secondary-dark)] hover:bg-[var(--color-surface-card)] font-semibold transition-colors"
                >
                    <x-ui.material-icon name="call" class="w-5 h-5 shrink-0" />
                    <span>{{ __('ui.call_now') }}</span>
                </a>
                <a
                    href="{{ url('/admin') }}"
                    class="inline-flex items-center justify-center min-h-[48px] px-6 py-3 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] hover:border-[var(--color-primary)] font-semibold transition-colors"
                >
                    {{ __('ui.admin_cta') }}
                </a>
            </div>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-16 space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <section id="about" class="p-6 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] shadow-xs">
                <div class="inline-flex items-center justify-center w-11 h-11 rounded-lg bg-[var(--color-accent-tint)] text-[var(--color-primary)] mb-4">
                    <x-ui.material-icon name="info" class="w-6 h-6" />
                </div>
                <h2 class="text-xl font-bold text-[var(--color-primary)] mb-3">{{ __('ui.about_heading') }}</h2>
                <p class="text-sm text-[var(--color-text-muted)] leading-relaxed">{{ __('ui.about_body') }}</p>
            </section>

            <section id="services" class="p-6 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] shadow-xs">
                <div class="flex items-center gap-2 text-[var(--color-primary)] mb-4">
                    <span class="inline-flex items-center justify-center w-11 h-11 rounded-lg bg-[var(--color-accent-tint)]">
                        <x-ui.material-icon name="computer" class="w-6 h-6" />
                    </span>
                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-[var(--color-border)] text-[var(--color-secondary-dark)]">
                        <x-ui.material-icon name="videocam" class="w-5 h-5" />
                    </span>
                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-[var(--color-border)] text-[var(--color-secondary-dark)]">
                        <x-ui.material-icon name="local_fire_department" class="w-5 h-5" />
                    </span>
                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-[var(--color-border)] text-[var(--color-secondary-dark)]">
                        <x-ui.material-icon name="code" class="w-5 h-5" />
                    </span>
                </div>
                <h2 class="text-xl font-bold text-[var(--color-primary)] mb-3">{{ __('ui.services_heading') }}</h2>
                <p class="text-sm text-[var(--color-text-muted)] leading-relaxed">{{ __('ui.services_body') }}</p>
            </section>

            <section id="portfolio" class="p-6 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] shadow-xs">
                <div class="inline-flex items-center justify-center w-11 h-11 rounded-lg bg-[var(--color-accent-tint)] text-[var(--color-primary)] mb-4">
                    <x-ui.material-icon name="work" class="w-6 h-6" />
                </div>
                <h2 class="text-xl font-bold text-[var(--color-primary)] mb-3">{{ __('ui.portfolio_heading') }}</h2>
                <p class="text-sm text-[var(--color-text-muted)] leading-relaxed">{{ __('ui.portfolio_body') }}</p>
            </section>
        </div>

        <section id="contact" class="p-6 sm:p-8 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] shadow-xs">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="space-y-2 max-w-2xl">
                    <h2 class="text-2xl font-bold text-[var(--color-primary)]">{{ __('ui.contact_heading') }}</h2>
                    <p class="text-sm text-[var(--color-text-muted)] leading-relaxed">{{ __('ui.contact_body') }}</p>
                    <p class="flex items-center gap-2 text-sm text-[var(--color-text)] font-medium">
                        <x-ui.material-icon name="location_on" class="w-4 h-4 shrink-0 text-[var(--color-primary)]" />
                        <span>{{ $shell->address }}</span>
                    </p>
                    <p class="flex items-center gap-2 text-sm text-[var(--color-text-muted)]">
                        <x-ui.material-icon name="schedule" class="w-4 h-4 shrink-0 text-[var(--color-primary)]" />
                        <span>{{ $shell->workingHours }}</span>
                    </p>
                </div>

                <div class="flex flex-wrap gap-3 shrink-0">
                    <a
                        href="{{ $shell->phoneHref }}"
                        class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] text-white text-sm font-semibold transition-colors"
                    >
                        <x-ui.material-icon name="call" class="w-4 h-4 shrink-0" />
                        <span dir="ltr">{{ $shell->phone }}</span>
                    </a>
                    <a
                        href="{{ $shell->whatsappHref }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 rounded-[var(--radius-card)] bg-[var(--color-whatsapp)] hover:bg-[var(--color-whatsapp-hover)] text-white text-sm font-semibold transition-colors"
                    >
                        <span>{{ __('ui.whatsapp_cta') }}</span>
                        <x-ui.material-icon name="open_in_new" class="w-4 h-4 shrink-0" />
                    </a>
                </div>
            </div>

            @if ($shell->mapEmbedUrl !== null)
                <div class="mt-6">
                    <h3 class="sr-only">{{ __('ui.map_heading') }}</h3>
                    <iframe
                        src="{{ $shell->mapEmbedUrl }}"
                        title="{{ __('ui.map_heading') }}"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        class="w-full h-64 rounded-[var(--radius-card)] border border-[var(--color-border)]"
                    ></iframe>
                </div>
            @endif
        </section>
    </div>
@endsection
