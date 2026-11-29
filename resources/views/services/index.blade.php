@extends('layouts.app', [
    'seo' => $seo ?? null,
    'title' => __('ui.services_page_title').' | '.$shell->companyName,
    'description' => __('ui.services_page_subtitle'),
    'loadMaterialSymbolsFont' => $loadMaterialSymbolsFont ?? false,
])

@section('content')
    <section class="w-full py-12 md:py-16 border-b border-[var(--color-border)] bg-[var(--color-surface-card)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold text-[var(--color-text)] mb-4">
                {{ __('ui.services_page_title') }}
            </h1>
            <p class="max-w-3xl mx-auto text-base sm:text-lg text-[var(--color-text-muted)] leading-relaxed">
                {{ __('ui.services_page_subtitle') }}
            </p>
        </div>
    </section>

    <section class="w-full py-12 md:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($services as $service)
                    @php
                        $cover = $service['cover'];
                        $icon = $service['icon'] ?? 'devices';
                        $title = $service['title'];
                        $shortDescription = $service['shortDescription'];
                    @endphp
                    <article id="{{ $service['slug'] }}" class="tiqnia-card flex flex-col justify-between overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] shadow-xs hover:border-[var(--color-primary)] transition-colors">
                        <div class="relative">
                            <x-portfolio.project-visual
                                :cover="$cover"
                                :icon="$icon"
                                :title="$title"
                                :eager="$loop->index < 3"
                            />
                            @if (($service['galleryCount'] ?? 0) > 0)
                                <span class="pointer-events-none absolute bottom-2.5 end-2.5 inline-flex items-center gap-1 rounded-full bg-slate-900/75 text-white px-2.5 py-1 text-xs font-semibold backdrop-blur-xs">
                                    <x-ui.material-icon name="photo_camera" class="w-3.5 h-3.5 shrink-0" />
                                    <span>+{{ $service['galleryCount'] }}</span>
                                </span>
                            @endif
                        </div>

                        <div class="flex flex-1 flex-col justify-between p-6">
                            <div>
                                <h2 class="text-xl font-bold text-[var(--color-text)] mb-2.5">
                                    <a
                                        href="{{ $service['url'] }}"
                                        class="tiqnia-card-link hover:text-[var(--color-primary)] transition-colors"
                                    >
                                        {{ $title }}
                                    </a>
                                </h2>

                                @if ($shortDescription !== '')
                                    <p class="text-sm text-[var(--color-text-muted)] leading-relaxed">
                                        {{ $shortDescription }}
                                    </p>
                                @endif
                            </div>

                            <div class="pt-5 mt-5 border-t border-[var(--color-border)] flex items-center gap-1.5 text-sm font-semibold text-[var(--color-secondary-dark)]">
                                <span>{{ __('ui.learn_more') }}</span>
                                <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="w-full py-12 md:py-16 tiqnia-bg-brand-gradient text-white">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="text-2xl sm:text-3xl font-bold mb-4">{{ __('ui.service_request_cta') }}</h2>
            <p class="text-base sm:text-lg text-slate-100 mb-8">{{ __('ui.contact_body') }}</p>
            <div class="flex flex-wrap items-center justify-center gap-4">
                <a
                    href="{{ $shell->whatsappHref }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center justify-center gap-2 min-h-[44px] px-6 py-3 rounded-xl bg-[var(--color-whatsapp)] hover:bg-[var(--color-whatsapp-hover)] text-white font-semibold shadow-sm transition-colors"
                >
                    <span>{{ __('ui.whatsapp_cta') }}</span>
                    <x-ui.material-icon name="open_in_new" class="w-4 h-4 shrink-0" />
                </a>
                <a
                    href="{{ $shell->phoneHref }}"
                    class="inline-flex items-center justify-center gap-2 min-h-[44px] px-6 py-3 rounded-xl bg-white text-[var(--color-primary)] font-semibold hover:bg-slate-100 transition-colors"
                >
                    <x-ui.material-icon name="call" class="w-4 h-4 shrink-0" />
                    <span>{{ __('ui.call_now') }}</span>
                </a>
            </div>
        </div>
    </section>
@endsection
