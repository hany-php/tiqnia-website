@extends('layouts.app', [
    'seo' => $seo,
    'title' => __('ui.customer_addresses_title').' | '.$shell->companyName,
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
                        <h1 class="text-2xl font-bold text-[var(--color-text)]">{{ __('ui.customer_addresses_title') }}</h1>
                        <p class="text-sm text-[var(--color-text-muted)] mt-1">{{ __('ui.customer_addresses_subtitle') }}</p>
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

                    @if ($addresses->isNotEmpty())
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach ($addresses as $address)
                                <article class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-5 space-y-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <h2 class="font-bold text-[var(--color-text)]">{{ $address->label }}</h2>
                                        @if ($address->is_default)
                                            <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800">
                                                {{ __('ui.customer_address_default_badge') }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-sm text-[var(--color-text-muted)] space-y-1">
                                        <p class="font-semibold text-[var(--color-text)]">{{ $address->recipient_name }}</p>
                                        <p>{{ $address->formattedFullAddress() }}</p>
                                        <p dir="ltr" class="text-xs">{{ $address->phone }}</p>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-[var(--color-border)]">
                                        @if (! $address->is_default)
                                            <form method="POST" action="{{ route($prefix.'account.addresses.default', ['address' => $address->id]) }}">
                                                @csrf
                                                <button type="submit" class="inline-flex min-h-[36px] items-center rounded-lg border border-[var(--color-border)] px-3 py-1 text-xs font-semibold text-[var(--color-text)] hover:border-[var(--color-primary)] cursor-pointer">
                                                    {{ __('ui.customer_address_set_default') }}
                                                </button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route($prefix.'account.addresses.destroy', ['address' => $address->id]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex min-h-[36px] items-center rounded-lg border border-red-200 px-3 py-1 text-xs font-semibold text-red-600 hover:bg-red-50 cursor-pointer">
                                                {{ __('ui.customer_address_delete') }}
                                            </button>
                                        </form>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif

                    @if ($canAddMore)
                        <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 space-y-4">
                            <h2 class="text-lg font-bold text-[var(--color-text)]">{{ __('ui.customer_add_address_btn') }}</h2>
                            <form method="POST" action="{{ route($prefix.'account.addresses.store') }}" class="space-y-4">
                                @csrf
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div class="space-y-1.5">
                                        <label for="addr-label" class="block text-sm font-semibold text-[var(--color-text)]">{{ __('ui.customer_address_label') }}</label>
                                        <input id="addr-label" name="label" type="text" value="{{ old('label') }}" required placeholder="{{ __('ui.customer_address_label_placeholder') }}" class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)]">
                                    </div>
                                    <div class="space-y-1.5">
                                        <label for="addr-recipient" class="block text-sm font-semibold text-[var(--color-text)]">{{ __('ui.customer_address_recipient') }}</label>
                                        <input id="addr-recipient" name="recipient_name" type="text" value="{{ old('recipient_name', $customer->name) }}" required class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)]">
                                    </div>
                                    <div class="space-y-1.5">
                                        <label for="addr-phone" class="block text-sm font-semibold text-[var(--color-text)]">{{ __('ui.store_checkout_phone') }}</label>
                                        <input id="addr-phone" name="phone" type="tel" dir="ltr" value="{{ old('phone', $customer->phone) }}" required class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)]">
                                    </div>
                                    <div class="space-y-1.5">
                                        <label for="addr-city" class="block text-sm font-semibold text-[var(--color-text)]">{{ __('ui.customer_address_city') }}</label>
                                        <input id="addr-city" name="city" type="text" value="{{ old('city', $locale === 'en' ? 'Tahta' : 'طهطا') }}" required class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)]">
                                    </div>
                                </div>
                                <div class="space-y-1.5">
                                    <label for="addr-line" class="block text-sm font-semibold text-[var(--color-text)]">{{ __('ui.customer_address_line') }}</label>
                                    <textarea id="addr-line" name="address_line" rows="2" required class="w-full rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)]">{{ old('address_line') }}</textarea>
                                </div>
                                <div class="space-y-1.5">
                                    <label for="addr-notes" class="block text-sm font-semibold text-[var(--color-text)]">{{ __('ui.customer_address_notes') }}</label>
                                    <input id="addr-notes" name="notes" type="text" value="{{ old('notes') }}" class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2.5 text-sm text-[var(--color-text)]">
                                </div>
                                <label class="flex items-center gap-2 text-sm text-[var(--color-text-muted)] cursor-pointer">
                                    <input type="checkbox" name="is_default" value="1" @checked(old('is_default')) class="h-4 w-4 rounded border-[var(--color-border)] text-[var(--color-primary)]">
                                    <span>{{ __('ui.customer_address_set_default') }}</span>
                                </label>
                                <button type="submit" class="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-[var(--color-primary)] px-5 py-2.5 text-sm font-bold text-white hover:bg-[var(--color-primary-hover)] transition-colors cursor-pointer">
                                    <span>{{ __('ui.customer_address_save_btn') }}</span>
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
