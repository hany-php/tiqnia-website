@props(['shell', 'seo' => null, 'title' => null, 'description' => null, 'loadMaterialSymbolsFont' => false])
@php
    $resolvedTitle = $seo?->title ?? $title ?? $shell->companyName.' | '.$shell->tagline;
    $resolvedDescription = $seo?->description ?? $description ?? $shell->tagline;
@endphp
<!DOCTYPE html>
<html
    lang="{{ $shell->locale }}"
    dir="{{ $shell->isRtl ? 'rtl' : 'ltr' }}"
    data-pwa-enabled="{{ $shell->pwaEnabled ? 'true' : 'false' }}"
>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $shell->pwaThemeColor }}">
    <title>{{ $resolvedTitle }}</title>
    <meta name="description" content="{{ $resolvedDescription }}">
    <meta name="robots" content="{{ $seo?->robots ?? 'index, follow' }}">
    @if ($seo?->canonicalUrl)
        <link rel="canonical" href="{{ $seo->canonicalUrl }}">
    @endif
    @if ($seo?->alternateArUrl)
        <link rel="alternate" hreflang="ar" href="{{ $seo->alternateArUrl }}">
    @endif
    @if ($seo?->alternateEnUrl)
        <link rel="alternate" hreflang="en" href="{{ $seo->alternateEnUrl }}">
    @endif
    @if ($seo?->xDefaultUrl)
        <link rel="alternate" hreflang="x-default" href="{{ $seo->xDefaultUrl }}">
    @endif
    @if ($seo)
        <meta property="og:type" content="{{ $seo->ogType }}">
        <meta property="og:site_name" content="{{ $seo->ogSiteName }}">
        <meta property="og:title" content="{{ $seo->title }}">
        <meta property="og:description" content="{{ $seo->description }}">
        <meta property="og:url" content="{{ $seo->ogUrl }}">
        <meta property="og:locale" content="{{ $seo->ogLocale }}">
        <meta property="og:locale:alternate" content="{{ $seo->ogAlternateLocale }}">
        <meta property="og:image" content="{{ $seo->ogImageUrl }}">
        @if ($seo->ogImageWidth !== null && $seo->ogImageHeight !== null)
            <meta property="og:image:width" content="{{ $seo->ogImageWidth }}">
            <meta property="og:image:height" content="{{ $seo->ogImageHeight }}">
        @endif
        <meta property="og:image:alt" content="{{ $seo->ogImageAlt }}">
        @if ($seo->ogVideoUrl)
            <meta property="og:video" content="{{ $seo->ogVideoUrl }}">
            <meta property="og:video:secure_url" content="{{ $seo->ogVideoUrl }}">
        @endif
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $seo->title }}">
        <meta name="twitter:description" content="{{ $seo->description }}">
        <meta name="twitter:image" content="{{ $seo->ogImageUrl }}">
    @endif
    <link rel="icon" href="{{ $shell->faviconUrl }}">
    @if ($shell->pwaEnabled)
        <link rel="manifest" href="{{ $shell->pwaManifestUrl }}">
        <link rel="apple-touch-icon" sizes="180x180" href="/images/pwa/apple-touch-icon.png">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <meta name="apple-mobile-web-app-title" content="{{ $shell->pwaShortName }}">
    @endif
    @if ($shell->enableDarkModeToggle)
        <meta name="color-scheme" content="light dark">
        <script>
            (function () {
                try {
                    var saved = localStorage.getItem('tiqnia-theme');
                    if (saved === 'light' || saved === 'dark') {
                        var meta = document.querySelector('meta[name="color-scheme"]');
                        if (meta) {
                            meta.setAttribute('content', saved);
                        }
                    }
                } catch (e) {}
            })();
        </script>
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if (! empty($loadMaterialSymbolsFont))
        @vite(['resources/css/material-symbols.css'])
    @endif
    <style>{!! $shell->themeCss !!}</style>
    @if ($seo)
        @foreach ($seo->jsonLdScripts as $jsonLdScript)
            <script type="application/ld+json">{!! $jsonLdScript !!}</script>
        @endforeach
    @endif
</head>
<body class="min-h-screen bg-[var(--color-surface)] text-[var(--color-text)] font-sans antialiased flex flex-col">
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:start-3 focus:z-50 focus:rounded-lg focus:bg-[var(--color-primary)] focus:px-4 focus:py-2 focus:text-white focus:shadow-lg"
    >
        {{ __('ui.skip_to_content') }}
    </a>

    <x-layout.navbar :shell="$shell" />

    <main id="main-content" class="flex-1">
        @yield('content')
    </main>

    <x-layout.footer :shell="$shell" />

    <x-layout.floating-actions :shell="$shell" />
</body>
</html>
