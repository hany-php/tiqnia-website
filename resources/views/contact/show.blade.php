@extends('layouts.app', [
    'title' => __('ui.contact_page_title').' — '.$shell->companyName,
    'description' => __('ui.contact_page_subtitle'),
])

@section('content')
    <section class="w-full py-12 md:py-16 border-b border-[var(--color-border)] bg-[var(--color-surface-card)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold text-[var(--color-text)] mb-4">
                {{ __('ui.contact_page_title') }}
            </h1>
            <p class="max-w-3xl mx-auto text-base sm:text-lg text-[var(--color-text-muted)] leading-relaxed">
                {{ __('ui.contact_page_subtitle') }}
            </p>
        </div>
    </section>

    <section class="w-full py-12 md:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-7 p-6 sm:p-8 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] shadow-xs">
                <h2 id="contact-page-form-heading" class="text-2xl font-bold text-[var(--color-text)] mb-6">
                    {{ __('ui.contact_form_heading') }}
                </h2>

                <x-contact.form
                    :action="$formAction"
                    :services="$services"
                    :selected-service="$selectedService"
                    :turnstile-site-key="$turnstileSiteKey"
                    :locale="$locale"
                    heading-id="contact-page-form-heading"
                />
            </div>

            <div class="lg:col-span-5 space-y-6">
                <div class="p-6 sm:p-8 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] shadow-xs space-y-5">
                    <h2 class="text-xl font-bold text-[var(--color-text)]">
                        {{ __('ui.contact_direct_heading') }}
                    </h2>

                    <div class="space-y-3 text-sm">
                        <p class="flex items-start gap-2.5 text-[var(--color-text)] font-medium">
                            <x-ui.material-icon name="location_on" class="w-5 h-5 shrink-0 text-[var(--color-primary)] mt-0.5" />
                            <span>{{ $shell->address }}</span>
                        </p>
                        <p class="flex items-start gap-2.5 text-[var(--color-text-muted)]">
                            <x-ui.material-icon name="schedule" class="w-5 h-5 shrink-0 text-[var(--color-primary)] mt-0.5" />
                            <span>{{ $shell->workingHours }}</span>
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-3 pt-2">
                        <a
                            href="{{ $shell->phoneHref }}"
                            class="inline-flex items-center justify-center gap-2 min-h-[48px] px-5 rounded-xl bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] text-white text-sm font-semibold transition-colors"
                        >
                            <x-ui.material-icon name="call" class="w-4 h-4 shrink-0" />
                            <span dir="ltr">{{ $shell->phone }}</span>
                        </a>
                        <a
                            href="{{ $shell->whatsappHref }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center justify-center gap-2 min-h-[48px] px-5 rounded-xl bg-[var(--color-whatsapp)] hover:bg-[var(--color-whatsapp-hover)] text-white text-sm font-semibold transition-colors"
                        >
                            <span>{{ __('ui.whatsapp_cta') }}</span>
                            <x-ui.material-icon name="open_in_new" class="w-4 h-4 shrink-0" />
                        </a>
                    </div>
                </div>

                @if ($shell->mapEmbedUrl !== null)
                    <div class="overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] shadow-xs">
                        <h2 class="sr-only">{{ __('ui.map_heading') }}</h2>
                        <iframe
                            src="{{ $shell->mapEmbedUrl }}"
                            title="{{ __('ui.map_heading') }}"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            class="w-full h-72 border-0"
                        ></iframe>
                    </div>
                @endif
            </div>
        </div>
    </section>

    @if ($faqs->isNotEmpty())
        <section class="w-full py-12 md:py-16 bg-[var(--color-surface-card)] border-t border-[var(--color-border)]">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="text-2xl sm:text-3xl font-bold text-[var(--color-text)] mb-8 text-center">
                    {{ __('ui.service_faqs_heading') }}
                </h2>
                <div class="space-y-4">
                    @foreach ($faqs as $faq)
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
