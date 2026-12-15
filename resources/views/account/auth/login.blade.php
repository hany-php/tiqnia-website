@extends('layouts.app', [
    'seo' => $seo,
    'title' => __('ui.customer_login_title').' | '.$shell->companyName,
    'description' => __('ui.customer_login_subtitle'),
])

@php
    $prefix = $locale === 'en' ? 'public.en.' : 'public.';
@endphp

@section('content')
    <section class="py-12 md:py-16">
        <div class="max-w-md mx-auto px-4 sm:px-6">
            <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 sm:p-8 shadow-sm space-y-6">
                <header class="text-center space-y-2">
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-[var(--color-primary)]/10 text-[var(--color-primary)]">
                        <x-ui.material-icon name="person" class="h-6 w-6" />
                    </span>
                    <h1 class="text-2xl font-bold text-[var(--color-text)]">{{ __('ui.customer_login_title') }}</h1>
                    <p class="text-sm text-[var(--color-text-muted)]">{{ __('ui.customer_login_subtitle') }}</p>
                </header>

                @if (session('account_status'))
                    <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                        {{ session('account_status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 space-y-1">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route($prefix.'account.login.store') }}" class="space-y-4">
                    @csrf
                    <x-honeypot />

                    <div class="space-y-1.5">
                        <label for="customer-login" class="block text-sm font-semibold text-[var(--color-text)]">
                            {{ __('ui.customer_field_login') }}
                        </label>
                        <input
                            id="customer-login"
                            name="login"
                            type="text"
                            value="{{ old('login') }}"
                            required
                            autocomplete="username"
                            placeholder="{{ __('ui.customer_field_login_placeholder') }}"
                            class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)] focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20"
                        >
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <label for="customer-password" class="block text-sm font-semibold text-[var(--color-text)]">
                                {{ __('ui.customer_field_password') }}
                            </label>
                            <a href="{{ route($prefix.'account.password.request') }}" class="text-xs font-semibold text-[var(--color-primary)] hover:underline">
                                {{ __('ui.customer_forgot_link') }}
                            </a>
                        </div>
                        <input
                            id="customer-password"
                            name="password"
                            type="password"
                            required
                            autocomplete="current-password"
                            class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)] focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20"
                        >
                    </div>

                    <label class="flex items-center gap-2 text-sm text-[var(--color-text-muted)] cursor-pointer">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="h-4 w-4 rounded border-[var(--color-border)] text-[var(--color-primary)]">
                        <span>{{ __('ui.customer_remember_me') }}</span>
                    </label>

                    <button
                        type="submit"
                        class="w-full min-h-[46px] inline-flex items-center justify-center gap-2 rounded-xl bg-[var(--color-primary)] px-5 py-2.5 text-sm font-bold text-white hover:bg-[var(--color-primary-hover)] transition-colors cursor-pointer"
                    >
                        <span>{{ __('ui.customer_login_submit') }}</span>
                    </button>
                </form>

                <p class="text-center text-sm text-[var(--color-text-muted)] pt-2 border-t border-[var(--color-border)]">
                    {{ __('ui.customer_no_account_yet') }}
                    <a href="{{ route($prefix.'account.register') }}" class="font-bold text-[var(--color-primary)] hover:underline">
                        {{ __('ui.customer_register_link') }}
                    </a>
                </p>
            </div>
        </div>
    </section>
@endsection
