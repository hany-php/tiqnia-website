@props([
    'video',
    'showDescription' => true,
    'showDate' => true,
    'playInline' => false,
    'eager' => false,
])
<article
    @if ($playInline) x-data="{ playing: false }" @endif
    class="tiqnia-card flex flex-col justify-between overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] shadow-xs transition-colors hover:border-[var(--color-primary)]"
>
    <div>
        @if ($playInline)
            <div class="relative aspect-video w-full overflow-hidden bg-black">
                <template x-if="!playing">
                    <div class="relative h-full w-full">
                        <img
                            src="{{ $video['thumbnailUrl'] }}"
                            alt="{{ $video['title'] }}"
                            width="640"
                            height="360"
                            loading="{{ $eager ? 'eager' : 'lazy' }}"
                            @if ($eager) fetchpriority="high" @endif
                            decoding="async"
                            class="h-full w-full object-cover"
                        >
                        <button
                            type="button"
                            @click="playing = true"
                            aria-label="{{ __('ui.videos_play_label', ['title' => $video['title']]) }}"
                            class="group absolute inset-0 flex items-center justify-center bg-black/25 transition-colors hover:bg-black/40"
                        >
                            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[var(--color-primary)] text-white shadow-md transition-transform group-hover:scale-110">
                                <x-ui.material-icon name="play_arrow" class="h-6 w-6" />
                            </span>
                        </button>
                        @if (! empty($video['durationFormatted']))
                            <span class="absolute bottom-2 end-2 rounded bg-black/80 px-1.5 py-0.5 text-xs font-semibold text-white">
                                {{ $video['durationFormatted'] }}
                            </span>
                        @endif
                    </div>
                </template>
                <template x-if="playing">
                    <iframe
                        src="{{ $video['embedUrl'] }}?autoplay=1&rel=0"
                        title="{{ $video['title'] }}"
                        loading="lazy"
                        referrerpolicy="strict-origin-when-cross-origin"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowfullscreen
                        class="h-full w-full border-0"
                    ></iframe>
                </template>
            </div>
        @else
            <a href="{{ $video['url'] }}" class="group relative block aspect-video w-full overflow-hidden bg-black">
                <img
                    src="{{ $video['thumbnailUrl'] }}"
                    alt="{{ $video['title'] }}"
                    width="640"
                    height="360"
                    loading="{{ $eager ? 'eager' : 'lazy' }}"
                    @if ($eager) fetchpriority="high" @endif
                    decoding="async"
                    class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                >
                <div class="absolute inset-0 flex items-center justify-center bg-black/20 transition-colors group-hover:bg-black/35">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[var(--color-primary)] text-white shadow-md transition-transform group-hover:scale-110">
                        <x-ui.material-icon name="play_arrow" class="h-6 w-6" />
                    </span>
                </div>
                @if (! empty($video['isShort']))
                    <span class="absolute top-2 start-2 rounded bg-[var(--color-primary)] px-2 py-0.5 text-xs font-semibold text-white">
                        Short
                    </span>
                @endif
                @if (! empty($video['durationFormatted']))
                    <span class="absolute bottom-2 end-2 rounded bg-black/80 px-1.5 py-0.5 text-xs font-semibold text-white">
                        {{ $video['durationFormatted'] }}
                    </span>
                @endif
            </a>
        @endif

        <div class="p-4 sm:p-5">
            <div class="mb-2 flex flex-wrap items-center justify-between gap-2 text-xs text-[var(--color-text-muted)]">
                @if (! empty($video['channelTitle']) && ! empty($video['channelUrl']))
                    <a
                        href="{{ $video['channelUrl'] }}"
                        class="inline-flex items-center gap-1.5 font-semibold text-[var(--color-primary)] hover:underline"
                    >
                        <x-ui.material-icon name="tv" class="h-3.5 w-3.5" />
                        <span>{{ $video['channelTitle'] }}</span>
                    </a>
                @endif

                @if ($showDate && ! empty($video['publishedAtHuman']))
                    <span class="inline-flex items-center gap-1">
                        <x-ui.material-icon name="schedule" class="h-3.5 w-3.5" />
                        <span>{{ $video['publishedAtHuman'] }}</span>
                    </span>
                @endif
            </div>

            <h3 class="text-base font-bold leading-snug text-[var(--color-text)]">
                <a href="{{ $video['url'] }}" class="hover:text-[var(--color-primary)] transition-colors">
                    {{ $video['title'] }}
                </a>
            </h3>

            @if ($showDescription && ! empty($video['descriptionExcerpt']))
                <p class="mt-2 line-clamp-2 text-sm text-[var(--color-text-muted)] leading-relaxed">
                    {{ $video['descriptionExcerpt'] }}
                </p>
            @endif
        </div>
    </div>
</article>
