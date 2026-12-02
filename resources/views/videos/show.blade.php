@extends('layouts.app', [
    'seo' => $seo ?? null,
])

@section('content')
    <section class="w-full py-10 md:py-14">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav aria-label="Breadcrumb" class="mb-6 flex flex-wrap items-center gap-2 text-xs text-[var(--color-text-muted)]">
                <a href="{{ $locale === 'en' ? '/en' : '/' }}" class="hover:text-[var(--color-primary)]">
                    {{ __('ui.breadcrumb_home') }}
                </a>
                <span>/</span>
                <a href="{{ $baseVideosUrl }}" class="hover:text-[var(--color-primary)]">
                    {{ __('ui.videos_page_title') }}
                </a>
                @if (! empty($video['channelUrl']) && ! empty($video['channelTitle']))
                    <span>/</span>
                    <a href="{{ $video['channelUrl'] }}" class="hover:text-[var(--color-primary)]">
                        {{ $video['channelTitle'] }}
                    </a>
                @endif
                <span>/</span>
                <span class="font-semibold text-[var(--color-text)]">{{ $video['title'] }}</span>
            </nav>

            <x-videos.player :video="$video" :eager="true" />

            <div class="mt-6 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="space-y-2">
                        <h1 class="text-2xl sm:text-3xl font-bold text-[var(--color-text)] leading-snug">
                            {{ $video['title'] }}
                        </h1>

                        <div class="flex flex-wrap items-center gap-4 text-sm text-[var(--color-text-muted)]">
                            @if (! empty($video['channelUrl']) && ! empty($video['channelTitle']))
                                <a
                                    href="{{ $video['channelUrl'] }}"
                                    class="inline-flex items-center gap-2 font-semibold text-[var(--color-primary)] hover:underline"
                                >
                                    @if (! empty($video['channelAvatarUrl']))
                                        <img
                                            src="{{ $video['channelAvatarUrl'] }}"
                                            alt=""
                                            width="24"
                                            height="24"
                                            class="h-6 w-6 rounded-full object-cover"
                                        >
                                    @else
                                        <x-ui.material-icon name="tv" class="h-4 w-4" />
                                    @endif
                                    <span>{{ $video['channelTitle'] }}</span>
                                </a>
                            @endif

                            @if (! empty($video['publishedAtHuman']))
                                <span class="inline-flex items-center gap-1.5">
                                    <x-ui.material-icon name="schedule" class="h-4 w-4" />
                                    <span>{{ __('ui.videos_published_on', ['date' => $video['publishedAtHuman']]) }}</span>
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                        <a
                            href="{{ $video['watchUrl'] }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-[44px] items-center gap-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-2 text-sm font-semibold text-[var(--color-text)] transition-colors hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]"
                        >
                            <span>{{ __('ui.videos_watch_on_youtube') }}</span>
                            <x-ui.material-icon name="open_in_new" class="h-4 w-4" />
                        </a>
                        <a
                            href="{{ $baseVideosUrl }}"
                            class="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-[var(--color-primary)] px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[var(--color-primary-hover)]"
                        >
                            <span>{{ __('ui.videos_back_to_library') }}</span>
                        </a>
                    </div>
                </div>

                @if (! empty($video['descriptionHtml']))
                    <div class="mt-6 border-t border-[var(--color-border)] pt-5 text-sm sm:text-base text-[var(--color-text)] leading-relaxed">
                        {!! $video['descriptionHtml'] !!}
                    </div>
                @endif
            </div>
        </div>
    </section>

    @if (count($relatedVideos) > 0)
        <section class="w-full py-10 md:py-14 border-t border-[var(--color-border)] bg-[var(--color-surface-card)]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="text-xl sm:text-2xl font-bold text-[var(--color-text)] mb-6">
                    {{ __('ui.videos_related_heading') }}
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($relatedVideos as $related)
                        <x-videos.video-card :video="$related" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
