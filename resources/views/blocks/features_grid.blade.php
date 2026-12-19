@props(['data', 'background', 'anchorId' => null, 'shell', 'isFirstHeading' => false])

@php
    $inverted = $background->isInverted();
    $headingTag = $isFirstHeading ? 'h1' : 'h2';
    $gridColsClass = match ((int) ($data['columns'] ?? 3)) {
        2 => 'grid-cols-1 md:grid-cols-2',
        4 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
        default => 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3',
    };
@endphp

<section
    @if ($anchorId) id="{{ $anchorId }}" @endif
    data-block-type="features_grid"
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

        @if (count($data['items']) > 0)
            <div class="grid {{ $gridColsClass }} gap-6">
                @foreach ($data['items'] as $item)
                    <div class="p-6 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] shadow-xs">
                        <div class="inline-flex items-center justify-center w-11 h-11 rounded-xl bg-[var(--color-accent-tint)] text-[var(--color-primary-text)] mb-4">
                            <x-ui.material-icon :name="$item['icon']" class="w-6 h-6" />
                        </div>

                        <h3 class="text-lg font-bold text-[var(--color-text)] mb-2">
                            {{ $item['title'] }}
                        </h3>

                        @if ($item['description'] !== '')
                            <p class="text-sm text-[var(--color-text-muted)] leading-relaxed">
                                {{ $item['description'] }}
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
