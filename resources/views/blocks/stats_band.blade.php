@props(['data', 'background', 'anchorId' => null, 'shell', 'isFirstHeading' => false])

@php
    $inverted = $background->isInverted();
    $headingTag = $isFirstHeading ? 'h1' : 'h2';
@endphp

<section
    @if ($anchorId) id="{{ $anchorId }}" @endif
    data-block-type="stats_band"
    class="w-full py-12 md:py-16 {{ $background->sectionClasses() }}"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
        @if ($data['heading'] !== '')
            <div class="text-center">
                <{{ $headingTag }} @class([
                    'text-xl sm:text-2xl font-bold',
                    'text-white' => $inverted,
                    'text-[var(--color-text)]' => ! $inverted,
                ])>
                    {{ $data['heading'] }}
                </{{ $headingTag }}>
            </div>
        @endif

        @if (count($data['stats']) > 0)
            <dl class="grid grid-cols-2 lg:grid-cols-4 gap-6 text-center">
                @foreach ($data['stats'] as $stat)
                    <div @class([
                        'p-6 rounded-[var(--radius-card)] border',
                        'bg-white/10 border-white/20 text-white' => $inverted,
                        'bg-[var(--color-surface-card)] border-[var(--color-border)] text-[var(--color-text)]' => ! $inverted,
                    ])>
                        @php
                            $statValue = trim((string) ($stat['value'] ?? ''));
                            $statSuffix = trim((string) ($stat['suffix'] ?? ''));
                            $isWordSuffix = $statSuffix !== '' && preg_match('/^\p{L}/u', $statSuffix) === 1;
                        @endphp
                        <dd @class([
                            'text-3xl sm:text-4xl font-extrabold tracking-tight mb-1',
                            'text-white' => $inverted,
                            'text-[var(--color-primary-text)]' => ! $inverted,
                        ]) @if (! $isWordSuffix) dir="ltr" @endif>
                            {{ $statValue }}@if ($isWordSuffix) {{ $statSuffix }}@else{{ $statSuffix }}@endif
                        </dd>
                        <dt @class([
                            'text-sm font-medium',
                            'text-slate-200' => $inverted,
                            'text-[var(--color-text-muted)]' => ! $inverted,
                        ])>
                            {{ $stat['label'] }}
                        </dt>
                    </div>
                @endforeach
            </dl>
        @endif

        @if (count($data['partner_logos']) > 0)
            <div class="pt-4 border-t border-[var(--color-border)]/40">
                <ul class="flex flex-wrap items-center justify-center gap-3 sm:gap-4">
                    @foreach ($data['partner_logos'] as $partner)
                        <li @class([
                            'inline-flex items-center px-4 py-2 rounded-full text-xs sm:text-sm font-semibold border',
                            'bg-white/10 border-white/20 text-white' => $inverted,
                            'bg-[var(--color-surface-card)] border-[var(--color-border)] text-[var(--color-text-muted)]' => ! $inverted,
                        ])>
                            {{ $partner['name'] }}
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</section>
