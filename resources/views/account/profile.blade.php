@extends('layouts.app', [
    'seo' => $seo,
    'title' => __('ui.customer_profile_title').' | '.$shell->companyName,
    'description' => __('ui.customer_dashboard_subtitle'),
])

@php
    $prefix = $locale === 'en' ? 'public.en.' : 'public.';
@endphp

@section('content')
    <section class="py-10 md:py-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                @include('account.partials.nav', ['customer' => $customer, 'locale' => $locale, 'activeTab' => $activeTab])

                <div class="lg:col-span-9 space-y-6">
                    <header class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6">
                        <h1 class="text-2xl font-bold text-[var(--color-text)]">{{ __('ui.customer_profile_title') }}</h1>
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

                    {{-- Basic Profile --}}
                    <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 space-y-4">
                        <h2 class="text-lg font-bold text-[var(--color-text)]">{{ __('ui.customer_profile_info_heading') }}</h2>
                        <form method="POST" action="{{ route($prefix.'account.profile.update') }}" class="space-y-4">
                            @csrf
                            @method('PUT')
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="space-y-1.5">
                                    <label for="prof-name" class="block text-sm font-semibold text-[var(--color-text)]">{{ __('ui.store_checkout_name') }}</label>
                                    <input id="prof-name" name="name" type="text" value="{{ old('name', $customer->name) }}" required class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)]">
                                </div>
                                <div class="space-y-1.5">
                                    <label for="prof-phone" class="block text-sm font-semibold text-[var(--color-text)]">{{ __('ui.store_checkout_phone') }}</label>
                                    <input id="prof-phone" name="phone" type="tel" dir="ltr" value="{{ old('phone', $customer->phone) }}" required class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)]">
                                </div>
                                <div class="space-y-1.5">
                                    <label for="prof-email" class="block text-sm font-semibold text-[var(--color-text)]">{{ __('ui.contact_email') }}</label>
                                    <input id="prof-email" name="email" type="email" dir="ltr" value="{{ old('email', $customer->email) }}" required class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)]">
                                </div>
                                <div class="space-y-1.5">
                                    <label for="prof-locale" class="block text-sm font-semibold text-[var(--color-text)]">{{ __('ui.customer_preferred_locale') }}</label>
                                    <select id="prof-locale" name="locale" class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)]">
                                        <option value="ar" @selected(old('locale', $customer->locale) === 'ar')>العربية</option>
                                        <option value="en" @selected(old('locale', $customer->locale) === 'en')>English</option>
                                    </select>
                                </div>
                            </div>
                            <button type="submit" class="inline-flex min-h-[44px] items-center rounded-xl bg-[var(--color-primary)] px-5 py-2.5 text-sm font-bold text-white hover:bg-[var(--color-primary-hover)] transition-colors cursor-pointer">
                                {{ __('ui.customer_profile_save_btn') }}
                            </button>
                        </form>
                    </div>

                    {{-- Change Password --}}
                    <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 space-y-4">
                        <h2 class="text-lg font-bold text-[var(--color-text)]">{{ __('ui.customer_change_password_heading') }}</h2>
                        <form method="POST" action="{{ route($prefix.'account.password.change') }}" class="space-y-4">
                            @csrf
                            @method('PUT')
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div class="space-y-1.5">
                                    <label for="cur-pass" class="block text-sm font-semibold text-[var(--color-text)]">{{ __('ui.customer_current_password') }}</label>
                                    <input id="cur-pass" name="current_password" type="password" required autocomplete="current-password" class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)]">
                                </div>
                                <div class="space-y-1.5">
                                    <label for="new-pass" class="block text-sm font-semibold text-[var(--color-text)]">{{ __('ui.customer_new_password') }}</label>
                                    <input id="new-pass" name="password" type="password" required minlength="8" autocomplete="new-password" class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)]">
                                </div>
                                <div class="space-y-1.5">
                                    <label for="new-pass-confirm" class="block text-sm font-semibold text-[var(--color-text)]">{{ __('ui.customer_field_password_confirm') }}</label>
                                    <input id="new-pass-confirm" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)]">
                                </div>
                            </div>
                            <button type="submit" class="inline-flex min-h-[44px] items-center rounded-xl border border-[var(--color-border)] px-5 py-2.5 text-sm font-bold text-[var(--color-text)] hover:border-[var(--color-primary)] transition-colors cursor-pointer">
                                {{ __('ui.customer_change_password_btn') }}
                            </button>
                        </form>
                    </div>

                    {{-- PDPL Privacy Rights: Export & Delete --}}
                    <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 space-y-5">
                        <div class="space-y-1">
                            <h2 class="text-lg font-bold text-[var(--color-text)]">{{ __('ui.customer_privacy_heading') }}</h2>
                            <p class="text-sm text-[var(--color-text-muted)]">{{ __('ui.customer_privacy_subtitle') }}</p>
                        </div>

                        <div>
                            <a href="{{ route($prefix.'account.export') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-xl border border-[var(--color-border)] px-4 py-2 text-sm font-semibold text-[var(--color-text)] hover:border-[var(--color-primary)] transition-colors">
                                <x-ui.material-icon name="download" class="h-4 w-4" />
                                <span>{{ __('ui.customer_export_data_btn') }}</span>
                            </a>
                        </div>

                        <div class="pt-4 border-t border-[var(--color-border)] space-y-3">
                            <h3 class="text-sm font-bold text-red-600">{{ __('ui.customer_delete_account_heading') }}</h3>
                            @if ($hasActiveOrder)
                                <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-xl px-3.5 py-2.5">
                                    {{ __('ui.customer_delete_blocked_active_order') }}
                                </p>
                            @else
                                <form method="POST" action="{{ route($prefix.'account.destroy') }}" class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
                                    @csrf
                                    @method('DELETE')
                                    <div class="flex-1 space-y-1">
                                        <label for="delete-pass" class="block text-xs font-semibold text-[var(--color-text-muted)]">{{ __('ui.customer_delete_confirm_password') }}</label>
                                        <input id="delete-pass" name="delete_password" type="password" required autocomplete="current-password" class="w-full min-h-[42px] rounded-xl border border-red-200 bg-[var(--color-surface)] px-3.5 py-2 text-sm text-[var(--color-text)]">
                                    </div>
                                    <button type="submit" class="inline-flex min-h-[42px] items-center justify-center rounded-xl bg-red-600 px-4 py-2 text-sm font-bold text-white hover:bg-red-700 transition-colors cursor-pointer">
                                        {{ __('ui.customer_delete_account_btn') }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
