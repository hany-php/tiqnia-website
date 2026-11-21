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
                alt="{{ $shell->companyName }}"
                width="40"
                height="40"
                class="h-10 w-10 object-contain rounded-lg"
            >
            <span class="font-bold text-xl text-[var(--color-primary)]">{{ $shell->companyName }}</span>
        </a>

        <nav aria-label="{{ __('ui.primary_navigation') }}" class="flex items-center gap-2 sm:gap-3">
            <ul class="hidden md:flex items-center gap-1 lg:gap-2">
                @foreach ($shell->headerLinks as $item)
                    <li>
                        <a
                            href="{{ $item['href'] }}"
                            @if ($item['openInNewTab']) target="_blank" rel="noopener noreferrer" @endif
                            @if ($item['isCurrent']) aria-current="page" @endif
                            @class([
                                'inline-flex items-center justify-center min-h-[44px] px-3.5 text-sm font-medium rounded-lg transition-colors whitespace-nowrap',
                                'bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] text-white font-semibold' => $item['isCta'],
                                'tiqnia-nav-link text-[var(--color-text)] hover:text-[var(--color-primary)]' => ! $item['isCta'],
                            ])
                        >
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>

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
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79Z" />
                        </svg>
                    </span>
                    <span data-theme-icon="to-light" class="items-center justify-center" aria-hidden="true">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="4" />
                            <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32 1.41-1.41" />
                        </svg>
                    </span>
                </button>
            @endif

            <a
                href="{{ $shell->switchLocaleUrl }}"
                data-testid="lang-switch"
                hreflang="{{ $shell->isRtl ? 'en' : 'ar' }}"
                lang="{{ $shell->isRtl ? 'en' : 'ar' }}"
                aria-label="{{ __('ui.language_switcher_label') }}"
                class="inline-flex items-center justify-center min-h-[44px] px-3.5 rounded-lg border border-[var(--color-border)] text-sm font-medium text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors whitespace-nowrap"
            >
                {{ __('ui.switch_language') }}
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
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>

            <div
                id="site-mobile-menu"
                popover="auto"
                class="md:hidden"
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
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <ul class="flex flex-col gap-1.5">
                    @foreach ($shell->headerLinks as $item)
                        <li>
                            <a
                                href="{{ $item['href'] }}"
                                @if ($item['openInNewTab']) target="_blank" rel="noopener noreferrer" @endif
                                @if ($item['isCurrent']) aria-current="page" @endif
                                @class([
                                    'flex items-center justify-between min-h-[44px] px-3.5 rounded-lg text-base font-medium transition-colors',
                                    'bg-[var(--color-primary)] text-white font-semibold' => $item['isCta'],
                                    'tiqnia-nav-link text-[var(--color-text)] hover:bg-[var(--color-surface)]' => ! $item['isCta'],
                                ])
                            >
                                <span>{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </nav>
    </div>
</header>
