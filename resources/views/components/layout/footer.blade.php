@props(['shell'])

<footer @class([
    'border-t border-[var(--color-border)] bg-[var(--color-surface-card)] pt-12',
    'pb-24' => $shell->showMobileActionBar,
    'pb-8' => ! $shell->showMobileActionBar,
    'md:pb-24' => $shell->showWhatsappFab,
    'md:pb-8' => ! $shell->showWhatsappFab,
])>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 pb-10 border-b border-[var(--color-border)]">
            <div class="space-y-4">
                <a href="{{ $shell->isRtl ? '/' : '/en' }}" class="inline-flex items-center gap-3">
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
                <p class="text-sm text-[var(--color-text-muted)] leading-relaxed">
                    {{ $shell->tagline }}
                </p>

                @if ($shell->pwaShowInstallButton)
                    <div class="pt-1" data-pwa-install-container hidden>
                        <button
                            type="button"
                            data-pwa-install
                            data-testid="footer-pwa-install"
                            data-status-installed="{{ __('ui.pwa_install_success') }}"
                            data-status-aborted="{{ __('ui.pwa_install_canceled') }}"
                            data-status-error="{{ __('ui.pwa_install_error') }}"
                            hidden
                            class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-lg border border-[var(--color-primary)]/30 bg-[var(--color-primary)]/5 text-sm font-semibold text-[var(--color-primary)] hover:bg-[var(--color-primary)] hover:text-white transition-colors"
                        >
                            <x-ui.material-icon name="download" class="w-4 h-4 shrink-0" />
                            <span>{{ __('ui.pwa_install_button') }}</span>
                        </button>
                        <p class="mt-1.5 text-xs text-[var(--color-text-muted)]" role="status" data-pwa-install-status></p>
                    </div>
                @endif

                @if (count($shell->socialLinks) > 0)
                    <div class="pt-2" data-testid="footer-social-links">
                        <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-text-muted)] mb-2">
                            {{ __('ui.follow_us') }}
                        </p>
                        <ul class="flex flex-wrap gap-2">
                            @foreach ($shell->socialLinks as $social)
                                <li>
                                    <a
                                        href="{{ $social['url'] }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3 rounded-lg border border-[var(--color-border)] text-sm font-medium text-[var(--color-secondary-dark)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
                                    >
                                        <span>{{ $social['label'] }}</span>
                                        <x-ui.material-icon name="open_in_new" class="w-4 h-4 shrink-0" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <div>
                <h2 class="text-base font-bold text-[var(--color-text)] mb-4">{{ __('ui.quick_links') }}</h2>
                <ul class="space-y-1.5">
                    @foreach ($shell->footerQuickLinks as $item)
                        <li>
                            <a
                                href="{{ $item['href'] }}"
                                @if ($item['openInNewTab']) target="_blank" rel="noopener noreferrer" @endif
                                class="inline-flex items-center gap-1.5 min-h-[44px] text-sm text-[var(--color-text-muted)] hover:text-[var(--color-primary)] transition-colors"
                            >
                                <span>{{ $item['label'] }}</span>
                                @if ($item['openInNewTab'])
                                    <x-ui.material-icon name="open_in_new" class="w-3.5 h-3.5 shrink-0" />
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h2 class="text-base font-bold text-[var(--color-text)] mb-4">{{ __('ui.services_links') }}</h2>
                <ul class="space-y-1.5">
                    @foreach ($shell->footerServiceLinks as $item)
                        <li>
                            <a
                                href="{{ $item['href'] }}"
                                @if ($item['openInNewTab']) target="_blank" rel="noopener noreferrer" @endif
                                class="inline-flex items-center gap-1.5 min-h-[44px] text-sm text-[var(--color-text-muted)] hover:text-[var(--color-primary)] transition-colors"
                            >
                                <span>{{ $item['label'] }}</span>
                                @if ($item['openInNewTab'])
                                    <x-ui.material-icon name="open_in_new" class="w-3.5 h-3.5 shrink-0" />
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="space-y-3">
                <h2 class="text-base font-bold text-[var(--color-text)] mb-4">{{ __('ui.contact_info') }}</h2>
                <p class="flex items-start gap-2 text-sm text-[var(--color-text-muted)] leading-relaxed">
                    <x-ui.material-icon name="location_on" class="w-5 h-5 shrink-0 text-[var(--color-primary)] mt-0.5" />
                    <span>{{ $shell->address }}</span>
                </p>
                <p class="flex items-start gap-2 text-sm text-[var(--color-text-muted)]">
                    <x-ui.material-icon name="schedule" class="w-5 h-5 shrink-0 text-[var(--color-primary)] mt-0.5" />
                    <span>
                        <span class="font-medium text-[var(--color-text)] me-1">{{ __('ui.working_hours_label') }}: </span><span>{{ $shell->workingHours }}</span>
                    </span>
                </p>
                <div>
                    <a
                        href="{{ $shell->phoneHref }}"
                        class="inline-flex items-center gap-2 min-h-[44px] text-sm font-semibold text-[var(--color-secondary-dark)] hover:text-[var(--color-primary)] transition-colors"
                    >
                        <x-ui.material-icon name="call" class="w-4 h-4 shrink-0" />
                        <span dir="ltr">{{ $shell->phone }}</span>
                    </a>
                </div>
                @if ($shell->publicEmail !== '')
                    <div>
                        <a
                            href="mailto:{{ $shell->publicEmail }}"
                            class="inline-flex items-center gap-2 min-h-[44px] text-sm font-semibold text-[var(--color-secondary-dark)] hover:text-[var(--color-primary)] transition-colors break-all"
                        >
                            <x-ui.material-icon name="mail" class="w-4 h-4 shrink-0" />
                            <span dir="ltr">{{ $shell->publicEmail }}</span>
                        </a>
                    </div>
                @endif
            </div>
        </div>

        @if ($shell->storeCartEnabled)
            @php
                $footerTrackUrl = $shell->isRtl ? '/track-order' : '/en/track-order';
                $footerWarrantyUrl = $shell->isRtl ? '/warranty' : '/en/warranty';
                $footerBundlesUrl = $shell->isRtl ? '/bundles' : '/en/bundles';
                $footerCompareUrl = $shell->isRtl ? '/compare' : '/en/compare';
            @endphp
            <div class="py-5 border-b border-[var(--color-border)] flex flex-wrap items-center justify-center sm:justify-start gap-3">
                <a
                    href="{{ $footerTrackUrl }}"
                    data-testid="footer-track-order-link"
                    class="inline-flex items-center gap-2 min-h-[44px] px-4 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] text-sm font-semibold text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
                >
                    <x-ui.material-icon name="local_shipping" class="w-4 h-4 shrink-0 text-[var(--color-primary)]" />
                    <span>{{ __('ui.track_order_page_title') }}</span>
                </a>
                <a
                    href="{{ $footerWarrantyUrl }}"
                    data-testid="footer-warranty-link"
                    class="inline-flex items-center gap-2 min-h-[44px] px-4 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] text-sm font-semibold text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
                >
                    <x-ui.material-icon name="verified_user" class="w-4 h-4 shrink-0 text-[var(--color-primary)]" />
                    <span>{{ __('ui.warranty_page_title') }}</span>
                </a>
                <a
                    href="{{ $footerBundlesUrl }}"
                    data-testid="footer-bundles-link"
                    class="inline-flex items-center gap-2 min-h-[44px] px-4 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] text-sm font-semibold text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
                >
                    <x-ui.material-icon name="inventory" class="w-4 h-4 shrink-0 text-[var(--color-primary)]" />
                    <span>{{ __('ui.bundles_page_title') }}</span>
                </a>
                <a
                    href="{{ $footerCompareUrl }}"
                    data-testid="footer-compare-link"
                    class="inline-flex items-center gap-2 min-h-[44px] px-4 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] text-sm font-semibold text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
                >
                    <x-ui.material-icon name="compare_arrows" class="w-4 h-4 shrink-0 text-[var(--color-primary)]" />
                    <span>{{ __('ui.compare_title') }}</span>
                </a>
            </div>
        @endif

        <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-2 text-sm text-[var(--color-text-muted)]">
            <p>&copy; {{ date('Y') }} {{ $shell->companyName }} — {{ __('ui.rights') }}</p>
            <p dir="ltr">{{ $shell->domain }}</p>
        </div>
    </div>
</footer>
