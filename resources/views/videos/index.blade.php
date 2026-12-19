@extends('layouts.app', [
    'seo' => $seo ?? null,
])

@section('content')
    <section class="w-full py-12 md:py-16 border-b border-[var(--color-border)] bg-[var(--color-surface-card)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold text-[var(--color-text)] mb-4">
                {{ __('ui.videos_page_title') }}
            </h1>
            <p class="max-w-3xl mx-auto text-base sm:text-lg text-[var(--color-text-muted)] leading-relaxed mb-8">
                {{ __('ui.videos_page_subtitle') }}
            </p>

            <form
                method="GET"
                action="{{ $baseVideosUrl }}"
                class="max-w-xl mx-auto flex flex-wrap items-center justify-center gap-2 mb-6"
            >
                @if ($activeChannelSlug !== '')
                    <input type="hidden" name="channel" value="{{ $activeChannelSlug }}">
                @endif
                @if ($typeFilter !== 'all')
                    <input type="hidden" name="type" value="{{ $typeFilter }}">
                @endif
                <div class="relative flex-1 min-w-[220px]">
                    <input
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="{{ __('ui.videos_search_placeholder') }}"
                        aria-label="{{ __('ui.videos_search_placeholder') }}"
                        class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-2 text-sm text-[var(--color-text)] focus:border-[var(--color-primary)] focus:outline-none"
                    >
                </div>
                <button
                    type="submit"
                    class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl bg-[var(--color-primary)] px-5 py-2 text-sm font-semibold text-white transition-colors hover:bg-[var(--color-primary-hover)]"
                >
                    <x-ui.material-icon name="search" class="h-4 w-4" />
                    <span>{{ __('ui.videos_search_submit') }}</span>
                </button>
            </form>

            @if (count($channels) > 0 || ($playlistsCount ?? 0) > 0)
                <nav aria-label="{{ __('ui.videos_filter_label') }}" class="flex flex-wrap items-center justify-center gap-2.5">
                    @if (($playlistsCount ?? 0) > 0)
                        <a
                            href="{{ $playlistsUrl }}"
                            class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-full text-sm font-semibold border border-[var(--color-primary)]/40 bg-[var(--color-primary)]/10 text-[var(--color-primary)] hover:bg-[var(--color-primary)] hover:text-white transition-colors"
                        >
                            <x-ui.material-icon name="playlist_play" class="w-4 h-4 shrink-0" />
                            <span>{{ __('ui.videos_playlists_page_title') }} ({{ $playlistsCount }})</span>
                        </a>
                    @endif
                    <a
                        href="{{ $baseVideosUrl }}"
                        @if ($activeChannelSlug === '') aria-current="page" @endif
                        @class([
                            'inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-full text-sm font-semibold border transition-colors',
                            'bg-[var(--color-primary)] text-white border-[var(--color-primary)]' => $activeChannelSlug === '',
                            'bg-[var(--color-surface)] text-[var(--color-text)] border-[var(--color-border)] hover:border-[var(--color-primary)]' => $activeChannelSlug !== '',
                        ])
                    >
                        <x-ui.material-icon name="videocam" class="w-4 h-4 shrink-0" />
                        <span>{{ __('ui.videos_filter_all') }}</span>
                    </a>

                    @foreach ($channels as $channel)
                        @php
                            $isCurrent = $activeChannelSlug === $channel['slug'];
                        @endphp
                        <a
                            href="{{ $baseVideosUrl.'?channel='.$channel['slug'] }}"
                            @if ($isCurrent) aria-current="page" @endif
                            @class([
                                'inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-full text-sm font-semibold border transition-colors',
                                'bg-[var(--color-primary)] text-white border-[var(--color-primary)]' => $isCurrent,
                                'bg-[var(--color-surface)] text-[var(--color-text)] border-[var(--color-border)] hover:border-[var(--color-primary)]' => ! $isCurrent,
                            ])
                        >
                            @if (! empty($channel['avatarUrl']))
                                <img
                                    src="{{ $channel['avatarUrl'] }}"
                                    alt=""
                                    width="20"
                                    height="20"
                                    loading="lazy"
                                    decoding="async"
                                    class="w-5 h-5 rounded-full object-cover shrink-0 border border-white/30"
                                >
                            @else
                                <x-ui.material-icon name="tv" class="w-4 h-4 shrink-0" />
                            @endif
                            <span>{{ $channel['title'] }}</span>
                        </a>
                    @endforeach
                </nav>
            @endif

            @if ($showShortsFilter)
                <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                    @foreach ([
                        'all' => __('ui.videos_filter_type_all'),
                        'regular' => __('ui.videos_filter_type_regular'),
                        'shorts' => __('ui.videos_filter_type_shorts'),
                    ] as $typeKey => $typeLabel)
                        @php
                            $queryParams = array_filter([
                                'channel' => $activeChannelSlug !== '' ? $activeChannelSlug : null,
                                'q' => $search !== '' ? $search : null,
                                'type' => $typeKey !== 'all' ? $typeKey : null,
                            ]);
                            $typeUrl = $baseVideosUrl.($queryParams !== [] ? '?'.http_build_query($queryParams) : '');
                        @endphp
                        <a
                            href="{{ $typeUrl }}"
                            @class([
                                'inline-flex min-h-[36px] items-center rounded-lg px-3 py-1 text-xs font-semibold border transition-colors',
                                'bg-[var(--color-primary)] text-white border-[var(--color-primary)]' => $typeFilter === $typeKey,
                                'bg-[var(--color-surface)] text-[var(--color-text-muted)] border-[var(--color-border)] hover:border-[var(--color-primary)]' => $typeFilter !== $typeKey,
                            ])
                        >
                            {{ $typeLabel }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="w-full py-12 md:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="sr-only">{{ __('ui.videos_page_title') }}</h2>
            @if (count($videos) === 0)
                <div class="max-w-xl mx-auto text-center p-8 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)]">
                    <p class="text-base text-[var(--color-text-muted)] mb-5">
                        {{ __('ui.videos_empty_state') }}
                    </p>
                    <a
                        href="{{ $baseVideosUrl }}"
                        class="inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 rounded-xl bg-[var(--color-primary)] text-white text-sm font-semibold hover:bg-[var(--color-primary-hover)] transition-colors"
                    >
                        {{ __('ui.videos_reset_filters') }}
                    </a>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($videos as $video)
                        <x-videos.video-card :video="$video" :eager="$loop->index < 3" />
                    @endforeach
                </div>

                @if ($paginator->hasPages())
                    <div class="mt-10">
                        {{ $paginator->links('components.ui.pagination') }}
                    </div>
                @endif
            @endif
        </div>
    </section>
@endsection
