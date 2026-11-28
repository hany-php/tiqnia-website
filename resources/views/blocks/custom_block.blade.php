@props(['data', 'background', 'anchorId' => null, 'shell', 'isFirstHeading' => false])

@php
    $inverted = $background->isInverted();
    $headingTag = $isFirstHeading ? 'h1' : 'h2';
    $layout = (string) ($data['layout'] ?? 'text_only');
    $paragraphs = is_array($data['paragraphs'] ?? null) ? $data['paragraphs'] : [];
    $items = is_array($data['items'] ?? null) ? $data['items'] : [];
    $image = is_string($data['image'] ?? null) ? $data['image'] : null;
    $isSplit = in_array($layout, ['split_start', 'split_end'], true) && $image !== null;
    $isCentered = in_array($layout, ['centered_banner', 'cards_grid'], true);
@endphp

<section
    @if ($anchorId) id="{{ $anchorId }}" @endif
    data-block-type="custom_block"
    @if (! empty($data['key'])) data-custom-block-key="{{ $data['key'] }}" @endif
    class="w-full py-14 md:py-20 {{ $background->sectionClasses() }}"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if ($isSplit)
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 lg:gap-14 items-center">
                <div @class(['lg:order-2' => $layout === 'split_start'])>
                    @if (($data['eyebrow'] ?? '') !== '')
                        <p @class([
                            'text-xs sm:text-sm font-bold uppercase tracking-wider mb-3',
                            'text-sky-200' => $inverted,
                            'text-[var(--color-secondary-dark)]' => ! $inverted,
                        ])>
                            {{ $data['eyebrow'] }}
                        </p>
                    @endif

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
                            'text-base sm:text-lg leading-relaxed mb-4',
                            'text-slate-200' => $inverted,
                            'text-[var(--color-text-muted)]' => ! $inverted,
                        ])>
                            {{ $data['subheading'] }}
                        </p>
                    @endif

                    @foreach ($paragraphs as $paragraph)
                        <p @class([
                            'text-sm sm:text-base leading-relaxed mb-3.5',
                            'text-slate-100' => $inverted,
                            'text-[var(--color-text-muted)]' => ! $inverted,
                        ])>
                            {{ $paragraph }}
                        </p>
                    @endforeach

                    @if (count($items) > 0)
                        <ul class="mt-5 space-y-3">
                            @foreach ($items as $item)
                                <li class="flex items-start gap-3">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-[var(--color-accent-tint)] text-[var(--color-primary)] shrink-0 mt-0.5">
                                        <x-ui.material-icon :name="$item['icon']" class="w-4 h-4" />
                                    </span>
                                    <div>
                                        <p @class(['font-semibold text-sm sm:text-base', 'text-white' => $inverted, 'text-[var(--color-text)]' => ! $inverted])>
                                            {{ $item['title'] }}
                                        </p>
                                        @if ($item['description'] !== '')
                                            <p @class(['text-xs sm:text-sm leading-relaxed', 'text-slate-200' => $inverted, 'text-[var(--color-text-muted)]' => ! $inverted])>
                                                {{ $item['description'] }}
                                            </p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if (($data['cta_label'] ?? '') !== '' && ! empty($data['cta_url']))
                        <div class="mt-7 flex flex-wrap items-center gap-3">
                            <a
                                href="{{ $data['cta_url'] }}"
                                class="inline-flex items-center justify-center gap-2 min-h-[44px] px-6 py-3 rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] text-sm font-semibold text-white transition-colors"
                            >
                                <span>{{ $data['cta_label'] }}</span>
                                <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
                            </a>

                            @if (($data['secondary_cta_label'] ?? '') !== '' && ! empty($data['secondary_cta_url']))
                                <a
                                    href="{{ $data['secondary_cta_url'] }}"
                                    @class([
                                        'inline-flex items-center justify-center gap-2 min-h-[44px] px-6 py-3 rounded-[var(--radius-card)] border text-sm font-semibold transition-colors',
                                        'border-white/30 text-white hover:bg-white/10' => $inverted,
                                        'border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] hover:border-[var(--color-primary)]' => ! $inverted,
                                    ])
                                >
                                    <span>{{ $data['secondary_cta_label'] }}</span>
                                </a>
                            @endif
                        </div>
                    @endif
                </div>

                <div @class(['lg:order-1' => $layout === 'split_start'])>
                    <img
                        src="{{ $image }}"
                        alt="{{ $data['heading'] ?: ($data['eyebrow'] ?? '') }}"
                        loading="lazy"
                        class="w-full h-auto rounded-[var(--radius-card)] border border-[var(--color-border)] shadow-md object-cover"
                    >
                </div>
            </div>
        @else
            <div @class(['max-w-3xl mx-auto text-center' => $isCentered, 'max-w-4xl' => ! $isCentered])>
                @if (($data['eyebrow'] ?? '') !== '')
                    <p @class([
                        'text-xs sm:text-sm font-bold uppercase tracking-wider mb-3',
                        'text-sky-200' => $inverted,
                        'text-[var(--color-secondary-dark)]' => ! $inverted,
                    ])>
                        {{ $data['eyebrow'] }}
                    </p>
                @endif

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
                        'text-base sm:text-lg leading-relaxed mb-4',
                        'text-slate-200' => $inverted,
                        'text-[var(--color-text-muted)]' => ! $inverted,
                    ])>
                        {{ $data['subheading'] }}
                    </p>
                @endif

                @foreach ($paragraphs as $paragraph)
                    <p @class([
                        'text-sm sm:text-base leading-relaxed mb-3.5',
                        'text-slate-100' => $inverted,
                        'text-[var(--color-text-muted)]' => ! $inverted,
                    ])>
                        {{ $paragraph }}
                    </p>
                @endforeach

                @if ($image !== null)
                    <div class="mt-6">
                        <img
                            src="{{ $image }}"
                            alt="{{ $data['heading'] ?: ($data['eyebrow'] ?? '') }}"
                            loading="lazy"
                            class="w-full max-h-[460px] rounded-[var(--radius-card)] border border-[var(--color-border)] shadow-md object-cover"
                        >
                    </div>
                @endif

                @if (($data['cta_label'] ?? '') !== '' && ! empty($data['cta_url']))
                    <div @class(['mt-7 flex flex-wrap items-center gap-3', 'justify-center' => $isCentered])>
                        <a
                            href="{{ $data['cta_url'] }}"
                            @class([
                                'inline-flex items-center justify-center gap-2 min-h-[44px] px-6 py-3 rounded-[var(--radius-card)] text-sm font-semibold transition-colors',
                                'bg-white text-[var(--color-primary)] hover:bg-slate-100' => $inverted,
                                'bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] text-white' => ! $inverted,
                            ])
                        >
                            <span>{{ $data['cta_label'] }}</span>
                            <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
                        </a>

                        @if (($data['secondary_cta_label'] ?? '') !== '' && ! empty($data['secondary_cta_url']))
                            <a
                                href="{{ $data['secondary_cta_url'] }}"
                                @class([
                                    'inline-flex items-center justify-center gap-2 min-h-[44px] px-6 py-3 rounded-[var(--radius-card)] border text-sm font-semibold transition-colors',
                                    'border-white/30 text-white hover:bg-white/10' => $inverted,
                                    'border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] hover:border-[var(--color-primary)]' => ! $inverted,
                                ])
                            >
                                <span>{{ $data['secondary_cta_label'] }}</span>
                            </a>
                        @endif
                    </div>
                @endif
            </div>

            @if (count($items) > 0)
                <div class="mt-10 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($items as $item)
                        <article class="tiqnia-card p-6 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] shadow-xs">
                            <div class="inline-flex items-center justify-center w-11 h-11 rounded-xl bg-[var(--color-accent-tint)] text-[var(--color-primary)] mb-4">
                                <x-ui.material-icon :name="$item['icon']" class="w-5 h-5" />
                            </div>
                            <h3 class="text-lg font-bold text-[var(--color-text)] mb-2">
                                {{ $item['title'] }}
                            </h3>
                            @if ($item['description'] !== '')
                                <p class="text-sm text-[var(--color-text-muted)] leading-relaxed">
                                    {{ $item['description'] }}
                                </p>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        @endif
    </div>
</section>
