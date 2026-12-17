@php
    $prefix = $locale === 'en' ? 'public.en.' : 'public.';
    $tabs = [
        ['key' => 'dashboard', 'route' => $prefix.'account.dashboard', 'icon' => 'dashboard', 'label' => __('ui.customer_nav_dashboard')],
        ['key' => 'orders', 'route' => $prefix.'account.orders', 'icon' => 'receipt_long', 'label' => __('ui.customer_nav_orders')],
        ['key' => 'wishlist', 'route' => $prefix.'account.wishlist', 'icon' => 'favorite', 'label' => __('ui.wishlist_title')],
        ['key' => 'addresses', 'route' => $prefix.'account.addresses', 'icon' => 'location_on', 'label' => __('ui.customer_nav_addresses')],
        ['key' => 'profile', 'route' => $prefix.'account.profile', 'icon' => 'person', 'label' => __('ui.customer_nav_profile')],
    ];
@endphp

<aside class="lg:col-span-3 space-y-4">
    <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-5">
        <div class="flex items-center gap-3 pb-4 mb-4 border-b border-[var(--color-border)]">
            <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[var(--color-primary)]/10 text-[var(--color-primary)] font-bold text-lg">
                {{ mb_substr($customer->name, 0, 1) }}
            </span>
            <div class="min-w-0">
                <p class="font-bold text-[var(--color-text)] truncate">{{ $customer->name }}</p>
                <p class="text-xs text-[var(--color-text-muted)] truncate" dir="ltr">{{ $customer->phone }}</p>
            </div>
        </div>

        <nav aria-label="{{ __('ui.customer_nav_label') }}" class="space-y-1.5">
            @foreach ($tabs as $tab)
                <a
                    href="{{ route($tab['route']) }}"
                    @class([
                        'flex items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-semibold transition-colors',
                        'bg-[var(--color-primary)] text-white' => $activeTab === $tab['key'],
                        'text-[var(--color-text)] hover:bg-[var(--color-surface-muted)]' => $activeTab !== $tab['key'],
                    ])
                >
                    <x-ui.material-icon :name="$tab['icon']" class="h-5 w-5 shrink-0" />
                    <span>{{ $tab['label'] }}</span>
                </a>
            @endforeach

            <form method="POST" action="{{ route($prefix.'account.logout') }}" class="pt-2 mt-2 border-t border-[var(--color-border)]">
                @csrf
                <button
                    type="submit"
                    class="w-full flex items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-semibold text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/30 transition-colors cursor-pointer"
                >
                    <x-ui.material-icon name="logout" class="h-5 w-5 shrink-0" />
                    <span>{{ __('ui.customer_logout') }}</span>
                </button>
            </form>
        </nav>
    </div>
</aside>
