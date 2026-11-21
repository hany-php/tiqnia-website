@props(['data', 'background', 'anchorId' => null, 'shell', 'isFirstHeading' => false])

@php
    $inverted = $background->isInverted();
    $headingTag = $isFirstHeading ? 'h1' : 'h2';
@endphp

<section
    @if ($anchorId) id="{{ $anchorId }}" @endif
    data-block-type="featured_portfolio"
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
                @foreach ($data['items'] as $project)
                    <article class="tiqnia-card flex flex-col justify-between overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] shadow-xs hover:border-[var(--color-primary)] transition-colors">
                        @if (! empty($project['image']))
                            <img
                                src="{{ $project['image'] }}"
                                alt="{{ $project['title'] }}"
                                width="640"
                                height="420"
                                loading="lazy"
                                decoding="async"
                                class="w-full aspect-[16/10] object-cover bg-[var(--color-surface)]"
                            >
                        @endif

                        <div class="flex flex-1 flex-col justify-between p-6">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                                    @if ($project['category'] !== '')
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-[var(--color-surface)] text-[var(--color-primary)] border border-[var(--color-border)]">
                                            {{ $project['category'] }}
                                        </span>
                                    @endif

                                    @if ($project['is_sample'] && $data['show_sample_notice'])
                                        <span
                                            data-testid="sample-project-badge"
                                            class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-[var(--color-accent-tint)] text-[var(--color-accent-text)] border border-[var(--color-accent-border)]"
                                        >
                                            {{ __('ui.sample_project_badge') }}
                                        </span>
                                    @endif
                                </div>

                                <h3 class="text-lg font-bold text-[var(--color-text)] mb-2">
                                    @if (! empty($project['url']))
                                        <a href="{{ $project['url'] }}" class="tiqnia-card-link hover:text-[var(--color-primary)] transition-colors">
                                            {{ $project['title'] }}
                                        </a>
                                    @else
                                        {{ $project['title'] }}
                                    @endif
                                </h3>

                                @if ($project['summary'] !== '')
                                    <p class="text-sm text-[var(--color-text-muted)] leading-relaxed">
                                        {{ $project['summary'] }}
                                    </p>
                                @endif
                            </div>

                            @if (! empty($project['url']))
                                <div class="pt-4 mt-4 border-t border-[var(--color-border)] flex items-center gap-1.5 text-sm font-semibold text-[var(--color-secondary-dark)]">
                                    <span>{{ __('ui.learn_more') }}</span>
                                    <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
                                </div>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            @if (! empty($data['all_portfolio_url']))
                <div class="mt-10 text-center">
                    <a
                        href="{{ $data['all_portfolio_url'] }}"
                        class="inline-flex items-center justify-center gap-2 min-h-[44px] px-6 py-3 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface-card)] text-sm font-semibold text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
                    >
                        <span>{{ __('ui.all_portfolio_link') }}</span>
                        <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
                    </a>
                </div>
            @endif
        @endif
    </div>
</section>
