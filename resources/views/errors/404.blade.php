@php
    $locale = request()->is('en', 'en/*') ? 'en' : 'ar';
    app()->setLocale($locale);

    $shell = null;
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('settings') && \Illuminate\Support\Facades\Schema::hasTable('navigation_items')) {
            $shell = app(\App\Services\SiteShellData::class)->build($locale, request()->getPathInfo());
        }
    } catch (\Throwable) {
        $shell = null;
    }

    if ($shell === null) {
        $shell = new \App\Support\SiteShellViewModel(
            locale: $locale,
            isRtl: $locale === 'ar',
            domain: \App\Support\TiqniaConfig::domain(),
            companyName: (string) __('ui.site_name', locale: $locale),
            tagline: (string) __('ui.tagline', locale: $locale),
            phone: '01055465603',
            phoneHref: 'tel:01055465603',
            whatsappHref: 'https://wa.me/201055465603',
            address: '',
            workingHours: '',
            mapEmbedUrl: null,
            socialLinks: [],
            logoUrl: '/images/brand/logo.png',
            faviconUrl: '/images/brand/favicon.png',
            showWhatsappFab: true,
            showMobileActionBar: true,
            enableDarkModeToggle: false,
            themeCss: '',
            switchLocaleUrl: $locale === 'en' ? '/' : '/en',
            headerLinks: [],
            footerQuickLinks: [],
            footerServiceLinks: [],
        );
    }

    $seo = app(\App\Services\SeoMetaBuilder::class)->build(
        shell: $shell,
        canonicalPath: request()->getPathInfo(),
        pageTitle: (string) __('ui.error_404_title', locale: $locale),
        description: (string) __('ui.error_404_body', locale: $locale),
        noIndex: true,
    );

    $homeUrl = $locale === 'en' ? '/en' : '/';
    $servicesUrl = $locale === 'en' ? '/en/services' : '/services';
    $contactUrl = $locale === 'en' ? '/en/contact' : '/contact';
@endphp

@extends('layouts.app', [
    'shell' => $shell,
    'seo' => $seo,
])

@section('content')
    <section class="w-full py-16 md:py-24" data-testid="error-404-section">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-sm font-semibold bg-[var(--color-accent-tint)] text-[var(--color-accent-text)] border border-[var(--color-accent-border)] mb-6">
                <x-ui.material-icon name="info" class="w-4 h-4 shrink-0" />
                <span>{{ __('ui.error_404_badge') }}</span>
            </span>

            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold text-[var(--color-text)] mb-5">
                {{ __('ui.error_404_title') }}
            </h1>

            <p class="text-base sm:text-lg text-[var(--color-text-muted)] leading-relaxed mb-10">
                {{ __('ui.error_404_body') }}
            </p>

            <div class="flex flex-wrap items-center justify-center gap-4">
                <a
                    href="{{ $homeUrl }}"
                    class="inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-3 rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] text-white font-semibold shadow-sm transition-colors"
                >
                    <span>{{ __('ui.error_404_home_cta') }}</span>
                    <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
                </a>

                <a
                    href="{{ $servicesUrl }}"
                    class="inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-3 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] hover:border-[var(--color-primary)] font-semibold transition-colors"
                >
                    <span>{{ __('ui.error_404_services_cta') }}</span>
                </a>

                <a
                    href="{{ $contactUrl }}"
                    class="inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-3 rounded-[var(--radius-card)] border border-[var(--color-secondary-dark)] text-[var(--color-secondary-dark)] hover:bg-[var(--color-surface-card)] font-semibold transition-colors"
                >
                    <span>{{ __('ui.error_404_contact_cta') }}</span>
                </a>
            </div>
        </div>
    </section>
@endsection
