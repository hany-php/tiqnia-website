@extends('layouts.app', [
    'seo' => $seo,
    'title' => __('ui.customer_register_title').' | '.$shell->companyName,
    'description' => __('ui.customer_register_subtitle'),
])

@php
    $prefix = $locale === 'en' ? 'public.en.' : 'public.';
    $privacyUrl = $locale === 'en' ? '/en/privacy' : '/privacy';
@endphp

@section('content')
    <section class="py-12 md:py-16">
        <div class="max-w-lg mx-auto px-4 sm:px-6">
            <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 sm:p-8 shadow-sm space-y-6">
                <header class="text-center space-y-2">
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-[var(--color-primary)]/10 text-[var(--color-primary)]">
                        <x-ui.material-icon name="person_add" class="h-6 w-6" />
                    </span>
                    <h1 class="text-2xl font-bold text-[var(--color-text)]">{{ __('ui.customer_register_title') }}</h1>
                    <p class="text-sm text-[var(--color-text-muted)]">{{ __('ui.customer_register_subtitle') }}</p>
                </header>

                @if ($errors->any())
                    <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 space-y-1">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route($prefix.'account.register.store') }}" class="space-y-4">
                    @csrf
                    <x-honeypot />

                    <div class="space-y-1.5">
                        <label for="reg-name" class="block text-sm font-semibold text-[var(--color-text)]">
                            {{ __('ui.store_checkout_name') }}
                        </label>
                        <input
                            id="reg-name"
                            name="name"
                            type="text"
                            value="{{ old('name') }}"
                            required
                            autocomplete="name"
                            class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)] focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20"
                        >
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label for="reg-phone" class="block text-sm font-semibold text-[var(--color-text)]">
                                {{ __('ui.store_checkout_phone') }}
                            </label>
                            <input
                                id="reg-phone"
                                name="phone"
                                type="tel"
                                dir="ltr"
                                value="{{ old('phone') }}"
                                required
                                autocomplete="tel"
                                placeholder="010xxxxxxxx"
                                class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)] focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20"
                            >
                        </div>

                        <div class="space-y-1.5">
                            <label for="reg-email" class="block text-sm font-semibold text-[var(--color-text)]">
                                {{ __('ui.contact_email') }}
                            </label>
                            <input
                                id="reg-email"
                                name="email"
                                type="email"
                                dir="ltr"
                                value="{{ old('email') }}"
                                required
                                autocomplete="email"
                                class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)] focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20"
                            >
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label for="reg-password" class="block text-sm font-semibold text-[var(--color-text)]">
                                {{ __('ui.customer_field_password') }}
                            </label>
                            <input
                                id="reg-password"
                                name="password"
                                type="password"
                                required
                                minlength="8"
                                autocomplete="new-password"
                                class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)] focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20"
                            >
                        </div>

                        <div class="space-y-1.5">
                            <label for="reg-password-confirm" class="block text-sm font-semibold text-[var(--color-text)]">
                                {{ __('ui.customer_field_password_confirm') }}
                            </label>
                            <input
                                id="reg-password-confirm"
                                name="password_confirmation"
                                type="password"
                                required
                                minlength="8"
                                autocomplete="new-password"
                                class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)] focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20"
                            >
                        </div>
                    </div>

                    @if ($turnstileSiteKey !== '')
                        <div class="cf-turnstile" data-sitekey="{{ $turnstileSiteKey }}"></div>
                    @endif

                    <label class="flex items-start gap-2.5 text-xs sm:text-sm text-[var(--color-text-muted)] cursor-pointer">
                        <input type="checkbox" name="consent" value="1" required @checked(old('consent')) class="mt-0.5 h-4 w-4 rounded border-[var(--color-border)] text-[var(--color-primary)]">
                        <span>
                            {{ __('ui.customer_consent_prefix') }}
                            <a href="{{ $privacyUrl }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-[var(--color-primary)] hover:underline">
                                {{ __('ui.privacy_policy_link') }}
                            </a>
                        </span>
                    </label>

                    <button
                        type="submit"
                        class="w-full min-h-[46px] inline-flex items-center justify-center gap-2 rounded-xl bg-[var(--color-primary)] px-5 py-2.5 text-sm font-bold text-white hover:bg-[var(--color-primary-hover)] transition-colors cursor-pointer"
                    >
                        <span>{{ __('ui.customer_register_submit') }}</span>
                    </button>
                </form>

                <p class="text-center text-sm text-[var(--color-text-muted)] pt-2 border-t border-[var(--color-border)]">
                    {{ __('ui.customer_already_have_account') }}
                    <a href="{{ route($prefix.'account.login') }}" class="font-bold text-[var(--color-primary)] hover:underline">
                        {{ __('ui.customer_login_submit') }}
                    </a>
                </p>
            </div>
        </div>
    </section>
@endsection
