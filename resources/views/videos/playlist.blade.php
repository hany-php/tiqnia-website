@extends('layouts.app', [
    'seo' => $seo ?? null,
])

@section('content')
    <section class="w-full py-10 md:py-14 border-b border-[var(--color-border)] bg-[var(--color-surface-card)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav aria-label="{{ __('ui.breadcrumb_label') }}" class="mb-5 flex flex-wrap items-center gap-2 text-xs sm:text-sm text-[var(--color-text-muted)]">
                <a href="{{ $locale === 'en' ? '/en' : '/' }}" class="hover:text-[var(--color-primary)] transition-colors">
                    {{ __('ui.breadcrumb_home') }}
                </a>
                <span aria-hidden="true">/</span>
                <a href="{{ $baseVideosUrl }}" class="hover:text-[var(--color-primary)] transition-colors">
                    {{ __('ui.videos_page_title') }}
                </a>
                <span aria-hidden="true">/</span>
                <a href="{{ $playlistsIndexUrl }}" class="hover:text-[var(--color-primary)] transition-colors">
                    {{ __('ui.videos_playlists_page_title') }}
                </a>
                <span aria-hidden="true">/</span>
                <span aria-current="page" class="font-semibold text-[var(--color-text)]">
                    {{ $playlist['title'] }}
                </span>
            </nav>

            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div class="max-w-3xl">
                    <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-1 text-xs font-semibold text-[var(--color-primary)]">
                        <x-ui.material-icon name="playlist_play" class="h-4 w-4 shrink-0" />
                        <span>{{ __('ui.videos_playlist_count', ['count' => $playlist['videosCount']]) }}</span>
                        @if (! empty($playlist['totalDurationFormatted']))
                            <span aria-hidden="true">·</span>
                            <span dir="ltr">{{ $playlist['totalDurationFormatted'] }}</span>
                        @endif
                    </div>

                    <h1 class="text-2xl sm:text-3xl lg:text-4xl font-bold text-[var(--color-text)] leading-tight">
                        {{ $playlist['title'] }}
                    </h1>

                    @if (! empty($playlist['description']))
                        <p class="mt-3 text-base text-[var(--color-text-muted)] leading-relaxed">
                            {{ $playlist['description'] }}
                        </p>
                    @endif
                </div>

                <a
                    href="{{ $playlistsIndexUrl }}"
                    class="inline-flex min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-2 text-sm font-semibold text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
                >
                    <x-ui.material-icon name="playlist_play" class="h-4 w-4 shrink-0" />
                    <span>{{ __('ui.videos_view_all_playlists_btn') }}</span>
                </a>
            </div>
        </div>
    </section>

    <section class="w-full py-10 md:py-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                {{-- Active Episode Player --}}
                <div class="lg:col-span-8 space-y-5">
                    <x-videos.player :video="$activeVideo" />

                    <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-5 sm:p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-[var(--color-primary)]/10 px-2.5 py-1 text-xs font-bold text-[var(--color-primary)]">
                                {{ __('ui.videos_playlist_episode_label', ['current' => $activeIndex + 1, 'total' => count($videos)]) }}
                            </span>
                            <a
                                href="{{ $activeVideo['url'] }}"
                                class="inline-flex min-h-[40px] items-center gap-1.5 text-xs sm:text-sm font-semibold text-[var(--color-primary)] hover:underline"
                            >
                                <span>{{ __('ui.videos_open_video_page') }}</span>
                                <x-ui.material-icon name="arrow_forward" class="h-4 w-4 shrink-0" />
                            </a>
                        </div>

                        <h2 class="text-xl sm:text-2xl font-bold text-[var(--color-text)] leading-snug">
                            {{ $activeVideo['title'] }}
                        </h2>

                        @if (! empty($activeVideo['descriptionHtml']))
                            <div class="text-sm sm:text-base text-[var(--color-text-muted)] leading-relaxed">
                                {!! $activeVideo['descriptionHtml'] !!}
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Ordered Playlist Queue --}}
                <aside class="lg:col-span-4 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] overflow-hidden">
                    <div class="border-b border-[var(--color-border)] px-5 py-4 flex items-center justify-between gap-2">
                        <h2 class="text-base font-bold text-[var(--color-text)]">
                            {{ __('ui.videos_playlist_episodes_heading') }}
                        </h2>
                        <span class="text-xs font-semibold text-[var(--color-text-muted)]">
                            {{ $activeIndex + 1 }} / {{ count($videos) }}
                        </span>
                    </div>

                    <ol class="divide-y divide-[var(--color-border)]">
                        @foreach ($videos as $idx => $episode)
                            @php
                                $isCurrent = $idx === $activeIndex;
                                $episodeHref = $playlist['url'].'?v='.$episode['slug'];
                            @endphp
                            <li>
                                <a
                                    href="{{ $episodeHref }}"
                                    @if ($isCurrent) aria-current="page" @endif
                                    @class([
                                        'flex items-center gap-3 p-3.5 transition-colors',
                                        'bg-[var(--color-primary)]/10 border-s-4 border-[var(--color-primary)]' => $isCurrent,
                                        'hover:bg-[var(--color-surface)]' => ! $isCurrent,
                                    ])
                                >
                                    <span @class([
                                        'inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                                        'bg-[var(--color-primary)] text-white' => $isCurrent,
                                        'bg-[var(--color-surface)] text-[var(--color-text-muted)] border border-[var(--color-border)]' => ! $isCurrent,
                                    ])>
                                        {{ $idx + 1 }}
                                    </span>

                                    <img
                                        src="{{ $episode['thumbnailUrl'] }}"
                                        alt=""
                                        aria-hidden="true"
                                        width="112"
                                        height="63"
                                        loading="lazy"
                                        decoding="async"
                                        class="h-14 w-24 shrink-0 rounded-lg object-cover bg-slate-900"
                                    >

                                    <div class="min-w-0 flex-1 space-y-1">
                                        <p @class([
                                            'text-sm font-semibold leading-snug line-clamp-2',
                                            'text-[var(--color-primary)]' => $isCurrent,
                                            'text-[var(--color-text)]' => ! $isCurrent,
                                        ])>
                                            {{ $episode['title'] }}
                                        </p>
                                        @if (! empty($episode['durationFormatted']))
                                            <span dir="ltr" class="block text-xs text-[var(--color-text-muted)]">
                                                {{ $episode['durationFormatted'] }}
                                            </span>
                                        @endif
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </aside>
            </div>
        </div>
    </section>
@endsection
