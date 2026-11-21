@props(['data', 'background', 'anchorId' => null, 'shell', 'isFirstHeading' => false])

@php
    $inverted = $background->isInverted();
    $headingTag = $isFirstHeading ? 'h1' : 'h2';
@endphp

@if (count($data['items']) > 0)
    <section
        @if ($anchorId) id="{{ $anchorId }}" @endif
        data-block-type="testimonials"
        class="w-full py-14 md:py-20 {{ $background->sectionClasses() }}"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-3xl mx-auto text-center mb-12">
                @if ($data['heading'] !== '')
                    <{{ $headingTag }} @class([
                        'text-2xl sm:text-3xl lg:text-4xl font-bold mb-4',
                        'text-white' => $inverted,
                        'text-[var(--color-text)]' => ! $inverted,
                    ])>
                        {{ $data['heading'] }}
                    </{{ $headingTag }}>
                @endif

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

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($data['items'] as $testimonial)
                    <blockquote class="flex flex-col justify-between p-6 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] shadow-xs">
                        <p class="text-base text-[var(--color-text)] leading-relaxed mb-4">
                            &ldquo;{{ $testimonial['quote'] }}&rdquo;
                        </p>
                        <footer class="pt-4 border-t border-[var(--color-border)]">
                            <p class="font-bold text-sm text-[var(--color-primary)]">{{ $testimonial['author'] }}</p>
                            @if ($testimonial['role'] !== '')
                                <p class="text-xs text-[var(--color-text-muted)]">{{ $testimonial['role'] }}</p>
                            @endif
                        </footer>
                    </blockquote>
                @endforeach
            </div>
        </div>
    </section>
@endif
