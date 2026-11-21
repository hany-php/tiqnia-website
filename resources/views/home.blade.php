<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('ui.site_name') }} — {{ __('ui.tagline') }}</title>
    <meta name="description" content="{{ __('ui.subheadline') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[var(--color-surface)] text-[var(--color-text)] font-sans antialiased flex flex-col">
    <header class="border-b border-[var(--color-border)] bg-[var(--color-surface-card)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-18 flex items-center justify-between">
            <a href="{{ $isRtl ? route('public.home.ar') : route('public.home.en') }}" class="flex items-center gap-3 font-bold text-xl text-[var(--color-primary)]">
                <span>{{ __('ui.site_name') }}</span>
            </a>

            <nav aria-label="{{ $isRtl ? 'التنقل الرئيسي' : 'Primary navigation' }}" class="flex items-center gap-3">
                <a
                    href="{{ $switchUrl }}"
                    data-testid="lang-switch"
                    class="inline-flex items-center justify-center min-h-[44px] px-4 rounded-xl border border-[var(--color-border)] text-sm font-medium text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
                >
                    {{ __('ui.switch_language') }}
                </a>
                <a
                    href="{{ url('/admin') }}"
                    class="inline-flex items-center justify-center min-h-[44px] px-5 rounded-xl bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] text-white text-sm font-semibold transition-colors"
                >
                    {{ __('ui.admin_cta') }}
                </a>
            </nav>
        </div>
    </header>

    <main class="flex-1 flex items-center">
        <section class="w-full py-16 md:py-24">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                <span class="inline-flex items-center px-4 py-1.5 rounded-full text-sm font-medium bg-[var(--color-accent-tint)] text-[var(--color-accent-text)] border border-[var(--color-accent-border)] mb-6">
                    {{ __('ui.phase_badge') }}
                </span>

                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold text-[var(--color-text)] leading-tight mb-6">
                    {{ __('ui.headline') }}
                </h1>

                <p class="text-lg sm:text-xl text-[var(--color-text-muted)] leading-relaxed max-w-2xl mx-auto mb-10">
                    {{ __('ui.subheadline') }}
                </p>

                <div class="flex flex-wrap items-center justify-center gap-4">
                    <a
                        href="{{ url('/admin') }}"
                        class="inline-flex items-center justify-center min-h-[48px] px-6 py-3 rounded-xl bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] text-white font-semibold transition-colors"
                    >
                        {{ __('ui.admin_cta') }}
                    </a>
                    <a
                        href="{{ url('/up') }}"
                        class="inline-flex items-center justify-center min-h-[48px] px-6 py-3 rounded-xl border border-[var(--color-secondary-dark)] text-[var(--color-secondary-dark)] hover:bg-slate-100 font-semibold transition-colors"
                    >
                        {{ __('ui.health_label') }}
                    </a>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-[var(--color-border)] bg-[var(--color-surface-card)] py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2 text-sm text-[var(--color-text-muted)]">
            <p>&copy; {{ date('Y') }} {{ __('ui.site_name') }} — {{ __('ui.rights') }}</p>
            <p dir="ltr">{{ $domain }}</p>
        </div>
    </footer>
</body>
</html>
