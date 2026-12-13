@props(['data', 'background', 'anchorId' => null, 'shell', 'isFirstHeading' => false])

@php
    $inverted = $background->isInverted();
    $headingTag = $isFirstHeading ? 'h1' : 'h2';
@endphp

<section
    @if ($anchorId) id="{{ $anchorId }}" @endif
    data-block-type="services_grid"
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
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($data['items'] as $item)
                    <article class="tiqnia-card flex flex-col justify-between p-6 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] shadow-xs hover:border-[var(--color-primary)] transition-colors">
                        <div>
                            <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-[var(--color-accent-tint)] text-[var(--color-primary)] mb-4">
                                <x-ui.material-icon :name="$item['icon']" class="w-6 h-6" />
                            </div>

                            <h3 class="text-xl font-bold text-[var(--color-text)] mb-2.5">
                                {{ $item['title'] }}
                            </h3>

                            @if ($item['description'] !== '')
                                <p class="text-sm text-[var(--color-text-muted)] leading-relaxed">
                                    {{ $item['description'] }}
                                </p>
                            @endif
                        </div>

                        @if ($data['show_cta'] && $item['url'] !== null)
                            <div class="pt-5 mt-5 border-t border-[var(--color-border)]">
                                <a
                                    href="{{ $item['url'] }}"
                                    class="tiqnia-card-link inline-flex items-center gap-1.5 min-h-[44px] text-sm font-semibold text-[var(--color-secondary-dark)] hover:text-[var(--color-primary)] transition-colors"
                                >
                                    <span>{{ __('ui.learn_more') }}<span class="sr-only">: {{ $item['title'] }}</span></span>
                                    <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
                                </a>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>

            @if (! empty($data['all_services_url']))
                <div class="mt-10 text-center">
                    <a
                        href="{{ $data['all_services_url'] }}"
                        class="inline-flex items-center justify-center gap-2 min-h-[44px] px-6 py-3 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface-card)] text-sm font-semibold text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
                    >
                        <span>{{ __('ui.all_services_link') }}</span>
                        <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
                    </a>
                </div>
            @endif
        @endif
    </div>
</section>
