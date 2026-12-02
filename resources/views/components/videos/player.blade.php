@props(['video', 'eager' => false])
<div
    x-data="{ loaded: false }"
    data-video-facade="true"
    class="relative aspect-video w-full overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-black shadow-sm"
>
    <template x-if="!loaded">
        <div class="relative h-full w-full">
            <img
                src="{{ $video['thumbnailHeroUrl'] }}"
                alt="{{ $video['title'] }}"
                width="1280"
                height="720"
                loading="{{ $eager ? 'eager' : 'lazy' }}"
                @if ($eager) fetchpriority="high" @endif
                decoding="async"
                class="h-full w-full object-cover"
            >
            <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent"></div>
            <button
                type="button"
                @click="loaded = true"
                aria-label="{{ __('ui.videos_play_label', ['title' => $video['title']]) }}"
                class="group absolute inset-0 flex items-center justify-center focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-primary)]"
            >
                <span class="flex h-16 w-16 items-center justify-center rounded-full bg-[var(--color-primary)] text-white shadow-lg transition-transform group-hover:scale-110">
                    <x-ui.material-icon name="play_arrow" class="h-8 w-8" />
                </span>
            </button>
            @if (! empty($video['durationFormatted']))
                <span class="absolute bottom-3 end-3 rounded-md bg-black/80 px-2 py-0.5 text-xs font-semibold text-white">
                    {{ $video['durationFormatted'] }}
                </span>
            @endif
        </div>
    </template>

    <template x-if="loaded">
        <iframe
            src="{{ $video['embedUrl'] }}?autoplay=1&rel=0"
            title="{{ $video['title'] }}"
            loading="lazy"
            referrerpolicy="strict-origin-when-cross-origin"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
            allowfullscreen
            class="h-full w-full border-0"
        ></iframe>
    </template>
</div>
