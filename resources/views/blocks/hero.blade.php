@props(['data', 'background', 'anchorId' => null, 'shell', 'isFirstHeading' => false])

@php
    $inverted = $background->isInverted();
    $isSplit = ($data['layout'] ?? 'centered') === 'split';
    $headingTag = $isFirstHeading ? 'h1' : 'h2';
@endphp

<section
    @if ($anchorId) id="{{ $anchorId }}" @endif
    data-block-type="hero"
    class="w-full py-14 md:py-24 {{ $background->sectionClasses() }}"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div @class([
            'grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center' => $isSplit,
            'max-w-4xl mx-auto text-center' => ! $isSplit,
        ])>
            <div @class([
                'lg:col-span-7 text-start' => $isSplit,
            ])>
                @if ($data['badge'] !== '')
                    <span @class([
                        'inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-sm font-medium border mb-6',
                        'bg-white/15 text-white border-white/25' => $inverted,
                        'bg-[var(--color-accent-tint)] text-[var(--color-accent-text)] border-[var(--color-accent-border)]' => ! $inverted,
                    ])>
                        <x-ui.material-icon name="verified" class="w-4 h-4 shrink-0" />
                        <span>{{ $data['badge'] }}</span>
                    </span>
                @endif

                <{{ $headingTag }} @class([
                    'text-3xl sm:text-4xl lg:text-5xl font-bold leading-tight mb-6',
                    'text-white' => $inverted,
                    'text-[var(--color-text)]' => ! $inverted,
                ])>
                    {{ $data['heading'] }}
                    @if ($data['highlight_text'] !== '')
                        <span @class([
                            'block mt-2',
                            'text-sky-200' => $inverted,
                            'text-[var(--color-primary)]' => ! $inverted,
                        ])>
                            {{ $data['highlight_text'] }}
                        </span>
                    @endif
                </{{ $headingTag }}>

                @if ($data['subheading'] !== '')
                    <p @class([
                        'text-lg sm:text-xl leading-relaxed mb-8',
                        'max-w-2xl mx-auto' => ! $isSplit,
                        'text-slate-200' => $inverted,
                        'text-[var(--color-text-muted)]' => ! $inverted,
                    ])>
                        {{ $data['subheading'] }}
                    </p>
                @endif

                <div @class([
                    'flex flex-wrap items-center gap-4',
                    'justify-center' => ! $isSplit,
                ])>
                    @if ($data['primary_cta_label'] !== '')
                        <a
                            href="{{ $data['primary_cta_url'] ?? $shell->whatsappHref }}"
                            class="inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-3 rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] text-white font-semibold shadow-sm transition-colors"
                        >
                            <span>{{ $data['primary_cta_label'] }}</span>
                            <x-ui.material-icon name="arrow_forward" class="w-5 h-5 shrink-0" />
                        </a>
                    @endif

                    @if ($data['secondary_cta_label'] !== '')
                        <a
                            href="{{ $data['secondary_cta_url'] ?? $shell->phoneHref }}"
                            @class([
                                'inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-3 rounded-[var(--radius-card)] border font-semibold transition-colors',
                                'border-white/40 text-white hover:bg-white/10' => $inverted,
                                'border-[var(--color-secondary-dark)] text-[var(--color-secondary-dark)] hover:bg-[var(--color-surface-card)]' => ! $inverted,
                            ])
                        >
                            <x-ui.material-icon name="call" class="w-5 h-5 shrink-0" />
                            <span>{{ $data['secondary_cta_label'] }}</span>
                        </a>
                    @endif
                </div>
            </div>

            @if ($isSplit)
                <div class="lg:col-span-5">
                    @if ($data['image'] !== null)
                        <div class="overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] shadow-lg">
                            <img
                                src="{{ $data['image'] }}"
                                alt="{{ $data['heading'] }}"
                                fetchpriority="high"
                                width="640"
                                height="440"
                                class="w-full h-auto object-cover"
                            >
                        </div>
                    @else
                        <div @class([
                            'p-6 sm:p-8 rounded-[var(--radius-card)] border shadow-md space-y-5',
                            'bg-white/10 border-white/20 text-white' => $inverted,
                            'bg-[var(--color-surface-card)] border-[var(--color-border)] text-[var(--color-text)]' => ! $inverted,
                        ])>
                            <div class="flex items-center gap-4 pb-4 border-b border-[var(--color-border)]/60">
                                <img
                                    src="{{ $shell->logoUrl }}"
                                    alt="{{ $shell->companyName }}"
                                    fetchpriority="high"
                                    width="56"
                                    height="56"
                                    class="w-14 h-14 object-contain rounded-xl"
                                >
                                <div>
                                    <p class="font-bold text-lg">{{ $shell->companyName }}</p>
                                    <p @class([
                                        'text-sm',
                                        'text-slate-200' => $inverted,
                                        'text-[var(--color-text-muted)]' => ! $inverted,
                                    ])>{{ $shell->address }}</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3 text-sm">
                                <div class="flex items-center gap-2.5 p-3 rounded-lg bg-[var(--color-surface)] text-[var(--color-text)]">
                                    <x-ui.material-icon name="computer" class="w-5 h-5 text-[var(--color-primary)]" />
                                    <span class="font-medium">{{ __('ui.track_hardware') }}</span>
                                </div>
                                <div class="flex items-center gap-2.5 p-3 rounded-lg bg-[var(--color-surface)] text-[var(--color-text)]">
                                    <x-ui.material-icon name="videocam" class="w-5 h-5 text-[var(--color-primary)]" />
                                    <span class="font-medium">{{ __('ui.track_cctv') }}</span>
                                </div>
                                <div class="flex items-center gap-2.5 p-3 rounded-lg bg-[var(--color-surface)] text-[var(--color-text)]">
                                    <x-ui.material-icon name="local_fire_department" class="w-5 h-5 text-[var(--color-primary)]" />
                                    <span class="font-medium">{{ __('ui.track_fire') }}</span>
                                </div>
                                <div class="flex items-center gap-2.5 p-3 rounded-lg bg-[var(--color-surface)] text-[var(--color-text)]">
                                    <x-ui.material-icon name="code" class="w-5 h-5 text-[var(--color-primary)]" />
                                    <span class="font-medium">{{ __('ui.track_software') }}</span>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</section>
