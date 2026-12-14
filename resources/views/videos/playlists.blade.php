@extends('layouts.app', [
    'seo' => $seo ?? null,
])

@section('content')
    <section class="w-full py-12 md:py-16 border-b border-[var(--color-border)] bg-[var(--color-surface-card)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav aria-label="{{ __('ui.breadcrumb_label') }}" class="mb-6 flex flex-wrap items-center justify-center gap-2 text-xs sm:text-sm text-[var(--color-text-muted)]">
                <a href="{{ $locale === 'en' ? '/en' : '/' }}" class="hover:text-[var(--color-primary)] transition-colors">
                    {{ __('ui.breadcrumb_home') }}
                </a>
                <span aria-hidden="true">/</span>
                <a href="{{ $baseVideosUrl }}" class="hover:text-[var(--color-primary)] transition-colors">
                    {{ __('ui.videos_page_title') }}
                </a>
                <span aria-hidden="true">/</span>
                <span aria-current="page" class="font-semibold text-[var(--color-text)]">
                    {{ __('ui.videos_playlists_page_title') }}
                </span>
            </nav>

            <div class="text-center">
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold text-[var(--color-text)] mb-4">
                    {{ __('ui.videos_playlists_page_title') }}
                </h1>
                <p class="max-w-3xl mx-auto text-base sm:text-lg text-[var(--color-text-muted)] leading-relaxed">
                    {{ __('ui.videos_playlists_page_subtitle') }}
                </p>
            </div>
        </div>
    </section>

    <section class="w-full py-12 md:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="sr-only">{{ __('ui.videos_playlists_page_title') }}</h2>
            @if (count($playlists) === 0)
                <div class="max-w-xl mx-auto text-center p-8 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)]">
                    <p class="text-base text-[var(--color-text-muted)] mb-5">
                        {{ __('ui.videos_playlists_empty_state') }}
                    </p>
                    <a
                        href="{{ $baseVideosUrl }}"
                        class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2.5 rounded-xl bg-[var(--color-primary)] text-white text-sm font-semibold hover:bg-[var(--color-primary-hover)] transition-colors"
                    >
                        <span>{{ __('ui.videos_back_to_library') }}</span>
                    </a>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($playlists as $playlist)
                        <x-videos.playlist-card :playlist="$playlist" :eager="$loop->index < 3" />
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
