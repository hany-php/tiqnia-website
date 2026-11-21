@props(['shell', 'title' => null, 'description' => null])
<!DOCTYPE html>
<html lang="{{ $shell->locale }}" dir="{{ $shell->isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? $shell->companyName.' — '.$shell->tagline }}</title>
    <meta name="description" content="{{ $description ?? $shell->tagline }}">
    <link rel="icon" href="{{ $shell->faviconUrl }}">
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
    <style>{!! $shell->themeCss !!}</style>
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
