@props(['data', 'background', 'anchorId' => null, 'shell', 'isFirstHeading' => false])

@php
    $inverted = $background->isInverted();
    $headingTag = $isFirstHeading ? 'h1' : 'h2';
@endphp

<section
    @if ($anchorId) id="{{ $anchorId }}" @endif
    data-block-type="cta_banner"
    class="w-full py-14 md:py-20 {{ $background->sectionClasses() }}"
>
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div @class([
            'p-8 sm:p-12 rounded-[var(--radius-card)] border text-center space-y-6 shadow-md',
            'bg-white/10 border-white/20 text-white' => $inverted,
            'tiqnia-bg-brand-gradient border-transparent text-white' => ! $inverted,
        ])>
            @if ($data['heading'] !== '')
                <{{ $headingTag }} class="text-2xl sm:text-3xl lg:text-4xl font-bold text-white leading-tight">
                    {{ $data['heading'] }}
                </{{ $headingTag }}>
            @endif

            @if ($data['body'] !== '')
                <p class="text-base sm:text-lg text-slate-100 max-w-2xl mx-auto leading-relaxed">
                    {{ $data['body'] }}
                </p>
            @endif

            <div class="flex flex-wrap items-center justify-center gap-4 pt-2">
                @if ($data['cta_label'] !== '')
                    <a
                        href="{{ $data['cta_url'] ?? $shell->whatsappHref }}"
                        class="inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-3 rounded-[var(--radius-card)] bg-white text-[var(--color-primary)] hover:bg-slate-100 font-bold transition-colors"
                    >
                        <span>{{ $data['cta_label'] }}</span>
                        <x-ui.material-icon name="arrow_forward" class="w-5 h-5 shrink-0" />
                    </a>
                @endif

                @if ($data['show_whatsapp_button'])
                    <a
                        href="{{ $shell->whatsappHref }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-3 rounded-[var(--radius-card)] bg-[var(--color-whatsapp)] hover:bg-[var(--color-whatsapp-hover)] text-white font-semibold transition-colors"
                    >
                        <span>{{ __('ui.whatsapp_cta') }}</span>
                        <x-ui.material-icon name="open_in_new" class="w-4 h-4 shrink-0" />
                    </a>
                @endif

                @if ($data['show_phone_button'])
                    <a
                        href="{{ $shell->phoneHref }}"
                        class="inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-3 rounded-[var(--radius-card)] border border-white/50 text-white hover:bg-white/10 font-semibold transition-colors"
                    >
                        <x-ui.material-icon name="call" class="w-5 h-5 shrink-0" />
                        <span dir="ltr">{{ $shell->phone }}</span>
                    </a>
                @endif
            </div>
        </div>
    </div>
</section>
