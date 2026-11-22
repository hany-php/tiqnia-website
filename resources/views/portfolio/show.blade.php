@php
    $title = $project['title'];
    $summary = $project['summary'];
    $challenge = $project['challenge'];
    $solution = $project['solution'];
    $results = $project['results'];
    $location = $project['location'];
    $categoryName = $project['categoryName'];
    $heroImage = $project['heroImage'];
    $galleryUrls = $project['galleryUrls'];
    $homeUrl = $locale === 'en' ? '/en' : '/';
@endphp

@extends('layouts.app', [
    'seo' => $seo ?? null,
    'title' => $title.' | '.$shell->companyName,
    'description' => $summary !== '' ? $summary : $shell->tagline,
])

@section('content')
    <section class="w-full py-10 md:py-14 border-b border-[var(--color-border)] bg-[var(--color-surface-card)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav aria-label="Breadcrumb" class="mb-6">
                <ol class="flex flex-wrap items-center gap-2 text-sm text-[var(--color-text-muted)]">
                    <li>
                        <a href="{{ $homeUrl }}" class="hover:text-[var(--color-primary)] transition-colors">
                            {{ __('ui.breadcrumb_home') }}
                        </a>
                    </li>
                    <li aria-hidden="true">/</li>
                    <li>
                        <a href="{{ $basePortfolioUrl }}" class="hover:text-[var(--color-primary)] transition-colors">
                            {{ __('ui.portfolio_heading') }}
                        </a>
                    </li>
                    <li aria-hidden="true">/</li>
                    <li aria-current="page" class="font-semibold text-[var(--color-text)]">{{ $title }}</li>
                </ol>
            </nav>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="{{ $heroImage !== null ? 'lg:col-span-6' : 'lg:col-span-9' }}">
                    <div class="flex flex-wrap items-center gap-2 mb-4">
                        @if ($categoryName !== '' && $project['categorySlug'] !== null)
                            <a
                                href="{{ $basePortfolioUrl.'?category='.$project['categorySlug'] }}"
                                class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-[var(--color-surface)] text-[var(--color-primary)] border border-[var(--color-border)] hover:border-[var(--color-primary)] transition-colors"
                            >
                                {{ $categoryName }}
                            </a>
                        @endif

                        @if ($project['isSample'])
                            <span
                                data-testid="sample-project-badge"
                                class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-[var(--color-accent-tint)] text-[var(--color-accent-text)] border border-[var(--color-accent-border)]"
                            >
                                {{ __('ui.sample_project_badge') }}
                            </span>
                        @endif
                    </div>

                    <h1 class="text-3xl sm:text-4xl font-bold text-[var(--color-text)] leading-tight mb-4">
                        {{ $title }}
                    </h1>

                    @if ($summary !== '')
                        <p class="text-base sm:text-lg text-[var(--color-text-muted)] leading-relaxed mb-5">
                            {{ $summary }}
                        </p>
                    @endif

                    @if ($project['isSample'])
                        <p class="text-xs sm:text-sm text-[var(--color-accent-text)] bg-[var(--color-accent-tint)] border border-[var(--color-accent-border)] rounded-xl px-4 py-3 mb-6">
                            {{ __('ui.sample_project_explanation') }}
                        </p>
                    @endif

                    <div class="flex flex-wrap items-center gap-4 text-sm text-[var(--color-text-muted)] mb-7">
                        @if ($location !== '')
                            <span class="inline-flex items-center gap-1.5">
                                <x-ui.material-icon name="location_on" class="w-4 h-4 text-[var(--color-primary)] shrink-0" />
                                <span>{{ $location }}</span>
                            </span>
                        @endif
                        @if ($project['completedYear'] !== null)
                            <span class="inline-flex items-center gap-1.5">
                                <x-ui.material-icon name="schedule" class="w-4 h-4 text-[var(--color-primary)] shrink-0" />
                                <span>{{ $project['completedYear'] }}</span>
                            </span>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-4">
                        <a
                            href="{{ $contactUrl }}"
                            class="inline-flex items-center justify-center gap-2 min-h-[44px] px-6 py-3 rounded-xl bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] text-white font-semibold shadow-sm transition-colors"
                        >
                            <span>{{ __('ui.project_request_similar_cta') }}</span>
                            <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
                        </a>

                        @if ($project['serviceUrl'] !== null && $project['serviceTitle'] !== null)
                            <a
                                href="{{ $project['serviceUrl'] }}"
                                class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-3 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] text-sm font-semibold text-[var(--color-text)] hover:border-[var(--color-primary)] transition-colors"
                            >
                                <span>{{ $project['serviceTitle'] }}</span>
                            </a>
                        @endif
                    </div>
                </div>

                @if ($heroImage !== null)
                    <div class="lg:col-span-6">
                        <img
                            src="{{ $heroImage }}"
                            alt="{{ $title }}"
                            width="1200"
                            height="800"
                            fetchpriority="high"
                            decoding="async"
                            class="w-full rounded-[var(--radius-card)] border border-[var(--color-border)] aspect-[16/10] object-cover shadow-md bg-[var(--color-surface)]"
                        >
                    </div>
                @endif
            </div>
        </div>
    </section>

    <section class="w-full py-12 md:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 md:grid-cols-3 gap-6">
            @if ($challenge !== '')
                <div class="p-6 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)]">
                    <h2 class="text-lg font-bold text-[var(--color-text)] mb-3">
                        {{ __('ui.project_challenge_heading') }}
                    </h2>
                    <p class="text-sm sm:text-base text-[var(--color-text-muted)] leading-relaxed">
                        {{ $challenge }}
                    </p>
                </div>
            @endif

            @if ($solution !== '')
                <div class="p-6 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)]">
                    <h2 class="text-lg font-bold text-[var(--color-text)] mb-3">
                        {{ __('ui.project_solution_heading') }}
                    </h2>
                    <p class="text-sm sm:text-base text-[var(--color-text-muted)] leading-relaxed">
                        {{ $solution }}
                    </p>
                </div>
            @endif

            @if ($results !== '')
                <div class="p-6 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)]">
                    <h2 class="text-lg font-bold text-[var(--color-text)] mb-3">
                        {{ __('ui.project_results_heading') }}
                    </h2>
                    <p class="text-sm sm:text-base text-[var(--color-text-muted)] leading-relaxed">
                        {{ $results }}
                    </p>
                </div>
            @endif
        </div>
    </section>

    @if (count($galleryUrls) > 0)
        <section class="w-full py-10 md:py-14 bg-[var(--color-surface-card)] border-t border-[var(--color-border)]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="text-2xl font-bold text-[var(--color-text)] mb-6">
                    {{ __('ui.project_gallery_heading') }}
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($galleryUrls as $url)
                        <img
                            src="{{ $url }}"
                            alt="{{ $title }}"
                            width="1200"
                            height="800"
                            loading="lazy"
                            decoding="async"
                            class="w-full rounded-[var(--radius-card)] border border-[var(--color-border)] aspect-[16/10] object-cover bg-[var(--color-surface)]"
                        >
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if (count($relatedProjects) > 0)
        <section class="w-full py-12 md:py-16 border-t border-[var(--color-border)] bg-[var(--color-surface-card)]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="text-2xl font-bold text-[var(--color-text)] mb-8">
                    {{ __('ui.service_related_projects_heading') }}
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($relatedProjects as $related)
                        @php
                            $relCover = $related['cover'];
                            $relTitle = $related['title'];
                            $relSummary = $related['summary'];
                        @endphp
                        <article class="tiqnia-card flex flex-col justify-between overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface)] shadow-xs hover:border-[var(--color-primary)] transition-colors">
                            @if ($relCover !== null)
                                <img
                                    src="{{ $relCover }}"
                                    alt="{{ $relTitle }}"
                                    width="640"
                                    height="420"
                                    loading="lazy"
                                    decoding="async"
                                    class="w-full aspect-[16/10] object-cover"
                                >
                            @endif
                            <div class="flex flex-1 flex-col justify-between p-6">
                                <div>
                                    <h3 class="text-lg font-bold text-[var(--color-text)] mb-2">
                                        <a href="{{ $related['url'] }}" class="tiqnia-card-link hover:text-[var(--color-primary)] transition-colors">
                                            {{ $relTitle }}
                                        </a>
                                    </h3>
                                    @if ($relSummary !== '')
                                        <p class="text-sm text-[var(--color-text-muted)] leading-relaxed">
                                            {{ $relSummary }}
                                        </p>
                                    @endif
                                </div>
                                <div class="pt-4 mt-4 border-t border-[var(--color-border)] flex items-center gap-1.5 text-sm font-semibold text-[var(--color-secondary-dark)]">
                                    <span>{{ __('ui.learn_more') }}</span>
                                    <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
