@props(['data', 'background', 'anchorId' => null, 'shell', 'isFirstHeading' => false])

@php
    $inverted = $background->isInverted();
    $imageAtStart = ($data['image_position'] ?? 'end') === 'start';
    $headingTag = $isFirstHeading ? 'h1' : 'h2';
@endphp

<section
    @if ($anchorId) id="{{ $anchorId }}" @endif
    data-block-type="about_split"
    class="w-full py-14 md:py-20 {{ $background->sectionClasses() }}"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
            <div @class([
                'lg:col-span-7 space-y-5',
                'lg:order-2' => $imageAtStart,
            ])>
                @if ($data['eyebrow'] !== '')
                    <span @class([
                        'inline-flex items-center gap-2 px-3.5 py-1 rounded-full text-xs font-semibold uppercase tracking-wider',
                        'bg-white/15 text-white' => $inverted,
                        'bg-[var(--color-accent-tint)] text-[var(--color-accent-text)] border border-[var(--color-accent-border)]' => ! $inverted,
                    ])>
                        <x-ui.material-icon name="info" class="w-4 h-4 shrink-0" />
                        <span>{{ $data['eyebrow'] }}</span>
                    </span>
                @endif

                @if ($data['heading'] !== '')
                    <{{ $headingTag }} @class([
                        'text-2xl sm:text-3xl lg:text-4xl font-bold leading-tight',
                        'text-white' => $inverted,
                        'text-[var(--color-text)]' => ! $inverted,
                    ])>
                        {{ $data['heading'] }}
                    </{{ $headingTag }}>
                @endif

                @if (count($data['paragraphs']) > 0)
                    <div @class([
                        'space-y-4 text-base sm:text-lg leading-relaxed',
                        'text-slate-200' => $inverted,
                        'text-[var(--color-text-muted)]' => ! $inverted,
                    ])>
                        @foreach ($data['paragraphs'] as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach
                    </div>
                @endif

                @if (count($data['highlights']) > 0)
                    <ul class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                        @foreach ($data['highlights'] as $highlight)
                            <li class="flex items-start gap-2.5 text-sm sm:text-base font-medium">
                                <x-ui.material-icon
                                    name="check_circle"
                                    @class([
                                        'w-5 h-5 shrink-0 mt-0.5',
                                        'text-sky-300' => $inverted,
                                        'text-[var(--color-primary)]' => ! $inverted,
                                    ])
                                />
                                <span>{{ $highlight }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div @class([
                'lg:col-span-5',
                'lg:order-1' => $imageAtStart,
            ])>
                @if ($data['image'] !== null)
                    <div class="overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] shadow-md">
                        <img
                            src="{{ $data['image'] }}"
                            alt="{{ $data['heading'] }}"
                            loading="lazy"
                            width="560"
                            height="400"
                            class="w-full h-auto object-cover"
                        >
                    </div>
                @else
                    <div @class([
                        'p-6 sm:p-8 rounded-[var(--radius-card)] border space-y-4 shadow-xs',
                        'bg-white/10 border-white/20 text-white' => $inverted,
                        'bg-[var(--color-surface-card)] border-[var(--color-border)] text-[var(--color-text)]' => ! $inverted,
                    ])>
                        <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-[var(--color-accent-tint)] text-[var(--color-primary)]">
                            <x-ui.material-icon name="handshake" class="w-6 h-6" />
                        </div>
                        <h3 class="text-xl font-bold">{{ $shell->companyName }}</h3>
                        <p @class([
                            'text-sm leading-relaxed',
                            'text-slate-200' => $inverted,
                            'text-[var(--color-text-muted)]' => ! $inverted,
                        ])>
                            {{ $shell->tagline }}
                        </p>
                        <div class="pt-2 space-y-2 text-sm">
                            <p class="flex items-center gap-2">
                                <x-ui.material-icon name="location_on" class="w-4 h-4 shrink-0 text-[var(--color-primary)]" />
                                <span>{{ $shell->address }}</span>
                            </p>
                            <p class="flex items-center gap-2">
                                <x-ui.material-icon name="schedule" class="w-4 h-4 shrink-0 text-[var(--color-primary)]" />
                                <span>{{ $shell->workingHours }}</span>
                            </p>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
