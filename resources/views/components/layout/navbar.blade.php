@props(['shell'])

<header class="sticky top-0 z-40 border-b border-[var(--color-border)] bg-[var(--color-surface-card)]/95 backdrop-blur">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 min-h-[4.5rem] flex items-center justify-between gap-4">
        <a
            href="{{ $shell->isRtl ? '/' : '/en' }}"
            class="flex items-center gap-3 shrink-0 min-h-[44px] py-1"
            data-testid="brand-link"
        >
            <img
                src="{{ $shell->logoUrl }}"
                alt=""
                aria-hidden="true"
                width="40"
                height="40"
                class="h-10 w-10 object-contain rounded-lg"
            >
            <span class="font-bold text-xl text-[var(--color-primary)]">{{ $shell->companyName }}</span>
        </a>

        <nav aria-label="{{ __('ui.primary_navigation') }}" class="flex items-center gap-2 sm:gap-3">
            <ul class="hidden md:flex items-center gap-1 lg:gap-2">
                @foreach ($shell->headerLinks as $item)
                    @php
                        $children = is_array($item['children'] ?? null) ? $item['children'] : [];
                        $isEmptyHref = ($item['href'] ?? '') === '#';
                    @endphp
                    @if (count($children) > 0)
                        <li class="relative group">
                            <a
                                href="{{ $item['href'] }}"
                                @if ($isEmptyHref) data-noop-link="true" @endif
                                @if ($item['openInNewTab']) target="_blank" rel="noopener noreferrer" @endif
                                @if ($item['isCurrent']) aria-current="page" @endif
                                @class([
                                    'inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3.5 text-sm font-medium rounded-lg transition-colors whitespace-nowrap',
                                    'bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] text-white font-semibold' => $item['isCta'],
                                    'tiqnia-nav-link text-[var(--color-text)] hover:text-[var(--color-primary)]' => ! $item['isCta'],
                                ])
                            >
                                <span>{{ $item['label'] }}</span>
                                <span class="text-xs opacity-75 transition-transform duration-150 group-hover:rotate-180" aria-hidden="true">▾</span>
                            </a>
                            <div class="hidden group-hover:block group-focus-within:block absolute top-full start-0 pt-1.5 min-w-[230px] z-50">
                            <ul
                                class="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface-card)] p-1.5 shadow-lg"
                            >
                                @foreach ($children as $child)
                                    <li>
                                        <a
                                            href="{{ $child['href'] }}"
                                            @if ($child['href'] === '#') data-noop-link="true" @endif
                                            @if ($child['openInNewTab']) target="_blank" rel="noopener noreferrer" @endif
                                            class="flex items-center justify-between gap-2 min-h-[40px] px-3 py-2 text-sm font-medium rounded-lg text-[var(--color-text)] hover:bg-[var(--color-surface)] hover:text-[var(--color-primary)] transition-colors"
                                        >
                                            <span>{{ $child['label'] }}</span>
                                            @if ($child['openInNewTab'])
                                                <x-ui.material-icon name="open_in_new" class="w-3.5 h-3.5 shrink-0" />
                                            @endif
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                            </div>
                        </li>
                    @else
                        <li>
                            <a
                                href="{{ $item['href'] }}"
                                @if ($isEmptyHref) data-noop-link="true" @endif
                                @if ($item['openInNewTab']) target="_blank" rel="noopener noreferrer" @endif
                                @if ($item['isCurrent']) aria-current="page" @endif
                                @class([
                                    'inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3.5 text-sm font-medium rounded-lg transition-colors whitespace-nowrap',
                                    'bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] text-white font-semibold' => $item['isCta'],
                                    'tiqnia-nav-link text-[var(--color-text)] hover:text-[var(--color-primary)]' => ! $item['isCta'],
                                ])
                            >
                                <span>{{ $item['label'] }}</span>
                                @if ($item['openInNewTab'])
                                    <x-ui.material-icon name="open_in_new" class="w-4 h-4 shrink-0" />
                                @endif
                            </a>
                        </li>
                    @endif
                @endforeach
            </ul>

            @if ($shell->storeCartEnabled)
                @php
                    $trackOrderHref = $shell->isRtl ? '/track-order' : '/en/track-order';
                    $warrantyHref = $shell->isRtl ? '/warranty' : '/en/warranty';
                    $bundlesHref = $shell->isRtl ? '/bundles' : '/en/bundles';
                @endphp
                <a
                    href="{{ $trackOrderHref }}"
                    data-testid="navbar-track-order-link"
                    title="{{ __('ui.track_order_nav_label') }}"
                    aria-label="{{ __('ui.track_order_nav_label') }}"
                    class="hidden sm:inline-flex items-center justify-center min-h-[44px] min-w-[44px] rounded-lg border border-[var(--color-border)] text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
                >
                    <x-ui.material-icon name="local_shipping" class="w-5 h-5 shrink-0" />
                </a>
                @php
                    $wishlistCount = app(\App\Services\WishlistService::class)->count();
                    $wishlistHref = $shell->isRtl ? '/wishlist' : '/en/wishlist';
                @endphp
                <a
                    href="{{ $wishlistHref }}"
                    data-testid="navbar-wishlist-link"
                    aria-label="{{ __('ui.wishlist_title') }}"
                    class="hidden sm:inline-flex relative items-center justify-center min-h-[44px] min-w-[44px] rounded-lg border border-[var(--color-border)] text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
                >
                    <x-ui.material-icon name="favorite" class="w-5 h-5 shrink-0" />
                    @if ($wishlistCount > 0)
                        <span
                            data-testid="navbar-wishlist-count"
                            class="absolute -top-1.5 -end-1.5 inline-flex items-center justify-center min-w-[20px] h-5 px-1 rounded-full bg-[var(--color-accent)] text-white text-xs font-bold leading-none"
                        >
                            {{ $wishlistCount }}
                        </span>
                    @endif
                </a>
                @php
                    $cartCount = app(\App\Services\CartService::class)->count();
                @endphp
                <a
                    href="{{ $shell->isRtl ? '/cart' : '/en/cart' }}"
                    data-testid="navbar-cart-link"
                    aria-label="{{ __('ui.store_cart_nav_label') }}"
                    class="relative inline-flex items-center justify-center min-h-[44px] min-w-[44px] rounded-lg border border-[var(--color-border)] text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
                >
                    <x-ui.material-icon name="shopping_cart" class="w-5 h-5 shrink-0" />
                    @if ($cartCount > 0)
                        <span
                            data-testid="navbar-cart-count"
                            class="absolute -top-1.5 -end-1.5 inline-flex items-center justify-center min-w-[20px] h-5 px-1 rounded-full bg-[var(--color-primary)] text-white text-xs font-bold leading-none"
                        >
                            {{ $cartCount }}
                        </span>
                    @endif
                </a>
            @endif

            @if ($shell->customerAccountsEnabled)
                @php
                    $isCustomerLoggedIn = \Illuminate\Support\Facades\Auth::guard('customer')->check();
                    $accountHref = $shell->isRtl
                        ? ($isCustomerLoggedIn ? '/account' : '/account/login')
                        : ($isCustomerLoggedIn ? '/en/account' : '/en/account/login');
                @endphp
                <a
                    href="{{ $accountHref }}"
                    data-testid="navbar-account-link"
                    aria-label="{{ $isCustomerLoggedIn ? __('ui.customer_nav_my_account') : __('ui.customer_login_title') }}"
                    class="hidden sm:inline-flex relative items-center justify-center min-h-[44px] min-w-[44px] rounded-lg border border-[var(--color-border)] text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
                >
                    <x-ui.material-icon name="person" class="w-5 h-5 shrink-0" />
                    @if ($isCustomerLoggedIn)
                        <span class="absolute -top-1 -end-1 h-2.5 w-2.5 rounded-full bg-emerald-500 ring-2 ring-[var(--color-surface)]" aria-hidden="true"></span>
                    @endif
                </a>
            @endif

            @if ($shell->enableDarkModeToggle)
                <button
                    type="button"
                    data-theme-toggle
                    data-testid="theme-toggle"
                    data-label-to-light="{{ __('ui.toggle_theme_to_light') }}"
                    data-label-to-dark="{{ __('ui.toggle_theme_to_dark') }}"
                    aria-label="{{ __('ui.toggle_theme') }}"
                    class="inline-flex items-center justify-center min-h-[44px] min-w-[44px] rounded-lg border border-[var(--color-border)] text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
                >
                    <span data-theme-icon="to-dark" class="items-center justify-center" aria-hidden="true">
                        <x-ui.material-icon name="dark_mode" class="w-5 h-5 shrink-0" />
                    </span>
                    <span data-theme-icon="to-light" class="items-center justify-center" aria-hidden="true">
                        <x-ui.material-icon name="light_mode" class="w-5 h-5 shrink-0" />
                    </span>
                </button>
            @endif

            <a
                href="{{ $shell->switchLocaleUrl }}"
                data-testid="lang-switch"
                hreflang="{{ $shell->isRtl ? 'en' : 'ar' }}"
                lang="{{ $shell->isRtl ? 'en' : 'ar' }}"
                aria-label="{{ __('ui.switch_language') }} — {{ __('ui.language_switcher_label') }}"
                class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3.5 rounded-lg border border-[var(--color-border)] text-sm font-medium text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors whitespace-nowrap"
            >
                <x-ui.material-icon name="translate" class="w-4 h-4 shrink-0 text-[var(--color-secondary-dark)]" />
                <span>{{ __('ui.switch_language') }}</span>
            </a>

            <button
                type="button"
                class="md:hidden tiqnia-menu-trigger inline-flex items-center justify-center min-h-[44px] min-w-[44px] rounded-lg border border-[var(--color-border)] text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
                popovertarget="site-mobile-menu"
                popovertargetaction="toggle"
                aria-controls="site-mobile-menu"
                aria-expanded="false"
                aria-label="{{ __('ui.menu_toggle') }}"
                data-testid="mobile-menu-toggle"
            >
                <x-ui.material-icon name="menu" class="w-6 h-6 shrink-0" />
            </button>

            <div
                id="site-mobile-menu"
                popover="auto"
                class="tiqnia-mobile-menu md:hidden"
                data-testid="mobile-menu-popover"
            >
                <div class="flex items-center justify-between gap-3 pb-3 mb-3 border-b border-[var(--color-border)]">
                    <span class="font-bold text-base text-[var(--color-primary)]">{{ $shell->companyName }}</span>
                    <button
                        type="button"
                        popovertarget="site-mobile-menu"
                        popovertargetaction="hide"
                        aria-label="{{ __('ui.menu_close') }}"
                        class="inline-flex items-center justify-center min-h-[44px] min-w-[44px] rounded-lg border border-[var(--color-border)] text-[var(--color-text)] hover:border-[var(--color-primary)]"
                    >
                        <x-ui.material-icon name="close" class="w-5 h-5 shrink-0" />
                    </button>
                </div>

                <ul class="flex flex-col gap-1.5">
                    @foreach ($shell->headerLinks as $item)
                        <li>
                            <a
                                href="{{ $item['href'] }}"
                                @if (($item['href'] ?? '') === '#') data-noop-link="true" @endif
                                @if ($item['openInNewTab']) target="_blank" rel="noopener noreferrer" @endif
                                @if ($item['isCurrent']) aria-current="page" @endif
                                @class([
                                    'flex items-center justify-between gap-2 min-h-[44px] px-3.5 rounded-lg text-base font-medium transition-colors',
                                    'bg-[var(--color-primary)] text-white font-semibold' => $item['isCta'],
                                    'tiqnia-nav-link text-[var(--color-text)] hover:bg-[var(--color-surface)]' => ! $item['isCta'],
                                ])
                            >
                                <span>{{ $item['label'] }}</span>
                                @if ($item['openInNewTab'])
                                    <x-ui.material-icon name="open_in_new" class="w-4 h-4 shrink-0" />
                                @else
                                    <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0 opacity-70" />
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if ($shell->storeCartEnabled)
                    <div class="mt-3 pt-3 border-t border-[var(--color-border)] flex flex-col gap-1.5">
                        <a
                            href="{{ $trackOrderHref }}"
                            data-testid="mobile-track-order-link"
                            class="flex items-center justify-between gap-2 min-h-[44px] px-3.5 rounded-lg text-sm font-medium text-[var(--color-text)] hover:bg-[var(--color-surface)]"
                        >
                            <span class="inline-flex items-center gap-2">
                                <x-ui.material-icon name="local_shipping" class="w-4 h-4 shrink-0 text-[var(--color-primary)]" />
                                <span>{{ __('ui.track_order_page_title') }}</span>
                            </span>
                            <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0 opacity-70" />
                        </a>
                        <a
                            href="{{ $warrantyHref }}"
                            data-testid="mobile-warranty-link"
                            class="flex items-center justify-between gap-2 min-h-[44px] px-3.5 rounded-lg text-sm font-medium text-[var(--color-text)] hover:bg-[var(--color-surface)]"
                        >
                            <span class="inline-flex items-center gap-2">
                                <x-ui.material-icon name="verified_user" class="w-4 h-4 shrink-0 text-[var(--color-primary)]" />
                                <span>{{ __('ui.warranty_page_title') }}</span>
                            </span>
                            <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0 opacity-70" />
                        </a>
                        <a
                            href="{{ $bundlesHref }}"
                            data-testid="mobile-bundles-link"
                            class="flex items-center justify-between gap-2 min-h-[44px] px-3.5 rounded-lg text-sm font-medium text-[var(--color-text)] hover:bg-[var(--color-surface)]"
                        >
                            <span class="inline-flex items-center gap-2">
                                <x-ui.material-icon name="inventory" class="w-4 h-4 shrink-0 text-[var(--color-primary)]" />
                                <span>{{ __('ui.bundles_page_title') }}</span>
                            </span>
                            <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0 opacity-70" />
                        </a>
                    </div>
                @endif

                @if ($shell->customerAccountsEnabled)
                    <div class="mt-3 pt-3 border-t border-[var(--color-border)]">
                        <a
                            href="{{ $accountHref }}"
                            data-testid="mobile-account-link"
                            class="w-full inline-flex items-center justify-center gap-2 min-h-[44px] px-3.5 rounded-lg border border-[var(--color-border)] text-sm font-semibold text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
                        >
                            <x-ui.material-icon name="person" class="w-4 h-4 shrink-0" />
                            <span>{{ $isCustomerLoggedIn ? __('ui.customer_nav_my_account') : __('ui.customer_login_title') }}</span>
                        </a>
                    </div>
                @endif

                @if ($shell->pwaShowInstallButton)
                    <div class="mt-3 pt-3 border-t border-[var(--color-border)]" data-pwa-install-container hidden>
                        <button
                            type="button"
                            data-pwa-install
                            data-testid="mobile-pwa-install"
                            data-status-installed="{{ __('ui.pwa_install_success') }}"
                            data-status-aborted="{{ __('ui.pwa_install_canceled') }}"
                            data-status-error="{{ __('ui.pwa_install_error') }}"
                            hidden
                            class="w-full inline-flex items-center justify-center gap-2 min-h-[44px] px-3.5 rounded-lg border border-[var(--color-primary)]/30 bg-[var(--color-primary)]/5 text-sm font-semibold text-[var(--color-primary)] hover:bg-[var(--color-primary)] hover:text-white transition-colors"
                        >
                            <x-ui.material-icon name="download" class="w-4 h-4 shrink-0" />
                            <span>{{ __('ui.pwa_install_button') }}</span>
                        </button>
                    </div>
                @endif
            </div>
        </nav>
    </div>
</header>
