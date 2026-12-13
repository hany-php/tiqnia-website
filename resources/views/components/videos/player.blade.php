@props(['video', 'eager' => false])
<div
    data-video-facade="true"
    data-video-embed-url="{{ $video['embedUrl'] }}"
    data-video-title="{{ $video['title'] }}"
    class="relative aspect-video w-full overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-black shadow-sm"
>
    <div class="relative h-full w-full">
        <img
            src="{{ $video['thumbnailHeroUrl'] }}"
            alt="{{ $video['title'] }}"
            width="1280"
            height="720"
            loading="{{ $eager ? 'eager' : 'lazy' }}"
            @if ($eager) fetchpriority="high" @endif
            decoding="async"
            class="block h-full w-full object-cover"
        >
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent"></div>
        <button
            type="button"
            data-video-play
            aria-label="{{ __('ui.videos_play_label', ['title' => $video['title']]) }}"
            class="group absolute inset-0 flex cursor-pointer items-center justify-center focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-primary)]"
        >
            <span class="flex h-16 w-16 items-center justify-center rounded-full bg-[var(--color-primary)] text-white shadow-lg transition-transform group-hover:scale-110">
                <x-ui.material-icon name="play_arrow" class="h-8 w-8" />
            </span>
        </button>
        @if (! empty($video['durationFormatted']))
            <span class="pointer-events-none absolute bottom-3 end-3 rounded-md bg-black/80 px-2 py-0.5 text-xs font-semibold text-white">
                {{ $video['durationFormatted'] }}
            </span>
        @endif
    </div>
</div>
