@props(['data', 'background', 'anchorId' => null, 'shell', 'isFirstHeading' => false])

@php
    $inverted = $background->isInverted();
    $headingTag = $isFirstHeading ? 'h1' : 'h2';
@endphp

<section
    @if ($anchorId) id="{{ $anchorId }}" @endif
    data-block-type="process_steps"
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

        @if (count($data['steps']) > 0)
            <ol class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach ($data['steps'] as $step)
                    <li class="relative p-6 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] shadow-xs">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-[var(--color-primary)] text-white text-sm font-bold mb-4">
                            {{ $step['step_number'] }}
                        </span>

                        <h3 class="text-lg font-bold text-[var(--color-text)] mb-2">
                            {{ $step['title'] }}
                        </h3>

                        @if ($step['description'] !== '')
                            <p class="text-sm text-[var(--color-text-muted)] leading-relaxed">
                                {{ $step['description'] }}
                            </p>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
</section>
