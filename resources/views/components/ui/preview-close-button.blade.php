<button
    type="button"
    data-testid="preview-close-button"
    x-data="{
        closePreview() {
            try {
                if (window.opener && !window.opener.closed) {
                    window.opener.focus();
                    window.close();
                    return;
                }
            } catch (e) {}

            window.close();
            setTimeout(() => {
                if (!window.closed) {
                    if (document.referrer && document.referrer.startsWith(window.location.origin)) {
                        window.location.href = document.referrer;
                    } else {
                        window.location.href = '/admin';
                    }
                }
            }, 150);
        }
    }"
    x-on:click="closePreview()"
    class="inline-flex min-h-[34px] items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-1 text-xs font-bold text-white shadow-sm hover:bg-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-1 focus-visible:ring-slate-900 transition-colors cursor-pointer"
>
    <x-ui.material-icon name="close" class="h-4 w-4 shrink-0" />
    <span>{{ __('ui.preview_close_and_return') }}</span>
</button>
