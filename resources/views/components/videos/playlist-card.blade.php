@props(['playlist', 'eager' => false])

<article class="group flex flex-col overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] transition-all hover:border-[var(--color-primary)] hover:shadow-md">
    <a href="{{ $playlist['url'] }}" class="relative block aspect-video overflow-hidden bg-slate-900">
        <img
            src="{{ $playlist['coverUrl'] }}"
            alt="{{ $playlist['title'] }}"
            width="640"
            height="360"
            @if ($eager) fetchpriority="high" @else loading="lazy" @endif
            decoding="async"
            class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
        >
        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/70 via-transparent to-transparent"></div>
        <span class="absolute bottom-3 end-3 inline-flex items-center gap-1.5 rounded-lg bg-slate-950/85 px-2.5 py-1 text-xs font-semibold text-white">
            <x-ui.material-icon name="playlist_play" class="h-4 w-4 shrink-0" />
            <span>{{ __('ui.videos_playlist_count', ['count' => $playlist['videosCount']]) }}</span>
        </span>
        @if (! empty($playlist['totalDurationFormatted']))
            <span dir="ltr" class="absolute bottom-3 start-3 inline-flex items-center rounded-lg bg-slate-950/85 px-2 py-1 text-xs font-semibold text-white">
                {{ $playlist['totalDurationFormatted'] }}
            </span>
        @endif
    </a>

    <div class="flex flex-1 flex-col p-5">
        <h3 class="text-lg font-bold text-[var(--color-text)] leading-snug line-clamp-2 mb-2">
            <a href="{{ $playlist['url'] }}" class="hover:text-[var(--color-primary)] transition-colors">
                {{ $playlist['title'] }}
            </a>
        </h3>

        @if (! empty($playlist['descriptionExcerpt']))
            <p class="text-sm text-[var(--color-text-muted)] leading-relaxed line-clamp-2 mb-4">
                {{ $playlist['descriptionExcerpt'] }}
            </p>
        @endif

        <div class="mt-auto pt-3 border-t border-[var(--color-border)] flex items-center justify-between gap-2">
            <a
                href="{{ $playlist['url'] }}"
                class="inline-flex min-h-[40px] items-center gap-1.5 text-sm font-semibold text-[var(--color-primary)] hover:underline"
            >
                <span>{{ __('ui.videos_open_playlist_btn') }}<span class="sr-only">: {{ $playlist['title'] }}</span></span>
                <x-ui.material-icon name="arrow_forward" class="h-4 w-4 shrink-0" />
            </a>
        </div>
    </div>
</article>
