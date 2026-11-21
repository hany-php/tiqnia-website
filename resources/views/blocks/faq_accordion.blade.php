@props(['data', 'background', 'anchorId' => null, 'shell', 'isFirstHeading' => false, 'blockIndex' => 0])

@php
    $inverted = $background->isInverted();
    $headingTag = $isFirstHeading ? 'h1' : 'h2';
    $headingId = 'faq-heading-'.$blockIndex;
@endphp

<section
    @if ($anchorId) id="{{ $anchorId }}" @endif
    aria-labelledby="{{ $headingId }}"
    data-block-type="faq_accordion"
    class="w-full py-14 md:py-20 {{ $background->sectionClasses() }}"
>
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-10">
            <{{ $headingTag }} id="{{ $headingId }}" @class([
                'text-2xl sm:text-3xl lg:text-4xl font-bold mb-4',
                'text-white' => $inverted,
                'text-[var(--color-text)]' => ! $inverted,
            ])>
                {{ $data['heading'] !== '' ? $data['heading'] : __('ui.block_faq_accordion') }}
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

        @if (count($data['items']) > 0)
            <div class="space-y-3">
                @foreach ($data['items'] as $faq)
                    <details class="tiqnia-accordion-item rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)]">
                        <summary class="tiqnia-accordion-summary px-5 py-4 text-base font-bold text-[var(--color-text)]">
                            {{ $faq['question'] }}
                        </summary>
                        <div class="px-5 pb-4 pt-1 text-sm sm:text-base text-[var(--color-text-muted)] leading-relaxed border-t border-[var(--color-border)]/60">
                            <p>{{ $faq['answer'] }}</p>
                        </div>
                    </details>
                @endforeach
            </div>
        @endif
    </div>
</section>
