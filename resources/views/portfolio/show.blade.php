@php
    $title = $project['title'];
    $summary = $project['summary'];
    $challenge = $project['challenge'];
    $solution = $project['solution'];
    $results = $project['results'];
    $location = $project['location'];
    $categoryName = $project['categoryName'];
    $heroImage = $project['heroImage'];
    $projectIcon = $project['icon'] ?? 'work';
    $galleryUrls = $project['galleryUrls'];
    $galleryThumbs = $project['galleryThumbs'] ?? $galleryUrls;
    $slides = [];
    if ($heroImage !== null && $heroImage !== '') {
        $slides[] = ['full' => $heroImage, 'thumb' => $heroImage, 'alt' => $title];
    }
    foreach ($galleryUrls as $idx => $gUrl) {
        if ($gUrl !== $heroImage) {
            $slides[] = [
                'full' => $gUrl,
                'thumb' => $galleryThumbs[$idx] ?? $gUrl,
                'alt' => $title,
            ];
        }
    }
    $slideCount = count($slides);
    $homeUrl = $locale === 'en' ? '/en' : '/';
@endphp

@extends('layouts.app', [
    'seo' => $seo ?? null,
    'title' => $title.' | '.$shell->companyName,
    'description' => $summary !== '' ? $summary : $shell->tagline,
    'loadMaterialSymbolsFont' => $loadMaterialSymbolsFont ?? false,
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

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-6">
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

                <div class="lg:col-span-6">
                    @if ($slideCount > 0)
                        <div data-product-gallery data-testid="portfolio-gallery">
                            <div class="group relative w-full aspect-[16/10] overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface)] shadow-md">
                                <button
                                    type="button"
                                    data-gallery-open-lightbox
                                    data-testid="portfolio-gallery-zoom-trigger"
                                    aria-label="{{ __('ui.store_gallery_zoom') }}"
                                    class="block h-full w-full cursor-zoom-in text-start focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-primary)]"
                                >
                                    <img
                                        src="{{ $slides[0]['full'] }}"
                                        alt="{{ $slides[0]['alt'] }}"
                                        width="1200"
                                        height="800"
                                        loading="eager"
                                        fetchpriority="high"
                                        decoding="async"
                                        data-gallery-main-img
                                        data-testid="portfolio-gallery-main-img"
                                        class="h-full w-full object-cover bg-[var(--color-surface)] transition-transform duration-300 group-hover:scale-[1.02] motion-reduce:transform-none"
                                    >
                                </button>

                                <span
                                    aria-hidden="true"
                                    class="pointer-events-none absolute top-3 end-3 inline-flex items-center gap-1.5 rounded-full border border-[var(--color-border)] bg-[var(--color-surface-card)]/90 px-3 py-1.5 text-xs font-semibold text-[var(--color-text)] shadow-xs backdrop-blur-xs"
                                >
                                    <x-ui.material-icon name="zoom_in" class="w-4 h-4 text-[var(--color-primary)]" />
                                    <span>{{ __('ui.store_gallery_zoom') }}</span>
                                </span>

                                @if ($slideCount > 1)
                                    <button
                                        type="button"
                                        data-gallery-prev
                                        data-testid="portfolio-gallery-prev"
                                        aria-label="{{ __('ui.store_gallery_prev') }}"
                                        class="absolute top-1/2 start-3 -translate-y-1/2 inline-flex h-11 w-11 items-center justify-center rounded-full border border-[var(--color-border)] bg-[var(--color-surface-card)]/90 text-[var(--color-text)] shadow-sm backdrop-blur-xs hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors cursor-pointer"
                                    >
                                        <x-ui.material-icon name="chevron_left" class="w-6 h-6" />
                                    </button>

                                    <button
                                        type="button"
                                        data-gallery-next
                                        data-testid="portfolio-gallery-next"
                                        aria-label="{{ __('ui.store_gallery_next') }}"
                                        class="absolute top-1/2 end-3 -translate-y-1/2 inline-flex h-11 w-11 items-center justify-center rounded-full border border-[var(--color-border)] bg-[var(--color-surface-card)]/90 text-[var(--color-text)] shadow-sm backdrop-blur-xs hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors cursor-pointer"
                                    >
                                        <x-ui.material-icon name="chevron_right" class="w-6 h-6" />
                                    </button>

                                    <span
                                        data-gallery-counter
                                        dir="ltr"
                                        class="pointer-events-none absolute bottom-3 end-3 rounded-full bg-slate-900/75 px-3 py-1 text-xs font-bold text-white backdrop-blur-xs"
                                    >
                                        1 / {{ $slideCount }}
                                    </span>
                                @endif
                            </div>

                            @if ($slideCount > 1)
                                <div
                                    class="grid grid-cols-4 sm:grid-cols-5 gap-2.5 mt-3.5"
                                    role="group"
                                    data-testid="portfolio-hero-thumbnails"
                                    aria-label="{{ __('ui.project_gallery_heading') }}"
                                >
                                    @foreach ($slides as $index => $slide)
                                        <button
                                            type="button"
                                            data-gallery-thumb="{{ $index }}"
                                            data-gallery-full="{{ $slide['full'] }}"
                                            data-gallery-alt="{{ $slide['alt'] }}"
                                            data-testid="portfolio-gallery-thumb-{{ $index }}"
                                            aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"
                                            aria-label="{{ __('ui.store_gallery_view_image', ['number' => $index + 1, 'total' => $slideCount]) }}"
                                            class="tiqnia-gallery-thumb block overflow-hidden rounded-xl border-2 border-[var(--color-border)] bg-[var(--color-surface)] p-0 transition-all hover:border-[var(--color-primary)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-primary)] cursor-pointer"
                                        >
                                            <img
                                                src="{{ $slide['thumb'] }}"
                                                alt=""
                                                width="400"
                                                height="300"
                                                loading="lazy"
                                                decoding="async"
                                                class="w-full aspect-[4/3] object-cover block"
                                            >
                                        </button>
                                    @endforeach
                                </div>
                            @endif

                            {{-- Native Fullscreen Lightbox Dialog --}}
                            <dialog
                                id="portfolio-gallery-lightbox"
                                closedby="any"
                                aria-label="{{ __('ui.store_gallery_lightbox_label') }}"
                                data-gallery-lightbox
                                data-testid="portfolio-gallery-lightbox"
                                class="tiqnia-lightbox-dialog"
                            >
                                <div class="flex h-full flex-col">
                                    <div class="flex items-center justify-between gap-4 border-b border-white/15 px-4 py-3 text-white">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <span class="truncate text-sm sm:text-base font-bold">{{ $title }}</span>
                                            @if ($slideCount > 1)
                                                <span
                                                    data-gallery-lightbox-counter
                                                    dir="ltr"
                                                    class="shrink-0 rounded-full bg-white/15 px-2.5 py-0.5 text-xs font-bold text-white"
                                                >
                                                    1 / {{ $slideCount }}
                                                </span>
                                            @endif
                                        </div>
                                        <button
                                            type="button"
                                            data-gallery-lightbox-close
                                            data-testid="portfolio-gallery-lightbox-close"
                                            autofocus
                                            aria-label="{{ __('ui.store_gallery_close') }}"
                                            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-white/15 text-white hover:bg-white/25 transition-colors cursor-pointer"
                                        >
                                            <x-ui.material-icon name="close" class="w-6 h-6" />
                                        </button>
                                    </div>

                                    <div class="relative flex flex-1 items-center justify-center overflow-hidden p-4 sm:p-8" data-gallery-swipe-stage>
                                        <img
                                            src="{{ $slides[0]['full'] }}"
                                            alt="{{ $slides[0]['alt'] }}"
                                            data-gallery-lightbox-img
                                            data-testid="portfolio-gallery-lightbox-img"
                                            class="max-h-[72vh] max-w-full rounded-xl object-contain shadow-2xl select-none"
                                        >

                                        @if ($slideCount > 1)
                                            <button
                                                type="button"
                                                data-gallery-prev
                                                aria-label="{{ __('ui.store_gallery_prev') }}"
                                                class="absolute top-1/2 start-3 sm:start-5 -translate-y-1/2 inline-flex h-12 w-12 items-center justify-center rounded-full bg-slate-900/75 text-white border border-white/20 hover:bg-slate-800 transition-colors cursor-pointer"
                                            >
                                                <x-ui.material-icon name="chevron_left" class="w-7 h-7" />
                                            </button>

                                            <button
                                                type="button"
                                                data-gallery-next
                                                aria-label="{{ __('ui.store_gallery_next') }}"
                                                class="absolute top-1/2 end-3 sm:end-5 -translate-y-1/2 inline-flex h-12 w-12 items-center justify-center rounded-full bg-slate-900/75 text-white border border-white/20 hover:bg-slate-800 transition-colors cursor-pointer"
                                            >
                                                <x-ui.material-icon name="chevron_right" class="w-7 h-7" />
                                            </button>
                                        @endif
                                    </div>

                                    @if ($slideCount > 1)
                                        <div class="flex items-center justify-center gap-2 overflow-x-auto border-t border-white/15 px-4 py-3">
                                            @foreach ($slides as $index => $slide)
                                                <button
                                                    type="button"
                                                    data-gallery-thumb="{{ $index }}"
                                                    aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"
                                                    aria-label="{{ __('ui.store_gallery_view_image', ['number' => $index + 1, 'total' => $slideCount]) }}"
                                                    class="tiqnia-gallery-thumb h-14 w-20 shrink-0 overflow-hidden rounded-lg border-2 border-white/25 bg-slate-900 p-0 opacity-75 transition-all hover:opacity-100 cursor-pointer"
                                                >
                                                    <img
                                                        src="{{ $slide['thumb'] }}"
                                                        alt=""
                                                        width="160"
                                                        height="120"
                                                        loading="lazy"
                                                        class="h-full w-full object-cover block"
                                                    >
                                                </button>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </dialog>
                        </div>
                    @else
                        <x-portfolio.project-visual
                            :cover="$heroImage"
                            :icon="$projectIcon"
                            :title="$title"
                            :category-name="$categoryName"
                            variant="hero"
                        />
                    @endif
                </div>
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
                            <x-portfolio.project-visual
                                :cover="$relCover"
                                :icon="$related['icon'] ?? 'work'"
                                :title="$relTitle"
                            />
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
