@extends('layouts.app', [
    'seo' => $seo,
    'title' => __('ui.customer_forgot_title').' | '.$shell->companyName,
    'description' => __('ui.customer_forgot_subtitle'),
])

@php
    $prefix = $locale === 'en' ? 'public.en.' : 'public.';
@endphp

@section('content')
    <section class="py-12 md:py-16">
        <div class="max-w-md mx-auto px-4 sm:px-6">
            <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 sm:p-8 shadow-sm space-y-6">
                <header class="text-center space-y-2">
                    <h1 class="text-2xl font-bold text-[var(--color-text)]">{{ __('ui.customer_forgot_title') }}</h1>
                    <p class="text-sm text-[var(--color-text-muted)]">{{ __('ui.customer_forgot_subtitle') }}</p>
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

                <form method="POST" action="{{ route($prefix.'account.password.email') }}" class="space-y-4">
                    @csrf
                    <x-honeypot />

                    <div class="space-y-1.5">
                        <label for="forgot-email" class="block text-sm font-semibold text-[var(--color-text)]">
                            {{ __('ui.contact_email') }}
                        </label>
                        <input
                            id="forgot-email"
                            name="email"
                            type="email"
                            dir="ltr"
                            value="{{ old('email') }}"
                            required
                            autocomplete="email"
                            class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)] focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20"
                        >
                    </div>

                    <button
                        type="submit"
                        class="w-full min-h-[46px] inline-flex items-center justify-center rounded-xl bg-[var(--color-primary)] px-5 py-2.5 text-sm font-bold text-white hover:bg-[var(--color-primary-hover)] transition-colors cursor-pointer"
                    >
                        {{ __('ui.customer_forgot_submit') }}
                    </button>
                </form>

                <p class="text-center text-sm pt-2 border-t border-[var(--color-border)]">
                    <a href="{{ route($prefix.'account.login') }}" class="font-semibold text-[var(--color-primary)] hover:underline">
                        {{ __('ui.customer_back_to_login') }}
                    </a>
                </p>
            </div>
        </div>
    </section>
@endsection
