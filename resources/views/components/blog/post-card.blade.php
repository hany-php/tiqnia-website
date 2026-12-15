@props(['post', 'showReadingTime' => true, 'eager' => false])

<article class="group flex flex-col overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] transition-all hover:border-[var(--color-primary)] hover:shadow-md">
    <a href="{{ $post['url'] }}" class="relative block aspect-video overflow-hidden bg-slate-900">
        <img
            src="{{ $post['coverUrl'] }}"
            alt="{{ $post['title'] }}"
            width="640"
            height="360"
            @if ($eager) fetchpriority="high" @else loading="lazy" @endif
            decoding="async"
            class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
        >
        @if (! empty($post['categoryName']))
            <span class="absolute top-3 start-3 inline-flex items-center rounded-full bg-slate-950/80 px-3 py-1 text-xs font-semibold text-white">
                {{ $post['categoryName'] }}
            </span>
        @endif
    </a>

    <div class="flex flex-1 flex-col p-5">
        <div class="mb-2.5 flex flex-wrap items-center gap-3 text-xs text-[var(--color-text-muted)]">
            @if (! empty($post['publishedAtHuman']))
                <span class="inline-flex items-center gap-1">
                    <x-ui.material-icon name="calendar_today" class="h-3.5 w-3.5 shrink-0" />
                    <time datetime="{{ $post['publishedAtIso'] }}" dir="ltr">{{ $post['publishedAtHuman'] }}</time>
                </span>
            @endif
            @if ($showReadingTime)
                <span class="inline-flex items-center gap-1">
                    <x-ui.material-icon name="schedule" class="h-3.5 w-3.5 shrink-0" />
                    <span>{{ __('ui.blog_reading_time', ['minutes' => $post['readingTimeMinutes']]) }}</span>
                </span>
            @endif
        </div>

        <h3 class="text-lg font-bold text-[var(--color-text)] leading-snug line-clamp-2 mb-2">
            <a href="{{ $post['url'] }}" class="hover:text-[var(--color-primary)] transition-colors">
                {{ $post['title'] }}
            </a>
        </h3>

        @if (! empty($post['excerpt']))
            <p class="text-sm text-[var(--color-text-muted)] leading-relaxed line-clamp-3 mb-4">
                {{ $post['excerpt'] }}
            </p>
        @endif

        <div class="mt-auto pt-3 border-t border-[var(--color-border)] flex items-center justify-between gap-2">
            <a
                href="{{ $post['url'] }}"
                class="inline-flex min-h-[40px] items-center gap-1.5 text-sm font-semibold text-[var(--color-primary)] hover:underline"
            >
                <span>{{ __('ui.blog_read_more') }}<span class="sr-only">: {{ $post['title'] }}</span></span>
                <x-ui.material-icon name="arrow_forward" class="h-4 w-4 shrink-0" />
            </a>
        </div>
    </div>
</article>
