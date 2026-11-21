@props(['data', 'background', 'anchorId' => null, 'shell', 'isFirstHeading' => false, 'blockIndex' => 0])

@php
    $inverted = $background->isInverted();
    $headingTag = $isFirstHeading ? 'h1' : 'h2';
    $isCarousel = ($data['layout'] ?? 'grid') === 'carousel';
    $headingId = 'gallery-heading-'.$blockIndex;
    $images = $data['images'];
    $totalSlides = count($images);
@endphp

<section
    @if ($anchorId) id="{{ $anchorId }}" @endif
    aria-labelledby="{{ $headingId }}"
    @if ($isCarousel)
        aria-roledescription="carousel"
        data-tiqnia-carousel
    @endif
    data-block-type="media_gallery"
    class="w-full py-14 md:py-20 {{ $background->sectionClasses() }}"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-3xl mx-auto text-center mb-10">
            <{{ $headingTag }} id="{{ $headingId }}" @class([
                'text-2xl sm:text-3xl lg:text-4xl font-bold mb-4',
                'text-white' => $inverted,
                'text-[var(--color-text)]' => ! $inverted,
            ])>
                {{ $data['heading'] !== '' ? $data['heading'] : __('ui.block_media_gallery') }}
            </{{ $headingTag }}>

            @if ($data['subheading'] !== '')
                <p @class([
                    'text-base sm:text-lg leading-relaxed',
                    'text-slate-200' => $inverted,
                    'text-[var(--color-text-muted)]' => ! $inverted,
                ])>
                    {{ $data['subheading'] }}
                </p>
            @endif
        </div>

        @if ($totalSlides > 0)
            @if ($isCarousel)
                <div class="space-y-4">
                    <div class="flex items-center justify-end gap-2">
                        <button
                            type="button"
                            data-carousel-prev
                            aria-label="{{ __('ui.carousel_previous') }}"
                            class="inline-flex items-center justify-center min-h-[44px] min-w-[44px] rounded-lg border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] hover:border-[var(--color-primary)] transition-colors"
                        >
                            <x-ui.material-icon name="chevron_left" class="w-5 h-5" />
                        </button>
                        <button
                            type="button"
                            data-carousel-next
                            aria-label="{{ __('ui.carousel_next') }}"
                            class="inline-flex items-center justify-center min-h-[44px] min-w-[44px] rounded-lg border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] hover:border-[var(--color-primary)] transition-colors"
                        >
                            <x-ui.material-icon name="chevron_right" class="w-5 h-5" />
                        </button>
                    </div>

                    <div
                        class="tiqnia-carousel-track"
                        tabindex="0"
                        role="group"
                        aria-label="{{ $data['heading'] !== '' ? $data['heading'] : __('ui.block_media_gallery') }}"
                    >
                        @foreach ($images as $image)
                            @php
                                $slideLabel = __('ui.carousel_slide_of', [
                                    'current' => $loop->iteration,
                                    'total' => $totalSlides,
                                ]);
                            @endphp
                            <figure
                                role="group"
                                aria-roledescription="slide"
                                aria-label="{{ $slideLabel }}"
                                data-slide-index="{{ $loop->index }}"
                                data-slide-label="{{ $slideLabel }}"
                                class="tiqnia-carousel-slide rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] overflow-hidden p-4"
                            >
                                <img
                                    src="{{ $image['url'] }}"
                                    alt="{{ $image['alt'] !== '' ? $image['alt'] : $slideLabel }}"
                                    @if (! $loop->first)
                                        loading="lazy"
                                        fetchpriority="low"
                                    @endif
                                    width="800"
                                    height="450"
                                    class="w-full h-56 sm:h-72 object-contain rounded-lg bg-[var(--color-surface)]"
                                >
                                @if ($image['caption'] !== '')
                                    <figcaption class="pt-3 text-sm font-medium text-center text-[var(--color-text-muted)]">
                                        {{ $image['caption'] }}
                                    </figcaption>
                                @endif
                            </figure>
                        @endforeach
                    </div>

                    <p class="sr-only" role="status" aria-live="polite" data-carousel-status></p>

                    @if ($totalSlides > 1)
                        <nav class="tiqnia-carousel-markers flex items-center justify-center gap-2" aria-label="{{ __('ui.carousel_choose_slide') }}">
                            @foreach ($images as $image)
                                <button
                                    type="button"
                                    data-carousel-marker="{{ $loop->index }}"
                                    aria-label="{{ __('ui.carousel_go_to_slide', ['number' => $loop->iteration]) }}"
                                    aria-current="{{ $loop->first ? 'true' : 'false' }}"
                                    class="tiqnia-carousel-marker"
                                >
                                    <span class="tiqnia-carousel-marker-dot"></span>
                                </button>
                            @endforeach
                        </nav>
                    @endif
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($images as $image)
                        <figure class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] overflow-hidden p-4 shadow-xs">
                            <img
                                src="{{ $image['url'] }}"
                                alt="{{ $image['alt'] !== '' ? $image['alt'] : ($data['heading'] ?: $shell->companyName) }}"
                                loading="lazy"
                                width="480"
                                height="320"
                                class="w-full h-48 object-contain rounded-lg bg-[var(--color-surface)]"
                            >
                            @if ($image['caption'] !== '')
                                <figcaption class="pt-3 text-sm font-medium text-center text-[var(--color-text-muted)]">
                                    {{ $image['caption'] }}
                                </figcaption>
                            @endif
                        </figure>
                    @endforeach
                </div>
            @endif
        @endif
    </div>
</section>
