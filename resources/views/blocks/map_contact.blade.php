@props(['data', 'background', 'anchorId' => null, 'shell', 'isFirstHeading' => false])

@php
    $inverted = $background->isInverted();
    $headingTag = $isFirstHeading ? 'h1' : 'h2';
@endphp

<section
    @if ($anchorId) id="{{ $anchorId }}" @endif
    data-block-type="map_contact"
    class="w-full py-14 md:py-20 {{ $background->sectionClasses() }}"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="p-6 sm:p-10 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] shadow-xs space-y-8">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-3 max-w-2xl">
                    @if ($data['heading'] !== '')
                        <{{ $headingTag }} class="text-2xl sm:text-3xl font-bold text-[var(--color-primary)]">
                            {{ $data['heading'] }}
                        </{{ $headingTag }}>
                    @endif

                    @if ($data['subheading'] !== '')
                        <p class="text-sm sm:text-base text-[var(--color-text-muted)] leading-relaxed">
                            {{ $data['subheading'] }}
                        </p>
                    @endif

                    <div class="pt-1 space-y-2 text-sm">
                        <p class="flex items-center gap-2 font-medium text-[var(--color-text)]">
                            <x-ui.material-icon name="location_on" class="w-5 h-5 shrink-0 text-[var(--color-primary)]" />
                            <span>{{ $shell->address }}</span>
                        </p>

                        @if ($data['show_hours'])
                            <p class="flex items-center gap-2 text-[var(--color-text-muted)]">
                                <x-ui.material-icon name="schedule" class="w-5 h-5 shrink-0 text-[var(--color-primary)]" />
                                <span>{{ $shell->workingHours }}</span>
                            </p>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap gap-3 shrink-0">
                    <a
                        href="{{ $shell->phoneHref }}"
                        class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] text-white text-sm font-semibold transition-colors"
                    >
                        <x-ui.material-icon name="call" class="w-4 h-4 shrink-0" />
                        <span dir="ltr">{{ $shell->phone }}</span>
                    </a>
                    <a
                        href="{{ $shell->whatsappHref }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 rounded-[var(--radius-card)] bg-[var(--color-whatsapp)] hover:bg-[var(--color-whatsapp-hover)] text-white text-sm font-semibold transition-colors"
                    >
                        <span>{{ __('ui.whatsapp_cta') }}</span>
                        <x-ui.material-icon name="open_in_new" class="w-4 h-4 shrink-0" />
                    </a>
                </div>
            </div>

            @if ($data['show_contact_form'])
                <div class="pt-4 border-t border-[var(--color-border)]">
                    <h3 id="home-contact-form-heading" class="text-xl font-bold text-[var(--color-text)] mb-5">
                        {{ __('ui.contact_form_heading') }}
                    </h3>
                    <x-contact.form
                        :action="$data['form_action']"
                        :services="$data['services']"
                        :turnstile-site-key="$data['turnstile_site_key']"
                        :locale="$data['locale']"
                        heading-id="home-contact-form-heading"
                    />
                </div>
            @endif

            @if ($data['show_map'] && $shell->mapEmbedUrl !== null)
                <div>
                    <h3 class="sr-only">{{ __('ui.map_heading') }}</h3>
                    <iframe
                        src="{{ $shell->mapEmbedUrl }}"
                        title="{{ __('ui.map_heading') }}"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        class="w-full h-72 rounded-[var(--radius-card)] border border-[var(--color-border)]"
                    ></iframe>
                </div>
            @endif
        </div>
    </div>
</section>
