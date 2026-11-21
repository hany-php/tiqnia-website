@props(['shell'])

@if ($shell->showWhatsappFab)
    <a
        href="{{ $shell->whatsappHref }}"
        target="_blank"
        rel="noopener noreferrer"
        data-testid="whatsapp-fab"
        aria-label="{{ __('ui.whatsapp_chat_label') }}"
        class="hidden md:inline-flex fixed bottom-6 end-6 z-40 items-center gap-2 rounded-full bg-[var(--color-whatsapp)] hover:bg-[var(--color-whatsapp-hover)] text-white px-5 min-h-[48px] text-sm font-semibold shadow-lg transition-colors"
    >
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12.04 2a9.94 9.94 0 0 0-8.46 15.17L2 22l4.97-1.54A9.96 9.96 0 1 0 12.04 2Zm5.82 14.12c-.25.7-1.45 1.34-2 1.42-.52.08-1.18.11-1.9-.12-.44-.14-1-.32-1.72-.63-3.03-1.31-5.01-4.38-5.16-4.58-.15-.2-1.23-1.64-1.23-3.13 0-1.5.78-2.23 1.06-2.54.27-.3.6-.38.8-.38h.58c.19 0 .44-.07.69.53.25.6.86 2.1.94 2.25.07.15.12.33.02.53-.1.2-.15.33-.3.51-.15.18-.32.4-.45.53-.15.15-.31.32-.13.62.17.3.78 1.29 1.67 2.09 1.15 1.03 2.12 1.35 2.42 1.5.3.15.48.12.66-.08.17-.2.75-.87.95-1.17.2-.3.4-.25.67-.15.27.1 1.75.83 2.05.98.3.15.5.22.58.35.07.13.07.75-.18 1.45Z" />
        </svg>
        <span>{{ __('ui.whatsapp_cta') }}</span>
    </a>
@endif

@if ($shell->showMobileActionBar)
    <div
        data-testid="mobile-action-bar"
        class="md:hidden fixed bottom-0 inset-x-0 z-40 border-t border-[var(--color-border)] bg-[var(--color-surface-card)]/95 backdrop-blur px-4 py-2.5 shadow-lg"
    >
        <div class="grid grid-cols-2 gap-3 max-w-md mx-auto">
            <a
                href="{{ $shell->phoneHref }}"
                data-testid="mobile-call-action"
                class="inline-flex items-center justify-center gap-2 min-h-[44px] rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] text-white text-sm font-semibold transition-colors"
            >
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92Z" />
                </svg>
                <span>{{ __('ui.call_now') }}</span>
            </a>

            <a
                href="{{ $shell->whatsappHref }}"
                target="_blank"
                rel="noopener noreferrer"
                data-testid="mobile-whatsapp-action"
                class="inline-flex items-center justify-center gap-2 min-h-[44px] rounded-[var(--radius-card)] bg-[var(--color-whatsapp)] hover:bg-[var(--color-whatsapp-hover)] text-white text-sm font-semibold transition-colors"
            >
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12.04 2a9.94 9.94 0 0 0-8.46 15.17L2 22l4.97-1.54A9.96 9.96 0 1 0 12.04 2Zm5.82 14.12c-.25.7-1.45 1.34-2 1.42-.52.08-1.18.11-1.9-.12-.44-.14-1-.32-1.72-.63-3.03-1.31-5.01-4.38-5.16-4.58-.15-.2-1.23-1.64-1.23-3.13 0-1.5.78-2.23 1.06-2.54.27-.3.6-.38.8-.38h.58c.19 0 .44-.07.69.53.25.6.86 2.1.94 2.25.07.15.12.33.02.53-.1.2-.15.33-.3.51-.15.18-.32.4-.45.53-.15.15-.31.32-.13.62.17.3.78 1.29 1.67 2.09 1.15 1.03 2.12 1.35 2.42 1.5.3.15.48.12.66-.08.17-.2.75-.87.95-1.17.2-.3.4-.25.67-.15.27.1 1.75.83 2.05.98.3.15.5.22.58.35.07.13.07.75-.18 1.45Z" />
                </svg>
                <span>{{ __('ui.whatsapp_cta') }}</span>
            </a>
        </div>
    </div>
@endif
