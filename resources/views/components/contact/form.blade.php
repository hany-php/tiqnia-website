@props([
    'action',
    'services',
    'selectedService' => 'consultation',
    'turnstileSiteKey' => null,
    'locale' => 'ar',
    'headingId' => 'contact-form-heading',
])

@php
    $idPrefix = 'tiqnia-contact-'.substr(md5((string) $action.'-'.$headingId), 0, 6);
    $currentService = old('service_slug', $selectedService);
@endphp

<div>
    @if (session('contact_success'))
        <div
            data-testid="contact-success-alert"
            role="status"
            aria-live="polite"
            class="mb-6 flex items-start gap-3 rounded-xl border border-[var(--color-success-border)] bg-[var(--color-success-bg)] px-4 py-3.5 text-sm font-semibold text-[var(--color-success)]"
        >
            <x-ui.material-icon name="check_circle" class="w-5 h-5 shrink-0 mt-0.5 text-[var(--color-success)]" />
            <span>{{ session('contact_success') }}</span>
        </div>
    @endif

    @if ($errors->has('contact_form') || $errors->has('cf-turnstile-response'))
        <div
            data-testid="contact-error-alert"
            role="alert"
            class="mb-6 rounded-xl border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-4 py-3.5 text-sm font-semibold text-[var(--color-error)]"
        >
            {{ $errors->first('contact_form') ?: $errors->first('cf-turnstile-response') }}
        </div>
    @endif

    <form
        method="POST"
        action="{{ $action }}"
        aria-labelledby="{{ $headingId }}"
        data-tiqnia-contact-form
        class="space-y-5"
    >
        @csrf
        <x-honeypot />

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label
                    for="{{ $idPrefix }}-name"
                    class="block text-sm font-semibold text-[var(--color-text)] mb-1.5"
                >
                    {{ __('ui.contact_name_label') }}
                    <span class="text-[var(--color-error)]" aria-hidden="true">*</span>
                    <span class="sr-only">({{ __('ui.required_indicator') }})</span>
                </label>
                <input
                    type="text"
                    id="{{ $idPrefix }}-name"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    minlength="2"
                    maxlength="120"
                    autocomplete="name"
                    enterkeyhint="next"
                    data-error="{{ $idPrefix }}-name-error"
                    @if ($errors->has('name')) data-server-invalid="true" @endif
                    class="tiqnia-form-control w-full min-h-[48px] px-4 py-2.5 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)] focus-visible:border-[var(--color-primary)]"
                >
                <p
                    id="{{ $idPrefix }}-name-error"
                    class="tiqnia-form-error items-center gap-1.5 mt-1.5 text-xs font-medium text-[var(--color-error)]"
                >
                    <span role="img" aria-label="{{ __('ui.error_prefix') }}">⚠</span>
                    <span>{{ $errors->first('name') ?: __('ui.contact_error_name') }}</span>
                </p>
            </div>

            <div>
                <label
                    for="{{ $idPrefix }}-phone"
                    class="block text-sm font-semibold text-[var(--color-text)] mb-1"
                >
                    {{ __('ui.contact_phone_label') }}
                    <span class="text-[var(--color-error)]" aria-hidden="true">*</span>
                    <span class="sr-only">({{ __('ui.required_indicator') }})</span>
                </label>
                <span
                    id="{{ $idPrefix }}-phone-hint"
                    class="block text-xs text-[var(--color-text-muted)] mb-1.5"
                >
                    {{ __('ui.contact_phone_hint') }}
                </span>
                <input
                    type="tel"
                    id="{{ $idPrefix }}-phone"
                    name="phone"
                    value="{{ old('phone') }}"
                    required
                    pattern="[0-9+\-\s\(\)]{7,25}"
                    maxlength="30"
                    inputmode="tel"
                    autocomplete="tel"
                    autocorrect="off"
                    autocapitalize="none"
                    spellcheck="false"
                    enterkeyhint="next"
                    aria-describedby="{{ $idPrefix }}-phone-hint"
                    data-error="{{ $idPrefix }}-phone-error"
                    @if ($errors->has('phone')) data-server-invalid="true" @endif
                    class="tiqnia-form-control w-full min-h-[48px] px-4 py-2.5 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)] focus-visible:border-[var(--color-primary)]"
                >
                <p
                    id="{{ $idPrefix }}-phone-error"
                    class="tiqnia-form-error items-center gap-1.5 mt-1.5 text-xs font-medium text-[var(--color-error)]"
                >
                    <span role="img" aria-label="{{ __('ui.error_prefix') }}">⚠</span>
                    <span>{{ $errors->first('phone') ?: __('ui.contact_error_phone') }}</span>
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div class="md:col-span-2">
                <label
                    for="{{ $idPrefix }}-email"
                    class="block text-sm font-semibold text-[var(--color-text)] mb-1"
                >
                    {{ __('ui.contact_email_label') }}
                </label>
                <span
                    id="{{ $idPrefix }}-email-hint"
                    class="block text-xs text-[var(--color-text-muted)] mb-1.5"
                >
                    {{ __('ui.contact_email_hint') }}
                </span>
                <input
                    type="email"
                    id="{{ $idPrefix }}-email"
                    name="email"
                    value="{{ old('email') }}"
                    maxlength="150"
                    autocomplete="email"
                    autocorrect="off"
                    autocapitalize="none"
                    spellcheck="false"
                    enterkeyhint="next"
                    aria-describedby="{{ $idPrefix }}-email-hint"
                    data-error="{{ $idPrefix }}-email-error"
                    @if ($errors->has('email')) data-server-invalid="true" @endif
                    class="tiqnia-form-control w-full min-h-[48px] px-4 py-2.5 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)] focus-visible:border-[var(--color-primary)]"
                >
                <p
                    id="{{ $idPrefix }}-email-error"
                    class="tiqnia-form-error items-center gap-1.5 mt-1.5 text-xs font-medium text-[var(--color-error)]"
                >
                    <span role="img" aria-label="{{ __('ui.error_prefix') }}">⚠</span>
                    <span>{{ $errors->first('email') ?: __('ui.contact_error_email') }}</span>
                </p>
            </div>

            <div class="md:col-span-2">
                <label
                    for="{{ $idPrefix }}-service"
                    class="block text-sm font-semibold text-[var(--color-text)] mb-1.5"
                >
                    {{ __('ui.contact_service_label') }}
                </label>
                <select
                    id="{{ $idPrefix }}-service"
                    name="service_slug"
                    class="tiqnia-form-control w-full min-h-[48px] ps-4 pe-10 py-2.5 text-sm sm:text-base rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)] focus-visible:border-[var(--color-primary)]"
                >
                    <option value="consultation" @selected($currentService === 'consultation')>
                        {{ __('ui.contact_service_consultation') }}
                    </option>
                    @foreach ($services as $service)
                        @php
                            $serviceSlug = is_array($service) ? $service['slug'] : $service->slug;
                            $serviceTitle = is_array($service)
                                ? $service['title']
                                : (string) $service->getTranslation('title', $locale, true);
                        @endphp
                        <option value="{{ $serviceSlug }}" @selected($currentService === $serviceSlug)>
                            {{ $serviceTitle }}
                        </option>
                    @endforeach
                    <option value="other" @selected($currentService === 'other')>
                        {{ __('ui.contact_service_other') }}
                    </option>
                </select>
            </div>
        </div>

        <div>
            <label
                for="{{ $idPrefix }}-message"
                class="block text-sm font-semibold text-[var(--color-text)] mb-1.5"
            >
                {{ __('ui.contact_message_label') }}
                <span class="text-[var(--color-error)]" aria-hidden="true">*</span>
                <span class="sr-only">({{ __('ui.required_indicator') }})</span>
            </label>
            <textarea
                id="{{ $idPrefix }}-message"
                name="message"
                rows="4"
                required
                minlength="10"
                maxlength="2000"
                data-error="{{ $idPrefix }}-message-error"
                @if ($errors->has('message')) data-server-invalid="true" @endif
                class="tiqnia-form-control w-full px-4 py-3 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)] focus-visible:border-[var(--color-primary)]"
            >{{ old('message') }}</textarea>
            <p
                id="{{ $idPrefix }}-message-error"
                class="tiqnia-form-error items-center gap-1.5 mt-1.5 text-xs font-medium text-[var(--color-error)]"
            >
                <span role="img" aria-label="{{ __('ui.error_prefix') }}">⚠</span>
                <span>{{ $errors->first('message') ?: __('ui.contact_error_message') }}</span>
            </p>
        </div>

        <div>
            <div class="flex items-start gap-3">
                <input
                    type="checkbox"
                    id="{{ $idPrefix }}-consent"
                    name="consent"
                    value="1"
                    required
                    @checked((bool) old('consent'))
                    aria-describedby="{{ $idPrefix }}-privacy-note"
                    data-error="{{ $idPrefix }}-consent-error"
                    @if ($errors->has('consent')) data-server-invalid="true" @endif
                    class="tiqnia-form-control mt-1 h-5 w-5 rounded border-[var(--color-border)] accent-[var(--color-primary)] shrink-0"
                >
                <label
                    for="{{ $idPrefix }}-consent"
                    class="text-sm text-[var(--color-text)] leading-relaxed cursor-pointer"
                >
                    {{ __('ui.contact_consent_label') }}
                </label>
            </div>
            <p
                id="{{ $idPrefix }}-consent-error"
                class="tiqnia-form-error items-center gap-1.5 mt-1.5 text-xs font-medium text-[var(--color-error)]"
            >
                <span role="img" aria-label="{{ __('ui.error_prefix') }}">⚠</span>
                <span>{{ $errors->first('consent') ?: __('ui.contact_error_consent') }}</span>
            </p>
            <p
                id="{{ $idPrefix }}-privacy-note"
                class="mt-1.5 text-xs text-[var(--color-text-muted)]"
            >
                {{ __('ui.contact_privacy_summary') }}
                <a
                    href="{{ $locale === 'en' ? '/en/privacy' : '/privacy' }}"
                    data-testid="contact-privacy-link"
                    class="font-semibold text-[var(--color-primary)] underline underline-offset-4 hover:text-[var(--color-primary-hover)]"
                >
                    {{ __('ui.privacy_policy_link') }}
                </a>
            </p>
        </div>

        @if ($turnstileSiteKey !== null)
            <div>
                <div class="cf-turnstile" data-sitekey="{{ $turnstileSiteKey }}"></div>
                <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
            </div>
        @endif

        <div>
            <button
                type="submit"
                class="inline-flex items-center justify-center gap-2 min-h-[48px] px-7 py-3 rounded-xl bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] text-white text-base font-semibold shadow-sm transition-colors disabled:opacity-60"
            >
                <span>{{ __('ui.contact_submit_button') }}</span>
                <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
            </button>
        </div>
    </form>
</div>
