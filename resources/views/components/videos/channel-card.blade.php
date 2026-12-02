@props(['channel', 'showSubscribers' => false])
<article class="tiqnia-card flex flex-col justify-between overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-5 shadow-xs transition-colors hover:border-[var(--color-primary)]">
    <div class="flex items-center gap-4">
        @if (! empty($channel['avatarUrl']))
            <img
                src="{{ $channel['avatarUrl'] }}"
                alt="{{ $channel['title'] }}"
                width="64"
                height="64"
                loading="lazy"
                decoding="async"
                class="h-16 w-16 shrink-0 rounded-full border border-[var(--color-border)] object-cover"
            >
        @else
            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-[var(--color-primary)]/10 text-[var(--color-primary)]">
                <x-ui.material-icon name="tv" class="h-8 w-8" />
            </div>
        @endif

        <div class="min-w-0">
            <h3 class="truncate text-lg font-bold text-[var(--color-text)]">
                <a href="{{ $channel['url'] }}" class="hover:text-[var(--color-primary)] transition-colors">
                    {{ $channel['title'] }}
                </a>
            </h3>

            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-[var(--color-text-muted)]">
                @if (! empty($channel['handle']))
                    <span dir="ltr">{{ $channel['handle'] }}</span>
                @endif
                <span>{{ __('ui.videos_count_badge', ['count' => $channel['videosCount']]) }}</span>
                @if ($showSubscribers && $channel['subscriberCount'] !== null)
                    <span>{{ __('ui.videos_subscribers_count', ['count' => number_format($channel['subscriberCount'])]) }}</span>
                @endif
            </div>
        </div>
    </div>

    @if (! empty($channel['description']))
        <p class="mt-3 line-clamp-2 text-sm text-[var(--color-text-muted)] leading-relaxed">
            {{ \Illuminate\Support\Str::limit($channel['description'], 140) }}
        </p>
    @endif

    <div class="mt-4 flex flex-wrap items-center gap-3 pt-3 border-t border-[var(--color-border)]">
        <a
            href="{{ $channel['url'] }}"
            class="inline-flex min-h-[40px] items-center gap-1.5 rounded-lg bg-[var(--color-primary)] px-3.5 py-2 text-xs font-semibold text-white transition-colors hover:bg-[var(--color-primary-hover)]"
        >
            <x-ui.material-icon name="play_circle" class="h-4 w-4" />
            <span>{{ __('ui.videos_all_channel_videos') }}</span>
        </a>
        <a
            href="{{ $channel['youtubeUrl'] }}"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex min-h-[40px] items-center gap-1.5 rounded-lg border border-[var(--color-border)] px-3.5 py-2 text-xs font-semibold text-[var(--color-text)] transition-colors hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]"
        >
            <span>{{ __('ui.videos_subscribe_channel') }}</span>
            <x-ui.material-icon name="open_in_new" class="h-3.5 w-3.5" />
        </a>
    </div>
</article>
