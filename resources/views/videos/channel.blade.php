@extends('layouts.app', [
    'seo' => $seo ?? null,
])

@section('content')
    <section class="w-full border-b border-[var(--color-border)] bg-[var(--color-surface-card)]">
        @if (! empty($channel['bannerUrl']))
            <div class="h-40 sm:h-56 w-full overflow-hidden bg-[var(--color-surface)]">
                <img
                    src="{{ $channel['bannerUrl'] }}"
                    alt="{{ $channel['title'] }}"
                    width="1280"
                    height="360"
                    loading="eager"
                    fetchpriority="high"
                    decoding="async"
                    class="h-full w-full object-cover"
                >
            </div>
        @endif

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
            <nav aria-label="Breadcrumb" class="mb-5 flex flex-wrap items-center gap-2 text-xs text-[var(--color-text-muted)]">
                <a href="{{ $locale === 'en' ? '/en' : '/' }}" class="hover:text-[var(--color-primary)]">
                    {{ __('ui.breadcrumb_home') }}
                </a>
                <span>/</span>
                <a href="{{ $baseVideosUrl }}" class="hover:text-[var(--color-primary)]">
                    {{ __('ui.videos_page_title') }}
                </a>
                <span>/</span>
                <span class="font-semibold text-[var(--color-text)]">{{ $channel['title'] }}</span>
            </nav>

            <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-4 sm:gap-5">
                    @if (! empty($channel['avatarUrl']))
                        <img
                            src="{{ $channel['avatarUrl'] }}"
                            alt="{{ $channel['title'] }}"
                            width="88"
                            height="88"
                            loading="eager"
                            decoding="async"
                            class="h-20 w-20 sm:h-22 sm:w-22 shrink-0 rounded-full border-2 border-[var(--color-border)] object-cover"
                        >
                    @else
                        <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full bg-[var(--color-primary)]/10 text-[var(--color-primary)]">
                            <x-ui.material-icon name="tv" class="h-10 w-10" />
                        </div>
                    @endif

                    <div class="space-y-2">
                        <h1 class="text-2xl sm:text-3xl font-bold text-[var(--color-text)]">
                            {{ $channel['title'] }}
                        </h1>
                        <div class="flex flex-wrap items-center gap-3 text-sm text-[var(--color-text-muted)]">
                            @if (! empty($channel['handle']))
                                <span dir="ltr" class="font-medium">{{ $channel['handle'] }}</span>
                            @endif
                            <span>{{ __('ui.videos_count_badge', ['count' => $channel['videosCount']]) }}</span>
                            @if ($showSubscriberCount && $channel['subscriberCount'] !== null)
                                <span>{{ __('ui.videos_subscribers_count', ['count' => number_format($channel['subscriberCount'])]) }}</span>
                            @endif
                        </div>
                        @if (! empty($channel['description']))
                            <p class="max-w-3xl text-sm sm:text-base text-[var(--color-text-muted)] leading-relaxed">
                                {{ $channel['description'] }}
                            </p>
                        @endif
                    </div>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-3">
                    <a
                        href="{{ $channel['youtubeUrl'] }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-[var(--color-primary)] px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[var(--color-primary-hover)]"
                    >
                        <span>{{ __('ui.videos_subscribe_channel') }}</span>
                        <x-ui.material-icon name="open_in_new" class="h-4 w-4" />
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="w-full py-12 md:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if (count($videos) === 0)
                <div class="max-w-xl mx-auto text-center p-8 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)]">
                    <p class="text-base text-[var(--color-text-muted)] mb-5">
                        {{ __('ui.videos_empty_state') }}
                    </p>
                    <a
                        href="{{ $baseVideosUrl }}"
                        class="inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 rounded-xl bg-[var(--color-primary)] text-white text-sm font-semibold hover:bg-[var(--color-primary-hover)] transition-colors"
                    >
                        {{ __('ui.videos_back_to_library') }}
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
