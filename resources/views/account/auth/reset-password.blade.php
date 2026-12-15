@extends('layouts.app', [
    'seo' => $seo,
    'title' => __('ui.customer_reset_title').' | '.$shell->companyName,
    'description' => __('ui.customer_reset_subtitle'),
])

@php
    $prefix = $locale === 'en' ? 'public.en.' : 'public.';
@endphp

@section('content')
    <section class="py-12 md:py-16">
        <div class="max-w-md mx-auto px-4 sm:px-6">
            <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 sm:p-8 shadow-sm space-y-6">
                <header class="text-center space-y-2">
                    <h1 class="text-2xl font-bold text-[var(--color-text)]">{{ __('ui.customer_reset_title') }}</h1>
                    <p class="text-sm text-[var(--color-text-muted)]">{{ __('ui.customer_reset_subtitle') }}</p>
                </header>

                @if ($errors->any())
                    <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 space-y-1">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route($prefix.'account.password.update') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    <div class="space-y-1.5">
                        <label for="reset-email" class="block text-sm font-semibold text-[var(--color-text)]">
                            {{ __('ui.contact_email') }}
                        </label>
                        <input
                            id="reset-email"
                            name="email"
                            type="email"
                            dir="ltr"
                            value="{{ old('email', $email) }}"
                            required
                            class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)]"
                        >
                    </div>

                    <div class="space-y-1.5">
                        <label for="reset-password" class="block text-sm font-semibold text-[var(--color-text)]">
                            {{ __('ui.customer_new_password') }}
                        </label>
                        <input
                            id="reset-password"
                            name="password"
                            type="password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)]"
                        >
                    </div>

                    <div class="space-y-1.5">
                        <label for="reset-password-confirm" class="block text-sm font-semibold text-[var(--color-text)]">
                            {{ __('ui.customer_field_password_confirm') }}
                        </label>
                        <input
                            id="reset-password-confirm"
                            name="password_confirmation"
                            type="password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)]"
                        >
                    </div>

                    <button
                        type="submit"
                        class="w-full min-h-[46px] inline-flex items-center justify-center rounded-xl bg-[var(--color-primary)] px-5 py-2.5 text-sm font-bold text-white hover:bg-[var(--color-primary-hover)] transition-colors cursor-pointer"
                    >
                        {{ __('ui.customer_reset_submit') }}
                    </button>
                </form>
            </div>
        </div>
    </section>
@endsection
