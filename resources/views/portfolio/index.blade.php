@extends('layouts.app', [
    'title' => __('ui.portfolio_page_title').' — '.$shell->companyName,
    'description' => __('ui.portfolio_page_subtitle'),
])

@section('content')
    <section class="w-full py-12 md:py-16 border-b border-[var(--color-border)] bg-[var(--color-surface-card)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold text-[var(--color-text)] mb-4">
                {{ __('ui.portfolio_page_title') }}
            </h1>
            <p class="max-w-3xl mx-auto text-base sm:text-lg text-[var(--color-text-muted)] leading-relaxed mb-8">
                {{ __('ui.portfolio_page_subtitle') }}
            </p>

            @if ($categories->isNotEmpty())
                <nav aria-label="{{ __('ui.portfolio_filter_label') }}" class="flex flex-wrap items-center justify-center gap-2.5">
                    <a
                        href="{{ $basePortfolioUrl }}"
                        @if ($activeCategorySlug === '') aria-current="page" @endif
                        @class([
                            'inline-flex items-center min-h-[44px] px-4 py-2 rounded-full text-sm font-semibold border transition-colors',
                            'bg-[var(--color-primary)] text-white border-[var(--color-primary)]' => $activeCategorySlug === '',
                            'bg-[var(--color-surface)] text-[var(--color-text)] border-[var(--color-border)] hover:border-[var(--color-primary)]' => $activeCategorySlug !== '',
                        ])
                    >
                        {{ __('ui.portfolio_filter_all') }}
                    </a>

                    @foreach ($categories as $category)
                        @php
                            $isCurrent = $activeCategorySlug === $category->slug;
                        @endphp
                        <a
                            href="{{ $basePortfolioUrl.'?category='.$category->slug }}"
                            @if ($isCurrent) aria-current="page" @endif
                            @class([
                                'inline-flex items-center min-h-[44px] px-4 py-2 rounded-full text-sm font-semibold border transition-colors',
                                'bg-[var(--color-primary)] text-white border-[var(--color-primary)]' => $isCurrent,
                                'bg-[var(--color-surface)] text-[var(--color-text)] border-[var(--color-border)] hover:border-[var(--color-primary)]' => ! $isCurrent,
                            ])
                        >
                            {{ $category->getTranslation('name', $locale, true) }}
                        </a>
                    @endforeach
                </nav>
            @endif
        </div>
    </section>

    <section class="w-full py-12 md:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if ($projects->isEmpty())
                <div class="max-w-xl mx-auto text-center p-8 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)]">
                    <p class="text-base text-[var(--color-text-muted)] mb-5">
                        {{ __('ui.portfolio_empty_state') }}
                    </p>
                    <a
                        href="{{ $basePortfolioUrl }}"
                        class="inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 rounded-xl bg-[var(--color-primary)] text-white text-sm font-semibold hover:bg-[var(--color-primary-hover)] transition-colors"
                    >
                        {{ __('ui.portfolio_filter_all') }}
                    </a>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($projects as $project)
                        @php
                            $cover = $project->coverUrl('card');
                            $title = (string) $project->getTranslation('title', $locale, true);
                            $summary = (string) $project->getTranslation('summary', $locale, true);
                            $categoryName = (string) ($project->category?->getTranslation('name', $locale, true) ?? '');
                            $location = (string) $project->getTranslation('location', $locale, true);
                        @endphp
                        <article class="tiqnia-card flex flex-col justify-between overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] shadow-xs hover:border-[var(--color-primary)] transition-colors">
                            @if ($cover !== null)
                                <img
                                    src="{{ $cover }}"
                                    alt="{{ $title }}"
                                    width="640"
                                    height="420"
                                    @if ($loop->index < 3)
                                        fetchpriority="high"
                                    @else
                                        loading="lazy"
                                    @endif
                                    decoding="async"
                                    class="w-full aspect-[16/10] object-cover bg-[var(--color-surface)]"
                                >
                            @endif

                            <div class="flex flex-1 flex-col justify-between p-6">
                                <div>
                                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                        @if ($categoryName !== '')
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-[var(--color-surface)] text-[var(--color-primary)] border border-[var(--color-border)]">
                                                {{ $categoryName }}
                                            </span>
                                        @endif

                                        @if ($project->is_sample)
                                            <span
                                                data-testid="sample-project-badge"
                                                class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-[var(--color-accent-tint)] text-[var(--color-accent-text)] border border-[var(--color-accent-border)]"
                                            >
                                                {{ __('ui.sample_project_badge') }}
                                            </span>
                                        @endif
                                    </div>

                                    <h2 class="text-lg font-bold text-[var(--color-text)] mb-2">
                                        <a
                                            href="{{ $project->publicUrl($locale) }}"
                                            class="tiqnia-card-link hover:text-[var(--color-primary)] transition-colors"
                                        >
                                            {{ $title }}
                                        </a>
                                    </h2>

                                    @if ($summary !== '')
                                        <p class="text-sm text-[var(--color-text-muted)] leading-relaxed">
                                            {{ $summary }}
                                        </p>
                                    @endif
                                </div>

                                <div class="pt-4 mt-4 border-t border-[var(--color-border)] flex items-center justify-between gap-2 text-xs text-[var(--color-text-muted)]">
                                    <span>
                                        {{ $location }}
                                        @if ($project->completed_year !== null)
                                            • {{ $project->completed_year }}
                                        @endif
                                    </span>
                                    <span class="inline-flex items-center gap-1 text-sm font-semibold text-[var(--color-secondary-dark)]">
                                        <span>{{ __('ui.learn_more') }}</span>
                                        <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
                                    </span>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
