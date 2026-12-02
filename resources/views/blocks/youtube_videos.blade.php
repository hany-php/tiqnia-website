@props(['data', 'background', 'anchorId' => null, 'shell', 'isFirstHeading' => false])

@php
    $inverted = $background->isInverted();
    $headingTag = $isFirstHeading ? 'h1' : 'h2';
@endphp

<section
    @if ($anchorId) id="{{ $anchorId }}" @endif
    data-block-type="youtube_videos"
    class="w-full py-14 md:py-20 {{ $background->sectionClasses() }}"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if (($data['heading'] ?? '') !== '' || ($data['subheading'] ?? '') !== '')
            <div class="max-w-3xl mx-auto text-center mb-10">
                @if (($data['heading'] ?? '') !== '')
                    <{{ $headingTag }} @class([
                        'text-2xl sm:text-3xl lg:text-4xl font-bold mb-4',
                        'text-white' => $inverted,
                        'text-[var(--color-text)]' => ! $inverted,
                    ])>
                        {{ $data['heading'] }}
                    </{{ $headingTag }}>
                @endif

                @if (($data['subheading'] ?? '') !== '')
                    <p @class([
                        'text-base sm:text-lg leading-relaxed',
                        'text-slate-200' => $inverted,
                        'text-[var(--color-text-muted)]' => ! $inverted,
                    ])>
                        {{ $data['subheading'] }}
                    </p>
                @endif
            </div>
        @endif

        <x-videos.library-content :data="$data" :inverted="$inverted" />
    </div>
</section>
