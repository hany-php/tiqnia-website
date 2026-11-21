@php
    $title = (string) $service->getTranslation('title', $locale, true);
    $seoTitle = (string) ($service->getTranslation('seo_title', $locale, true) ?: ($title.' — '.$shell->companyName));
    $seoDescription = (string) ($service->getTranslation('seo_description', $locale, true) ?: $service->getTranslation('short_description', $locale, true));
    $fullDescription = (string) $service->getTranslation('full_description', $locale, true);
    $ctaLabel = (string) ($service->getTranslation('cta_label', $locale, true) ?: __('ui.service_request_cta'));
    $heroImage = $service->coverUrl('hero');
    $homeUrl = $locale === 'en' ? '/en' : '/';
    $servicesUrl = $locale === 'en' ? '/en/services' : '/services';
@endphp

@extends('layouts.app', [
    'title' => $seoTitle,
    'description' => $seoDescription,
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
                        <a href="{{ $servicesUrl }}" class="hover:text-[var(--color-primary)] transition-colors">
                            {{ __('ui.services_links') }}
                        </a>
                    </li>
                    <li aria-hidden="true">/</li>
                    <li aria-current="page" class="font-semibold text-[var(--color-text)]">{{ $title }}</li>
                </ol>
            </nav>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="{{ $heroImage !== null ? 'lg:col-span-7' : 'lg:col-span-9' }}">
                    <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-[var(--color-accent-tint)] text-[var(--color-primary)] mb-5">
                        <x-ui.material-icon :name="$service->icon ?: 'devices'" class="w-7 h-7" />
                    </div>

                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold text-[var(--color-text)] leading-tight mb-5">
                        {{ $title }}
                    </h1>

                    @if ($fullDescription !== '')
                        <p class="text-base sm:text-lg text-[var(--color-text-muted)] leading-relaxed mb-7">
                            {{ $fullDescription }}
                        </p>
                    @endif

                    <div class="flex flex-wrap items-center gap-4">
                        <a
                            href="{{ $contactUrl }}"
                            class="inline-flex items-center justify-center gap-2 min-h-[44px] px-6 py-3 rounded-xl bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] text-white font-semibold shadow-sm transition-colors"
                        >
                            <span>{{ $ctaLabel }}</span>
                            <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
                        </a>
                        <a
                            href="{{ $shell->whatsappHref }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center justify-center gap-2 min-h-[44px] px-6 py-3 rounded-xl bg-[var(--color-whatsapp)] hover:bg-[var(--color-whatsapp-hover)] text-white font-semibold transition-colors"
                        >
                            <span>{{ __('ui.whatsapp_cta') }}</span>
                            <x-ui.material-icon name="open_in_new" class="w-4 h-4 shrink-0" />
                        </a>
                    </div>
                </div>

                @if ($heroImage !== null)
                    <div class="lg:col-span-5">
                        <img
                            src="{{ $heroImage }}"
                            alt="{{ $title }}"
                            width="1280"
                            height="720"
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
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-2 gap-8">
            @if (count($features) > 0)
                <div class="p-6 sm:p-8 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)]">
                    <h2 class="text-xl sm:text-2xl font-bold text-[var(--color-text)] mb-5">
                        {{ __('ui.service_features_heading') }}
                    </h2>
                    <ul class="space-y-3">
                        @foreach ($features as $feature)
                            <li class="flex items-start gap-3 text-sm sm:text-base text-[var(--color-text-muted)]">
                                <x-ui.material-icon name="check_circle" class="w-5 h-5 text-[var(--color-primary)] shrink-0 mt-0.5" />
                                <span>{{ $feature }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (count($benefits) > 0)
                <div class="p-6 sm:p-8 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)]">
                    <h2 class="text-xl sm:text-2xl font-bold text-[var(--color-text)] mb-5">
                        {{ __('ui.service_benefits_heading') }}
                    </h2>
                    <ul class="space-y-3">
                        @foreach ($benefits as $benefit)
                            <li class="flex items-start gap-3 text-sm sm:text-base text-[var(--color-text-muted)]">
                                <x-ui.material-icon name="verified" class="w-5 h-5 text-[var(--color-secondary-dark)] shrink-0 mt-0.5" />
                                <span>{{ $benefit }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </section>

    @if (count($processSteps) > 0)
        <section class="w-full py-12 md:py-16 bg-[var(--color-surface-card)] border-y border-[var(--color-border)]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="text-2xl sm:text-3xl font-bold text-[var(--color-text)] mb-8 text-center">
                    {{ __('ui.service_process_heading') }}
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                    @foreach ($processSteps as $index => $step)
                        <div class="p-6 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface)]">
                            <span class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-[var(--color-primary)] text-white text-sm font-bold mb-3">
                                {{ sprintf('%02d', $index + 1) }}
                            </span>
                            <p class="text-sm sm:text-base font-medium text-[var(--color-text)] leading-relaxed">
                                {{ $step }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($service->projects->isNotEmpty())
        <section class="w-full py-12 md:py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="text-2xl sm:text-3xl font-bold text-[var(--color-text)] mb-8">
                    {{ __('ui.service_related_projects_heading') }}
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($service->projects as $project)
                        @php
                            $projectCover = $project->coverUrl('card');
                            $projectTitle = (string) $project->getTranslation('title', $locale, true);
                            $projectSummary = (string) $project->getTranslation('summary', $locale, true);
                            $categoryName = (string) ($project->category?->getTranslation('name', $locale, true) ?? '');
                        @endphp
                        <article class="tiqnia-card flex flex-col justify-between overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] shadow-xs hover:border-[var(--color-primary)] transition-colors">
                            @if ($projectCover !== null)
                                <img
                                    src="{{ $projectCover }}"
                                    alt="{{ $projectTitle }}"
                                    width="640"
                                    height="420"
                                    loading="lazy"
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

                                    <h3 class="text-lg font-bold text-[var(--color-text)] mb-2">
                                        <a href="{{ $project->publicUrl($locale) }}" class="tiqnia-card-link hover:text-[var(--color-primary)] transition-colors">
                                            {{ $projectTitle }}
                                        </a>
                                    </h3>

                                    @if ($projectSummary !== '')
                                        <p class="text-sm text-[var(--color-text-muted)] leading-relaxed">
                                            {{ $projectSummary }}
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

    @if ($service->faqs->isNotEmpty())
        <section class="w-full py-12 md:py-16 bg-[var(--color-surface-card)] border-t border-[var(--color-border)]">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="text-2xl sm:text-3xl font-bold text-[var(--color-text)] mb-8 text-center">
                    {{ __('ui.service_faqs_heading') }}
                </h2>
                <div class="space-y-4">
                    @foreach ($service->faqs as $faq)
                        <details class="tiqnia-accordion-item rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface)] px-5 py-4">
                            <summary class="tiqnia-accordion-summary font-semibold text-[var(--color-text)] cursor-pointer">
                                {{ $faq->getTranslation('question', $locale, true) }}
                            </summary>
                            <p class="mt-3 pt-3 border-t border-[var(--color-border)] text-sm sm:text-base text-[var(--color-text-muted)] leading-relaxed">
                                {{ $faq->getTranslation('answer', $locale, true) }}
                            </p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
