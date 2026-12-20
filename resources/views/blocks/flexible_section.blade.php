@props(['data', 'background', 'anchorId' => null, 'shell', 'isFirstHeading' => false])

@php
    $inverted = $background->isInverted();
    $paddingClass = match ($data['padding'] ?? 'normal') {
        'compact' => 'py-8 md:py-12',
        'spacious' => 'py-16 md:py-24',
        default => 'py-12 md:py-16',
    };
    $widgets = is_array($data['widgets'] ?? null) ? $data['widgets'] : [];
    $spanClasses = [
        '12' => 'lg:col-span-12',
        '6' => 'lg:col-span-6',
        '4' => 'lg:col-span-4',
        '3' => 'lg:col-span-3',
    ];
    $headingConsumed = false;
@endphp

<section
    @if ($anchorId) id="{{ $anchorId }}" @endif
    data-block-type="flexible_section"
    class="w-full {{ $paddingClass }} {{ $background->sectionClasses() }}"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if (count($widgets) > 0)
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">
                @foreach ($widgets as $widget)
                    @php
                        $widgetType = (string) ($widget['type'] ?? '');
                        $widgetData = is_array($widget['data'] ?? null) ? $widget['data'] : [];
                        $span = (string) ($widget['span'] ?? '12');
                        $colClass = $spanClasses[$span] ?? 'lg:col-span-12';
                        $widgetIsFirstHeading = $isFirstHeading && ! $headingConsumed && $widgetType === 'heading';
                        if ($widgetIsFirstHeading) {
                            $headingConsumed = true;
                        }
                    @endphp

                    @php
                        $wStyle = is_array($widget['style'] ?? null) ? $widget['style'] : [];
                        $wInlineStyles = [];
                        $hasCustomColor = ! empty($wStyle['text_color']);
                        $hasCustomSize = ! empty($wStyle['font_size']);
                        if ($hasCustomColor) {
                            $wInlineStyles[] = '--w-color: '.$wStyle['text_color'];
                            $wInlineStyles[] = 'color: '.$wStyle['text_color'];
                        }
                        if (! empty($wStyle['bg_color'])) {
                            $wInlineStyles[] = 'background-color: '.$wStyle['bg_color'];
                        }
                        $wSizePx = match ($wStyle['font_size'] ?? '') {
                            'sm' => '0.875rem',
                            'base' => '1rem',
                            'lg' => '1.25rem',
                            'xl' => '1.5rem',
                            '2xl' => '2rem',
                            '3xl' => '2.75rem',
                            default => null,
                        };
                        if ($wSizePx !== null) {
                            $wInlineStyles[] = '--w-font-size: '.$wSizePx;
                        }
                        $wExtraClasses = trim(implode(' ', array_filter([
                            match ($wStyle['align'] ?? '') {
                                'start' => 'text-start',
                                'center' => 'text-center',
                                'end' => 'text-end',
                                default => '',
                            },
                            match ($wStyle['padding'] ?? '') {
                                'sm' => 'p-3',
                                'md' => 'p-5',
                                'lg' => 'p-8',
                                default => '',
                            },
                            match ($wStyle['radius'] ?? '') {
                                'none' => 'rounded-none',
                                'sm' => 'rounded-md',
                                'md' => 'rounded-xl',
                                'lg' => 'rounded-2xl',
                                'full' => 'rounded-3xl',
                                default => '',
                            },
                            match ($wStyle['shadow'] ?? '') {
                                'none' => 'shadow-none',
                                'sm' => 'shadow-sm',
                                'md' => 'shadow-md',
                                'xl' => 'shadow-xl',
                                default => '',
                            },
                        ])));
                    @endphp
                    <div
                        data-flex-widget="{{ $widgetType }}"
                        data-flex-span="{{ $span }}"
                        @if (! empty($studioMode))
                            data-studio-widget="{{ $loop->index }}"
                            data-studio-parent-section="{{ $blockIndex ?? 0 }}"
                            draggable="true"
                        @endif
                        @if ($hasCustomColor) data-has-custom-color="1" @endif
                        @if ($hasCustomSize) data-has-custom-size="1" @endif
                        @if ($wInlineStyles !== []) style="{{ implode('; ', $wInlineStyles) }}" @endif
                        class="{{ $colClass }} min-w-0 {{ $wExtraClasses }}"
                    >
                        @if ($widgetType === 'heading')
                            @php
                                $tag = $widgetIsFirstHeading ? 'h1' : ($widgetData['level'] ?? 'h2');
                                $alignClass = ($widgetData['align'] ?? 'start') === 'center' ? 'text-center mx-auto max-w-3xl' : 'text-start';
                                $sizeClass = match ($tag) {
                                    'h1' => 'text-3xl sm:text-4xl lg:text-5xl',
                                    'h3' => 'text-xl sm:text-2xl',
                                    'h4' => 'text-lg sm:text-xl',
                                    default => 'text-2xl sm:text-3xl lg:text-4xl',
                                };
                            @endphp
                            <div class="{{ $alignClass }}">
                                @if (($widgetData['eyebrow'] ?? '') !== '')
                                    @php
                                        $eyebrowInline = [];
                                        if (! empty($wStyle['eyebrow_color'])) {
                                            $eyebrowInline[] = 'color: '.$wStyle['eyebrow_color'].' !important';
                                        }
                                        $eyebrowPx = match ($wStyle['eyebrow_size'] ?? '') {
                                            'xs' => '0.75rem',
                                            'sm' => '0.875rem',
                                            'base' => '1rem',
                                            'lg' => '1.125rem',
                                            default => null,
                                        };
                                        if ($eyebrowPx !== null) {
                                            $eyebrowInline[] = 'font-size: '.$eyebrowPx.' !important';
                                        }
                                    @endphp
                                    <p
                                        data-flex-eyebrow="1"
                                        @if ($eyebrowInline !== []) style="{{ implode('; ', $eyebrowInline) }}" @endif
                                        @class([
                                            'text-xs sm:text-sm font-bold uppercase tracking-wider mb-2',
                                            'text-sky-200' => $inverted,
                                            'text-[var(--color-secondary-dark)]' => ! $inverted,
                                        ])
                                    >
                                        {{ $widgetData['eyebrow'] }}
                                    </p>
                                @endif
                                @if (($widgetData['heading'] ?? '') !== '')
                                    <{{ $tag }} @class([
                                        $sizeClass.' font-bold leading-tight',
                                        'text-white' => $inverted,
                                        'text-[var(--color-text)]' => ! $inverted,
                                    ])>
                                        {{ $widgetData['heading'] }}
                                        @if (($widgetData['highlight_text'] ?? '') !== '')
                                            <span @if (! empty($wStyle['accent_color'])) style="color: {{ $wStyle['accent_color'] }} !important" @endif @class([
                                                'text-sky-200' => $inverted,
                                                'text-[var(--color-primary)]' => ! $inverted,
                                            ])>
                                                {{ $widgetData['highlight_text'] }}
                                            </span>
                                        @endif
                                    </{{ $tag }}>
                                @endif
                            </div>

                        @elseif ($widgetType === 'rich_text' || $widgetType === 'safe_html')
                            <div @class([
                                'prose prose-sm sm:prose-base max-w-none leading-relaxed',
                                'prose-invert text-slate-100' => $inverted,
                                'text-[var(--color-text-muted)]' => ! $inverted,
                            ])>
                                {!! $widgetData['html'] ?? '' !!}
                            </div>

                        @elseif ($widgetType === 'image')
                            @php
                                $aspectClass = match ($widgetData['aspect'] ?? 'auto') {
                                    '16/9' => 'aspect-video object-cover',
                                    '4/3' => 'aspect-[4/3] object-cover',
                                    '1/1' => 'aspect-square object-cover',
                                    default => 'h-auto object-cover',
                                };
                            @endphp
                            <figure class="space-y-2">
                                @if (! empty($widgetData['link_url']))
                                    <a href="{{ $widgetData['link_url'] }}" class="block overflow-hidden rounded-[var(--radius-card)]">
                                        <img
                                            src="{{ $widgetData['url'] }}"
                                            alt="{{ $widgetData['alt'] ?: ($widgetData['caption'] ?? '') }}"
                                            loading="lazy"
                                            class="w-full {{ $aspectClass }} rounded-[var(--radius-card)] border border-[var(--color-border)] shadow-sm transition-transform duration-300 hover:scale-[1.01]"
                                        >
                                    </a>
                                @else
                                    <img
                                        src="{{ $widgetData['url'] }}"
                                        alt="{{ $widgetData['alt'] ?: ($widgetData['caption'] ?? '') }}"
                                        loading="lazy"
                                        class="w-full {{ $aspectClass }} rounded-[var(--radius-card)] border border-[var(--color-border)] shadow-sm"
                                    >
                                @endif
                                @if (($widgetData['caption'] ?? '') !== '')
                                    <figcaption @class([
                                        'text-xs sm:text-sm',
                                        'text-slate-200' => $inverted,
                                        'text-[var(--color-text-muted)]' => ! $inverted,
                                    ])>
                                        {{ $widgetData['caption'] }}
                                    </figcaption>
                                @endif
                            </figure>

                        @elseif ($widgetType === 'youtube')
                            <div class="overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-black shadow-md aspect-video">
                                <iframe
                                    src="{{ $widgetData['embed_url'] }}"
                                    title="{{ $widgetData['title'] }}"
                                    loading="lazy"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                    allowfullscreen
                                    referrerpolicy="strict-origin-when-cross-origin"
                                    class="w-full h-full border-0"
                                ></iframe>
                            </div>

                        @elseif ($widgetType === 'buttons')
                            @php
                                $btnAlign = ($widgetData['align'] ?? 'start') === 'center' ? 'justify-center' : 'justify-start';
                            @endphp
                            <div class="flex flex-wrap items-center gap-3 {{ $btnAlign }}">
                                @foreach ($widgetData['buttons'] ?? [] as $button)
                                    @php
                                        $btnStyle = match ($button['style'] ?? 'primary') {
                                            'whatsapp' => 'bg-[var(--color-whatsapp)] hover:bg-[var(--color-whatsapp-hover)] text-white',
                                            'outline' => $inverted
                                                ? 'border border-white/30 text-white hover:bg-white/10'
                                                : 'border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]',
                                            default => $inverted
                                                ? 'bg-white text-[var(--color-primary)] hover:bg-slate-100'
                                                : 'bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] text-white',
                                        };
                                    @endphp
                                    <a
                                        href="{{ $button['url'] }}"
                                        class="inline-flex items-center justify-center gap-2 min-h-[44px] px-6 py-3 rounded-[var(--radius-card)] text-sm font-semibold transition-colors {{ $btnStyle }}"
                                    >
                                        <span>{{ $button['label'] }}</span>
                                        <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
                                    </a>
                                @endforeach
                            </div>

                        @elseif ($widgetType === 'icon_box')
                            <article class="tiqnia-card h-full p-6 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] shadow-xs">
                                <div class="inline-flex items-center justify-center w-11 h-11 rounded-xl bg-[var(--color-accent-tint)] text-[var(--color-primary)] mb-4" @if (! empty($wStyle['accent_color'])) style="color: {{ $wStyle['accent_color'] }} !important" @endif>
                                    <x-ui.material-icon :name="$widgetData['icon']" class="w-5 h-5" />
                                </div>
                                <h3 class="text-lg font-bold text-[var(--color-text)] mb-2">
                                    @if (! empty($widgetData['url']))
                                        <a href="{{ $widgetData['url'] }}" class="tiqnia-card-link hover:text-[var(--color-primary)] transition-colors">
                                            {{ $widgetData['title'] }}
                                        </a>
                                    @else
                                        {{ $widgetData['title'] }}
                                    @endif
                                </h3>
                                @if (($widgetData['description'] ?? '') !== '')
                                    <p class="text-sm text-[var(--color-text-muted)] leading-relaxed">
                                        {{ $widgetData['description'] }}
                                    </p>
                                @endif
                            </article>

                        @elseif ($widgetType === 'alert_banner')
                            @php
                                $alertToneClasses = match ($widgetData['tone'] ?? 'info') {
                                    'success' => 'border-[var(--color-success-border)] bg-[var(--color-success-bg)] text-[var(--color-success)]',
                                    'warning' => 'border-amber-300 bg-amber-50 text-amber-900',
                                    'promo' => 'border-[var(--color-accent-border)] bg-[var(--color-accent-tint)] text-[var(--color-accent-text)]',
                                    default => 'border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)]',
                                };
                            @endphp
                            <div role="note" class="flex items-start gap-3 p-4 sm:p-5 rounded-[var(--radius-card)] border {{ $alertToneClasses }} shadow-2xs">
                                <x-ui.material-icon name="info" class="w-5 h-5 shrink-0 mt-0.5" />
                                <div class="space-y-1">
                                    @if (($widgetData['title'] ?? '') !== '')
                                        <p class="font-bold text-sm sm:text-base">{{ $widgetData['title'] }}</p>
                                    @endif
                                    <p class="text-sm leading-relaxed opacity-95">{{ $widgetData['message'] }}</p>
                                </div>
                            </div>

                        @elseif ($widgetType === 'countdown_timer')
                            <div
                                data-tiqnia-countdown
                                data-countdown-target="{{ $widgetData['target_iso'] }}"
                                class="p-6 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] text-center shadow-xs"
                            >
                                @if (($widgetData['heading'] ?? '') !== '')
                                    <h3 class="text-lg sm:text-xl font-bold mb-4">{{ $widgetData['heading'] }}</h3>
                                @endif
                                <div data-countdown-grid dir="ltr" class="grid grid-cols-4 gap-3 max-w-md mx-auto">
                                    <div class="p-3 rounded-xl bg-[var(--color-surface)] border border-[var(--color-border)]">
                                        <span data-countdown-days class="block text-2xl font-extrabold text-[var(--color-primary)]">0</span>
                                        <span class="text-[11px] font-semibold text-[var(--color-text-muted)]">{{ __('ui.countdown_days') }}</span>
                                    </div>
                                    <div class="p-3 rounded-xl bg-[var(--color-surface)] border border-[var(--color-border)]">
                                        <span data-countdown-hours class="block text-2xl font-extrabold text-[var(--color-primary)]">0</span>
                                        <span class="text-[11px] font-semibold text-[var(--color-text-muted)]">{{ __('ui.countdown_hours') }}</span>
                                    </div>
                                    <div class="p-3 rounded-xl bg-[var(--color-surface)] border border-[var(--color-border)]">
                                        <span data-countdown-minutes class="block text-2xl font-extrabold text-[var(--color-primary)]">0</span>
                                        <span class="text-[11px] font-semibold text-[var(--color-text-muted)]">{{ __('ui.countdown_minutes') }}</span>
                                    </div>
                                    <div class="p-3 rounded-xl bg-[var(--color-surface)] border border-[var(--color-border)]">
                                        <span data-countdown-seconds class="block text-2xl font-extrabold text-[var(--color-primary)]">0</span>
                                        <span class="text-[11px] font-semibold text-[var(--color-text-muted)]">{{ __('ui.countdown_seconds') }}</span>
                                    </div>
                                </div>
                                <p data-countdown-expired hidden class="text-sm font-semibold text-[var(--color-text-muted)]">
                                    {{ $widgetData['expired_text'] }}
                                </p>
                            </div>

                        @elseif ($widgetType === 'progress_bars')
                            <div class="p-6 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] shadow-xs space-y-4">
                                @if (($widgetData['heading'] ?? '') !== '')
                                    <h3 class="text-lg font-bold">{{ $widgetData['heading'] }}</h3>
                                @endif
                                @foreach ($widgetData['bars'] ?? [] as $bar)
                                    <div class="space-y-1.5">
                                        <div class="flex items-center justify-between text-sm font-semibold">
                                            <span>{{ $bar['label'] }}</span>
                                            <span dir="ltr" class="text-[var(--color-primary)]">{{ $bar['percent'] }}%</span>
                                        </div>
                                        <div class="w-full h-2.5 rounded-full bg-[var(--color-surface)] border border-[var(--color-border)] overflow-hidden">
                                            <div class="h-full rounded-full bg-[var(--color-primary)]" style="width: {{ $bar['percent'] }}%; @if (! empty($wStyle['accent_color'])) background-color: {{ $wStyle['accent_color'] }}; @endif"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                        @elseif ($widgetType === 'blockquote')
                            <blockquote class="p-6 rounded-[var(--radius-card)] border-s-4 border-[var(--color-primary)] bg-[var(--color-surface-card)] text-[var(--color-text)] shadow-xs" @if (! empty($wStyle['accent_color'])) style="border-inline-start-color: {{ $wStyle['accent_color'] }}" @endif>
                                <p class="text-base sm:text-lg font-medium leading-relaxed mb-3">“{{ $widgetData['quote'] }}”</p>
                                @if (($widgetData['author'] ?? '') !== '')
                                    <footer class="text-sm font-bold text-[var(--color-primary)]">
                                        {{ $widgetData['author'] }}
                                        @if (($widgetData['role'] ?? '') !== '')
                                            <span class="font-normal text-[var(--color-text-muted)]"> — {{ $widgetData['role'] }}</span>
                                        @endif
                                    </footer>
                                @endif
                            </blockquote>

                        @elseif ($widgetType === 'quick_buy_product')
                            <x-shop.product-card
                                :product="$widgetData['product']"
                                :locale="$widgetData['locale']"
                                heading-tag="h3"
                                :storefront="$widgetData['storefront']"
                            />

                        @elseif ($widgetType === 'spacer')
                            @php
                                $spacePad = match ($widgetData['size'] ?? 'md') {
                                    'sm' => 'py-2',
                                    'lg' => 'py-8',
                                    default => 'py-4',
                                };
                            @endphp
                            <div class="{{ $spacePad }}" aria-hidden="true">
                                @if (($widgetData['kind'] ?? 'divider') === 'divider')
                                    <hr @if (! empty($wStyle['border_color'])) style="border-top-color: {{ $wStyle['border_color'] }}" @endif @class([
                                        'border-t',
                                        'border-white/20' => $inverted,
                                        'border-[var(--color-border)]' => ! $inverted,
                                    ])>
                                @endif
                            </div>

                        @elseif ($widgetType === 'store_widget')
                            @php
                                $cols = (int) ($widgetData['columns'] ?? 3);
                                if ((int) $span <= 6 && $cols > 2) {
                                    $cols = 2;
                                }
                                $storeGrid = match ($cols) {
                                    1 => 'grid-cols-1',
                                    2 => 'grid-cols-1 sm:grid-cols-2',
                                    4 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
                                    default => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3',
                                };
                            @endphp
                            <div class="space-y-6">
                                @if (($widgetData['heading'] ?? '') !== '')
                                    <h2 @class(['text-2xl font-bold', 'text-white' => $inverted, 'text-[var(--color-text)]' => ! $inverted])>
                                        {{ $widgetData['heading'] }}
                                    </h2>
                                @endif
                                @if (count($widgetData['products'] ?? []) > 0)
                                    <div class="grid {{ $storeGrid }} gap-6">
                                        @foreach ($widgetData['products'] as $product)
                                            <x-shop.product-card
                                                :product="$product"
                                                :locale="$widgetData['locale']"
                                                heading-tag="h3"
                                                :storefront="$widgetData['storefront']"
                                            />
                                        @endforeach
                                    </div>
                                @endif
                                @if (! empty($widgetData['show_view_all']) && ! empty($widgetData['shop_url']))
                                    <div>
                                        <a
                                            href="{{ $widgetData['shop_url'] }}"
                                            class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface-card)] text-sm font-semibold text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
                                        >
                                            <span>{{ __('ui.store_view_all_products') }}</span>
                                            <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
                                        </a>
                                    </div>
                                @endif
                            </div>

                        @elseif ($widgetType === 'video_library')
                            <div class="space-y-6">
                                @if (($widgetData['heading'] ?? '') !== '')
                                    <h2 @class(['text-2xl font-bold', 'text-white' => $inverted, 'text-[var(--color-text)]' => ! $inverted])>
                                        {{ $widgetData['heading'] }}
                                    </h2>
                                @endif
                                @if (($widgetData['subheading'] ?? '') !== '')
                                    <p @class(['text-sm sm:text-base', 'text-slate-200' => $inverted, 'text-[var(--color-text-muted)]' => ! $inverted])>
                                        {{ $widgetData['subheading'] }}
                                    </p>
                                @endif
                                <x-videos.library-content :data="$widgetData" :inverted="$inverted" :is-widget="true" :span="$span" />
                            </div>

                        @elseif ($widgetType === 'blog_posts')
                            @php
                                $blogCols = (int) $span <= 6 || (int) ($widgetData['columns'] ?? 3) === 2
                                    ? 'grid-cols-1 md:grid-cols-2'
                                    : 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3';
                                $blogItems = is_array($widgetData['posts'] ?? null) ? $widgetData['posts'] : [];
                            @endphp
                            <div class="space-y-6">
                                @if (($widgetData['heading'] ?? '') !== '')
                                    <h2 @class(['text-2xl font-bold', 'text-white' => $inverted, 'text-[var(--color-text)]' => ! $inverted])>
                                        {{ $widgetData['heading'] }}
                                    </h2>
                                @endif
                                @if (($widgetData['subheading'] ?? '') !== '')
                                    <p @class(['text-sm sm:text-base', 'text-slate-200' => $inverted, 'text-[var(--color-text-muted)]' => ! $inverted])>
                                        {{ $widgetData['subheading'] }}
                                    </p>
                                @endif
                                @if (count($blogItems) > 0)
                                    <div class="grid {{ $blogCols }} gap-6">
                                        @foreach ($blogItems as $blogPost)
                                            <x-blog.post-card
                                                :post="$blogPost"
                                                :show-reading-time="(bool) ($widgetData['show_reading_time'] ?? true)"
                                            />
                                        @endforeach
                                    </div>
                                @else
                                    <p @class(['text-sm', 'text-slate-200' => $inverted, 'text-[var(--color-text-muted)]' => ! $inverted])>
                                        {{ __('ui.blog_empty_state') }}
                                    </p>
                                @endif
                                @if (! empty($widgetData['show_view_all']) && ! empty($widgetData['blog_url']))
                                    <div class="pt-2 text-center">
                                        <a
                                            href="{{ $widgetData['blog_url'] }}"
                                            @class([
                                                'inline-flex items-center justify-center gap-2 min-h-[44px] px-6 py-3 rounded-xl text-sm font-semibold transition-colors',
                                                'bg-white text-[var(--color-primary)] hover:bg-slate-100' => $inverted,
                                                'border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]' => ! $inverted,
                                            ])
                                        >
                                            <span>{{ __('ui.blog_view_all_btn') }}</span>
                                            <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
                                        </a>
                                    </div>
                                @endif
                            </div>

                        @elseif ($widgetType === 'product_bundles')
                            @php
                                $bundleCols = (int) $span <= 6 ? 'grid-cols-1 sm:grid-cols-2' : (((int) ($widgetData['columns'] ?? 3)) === 2 ? 'grid-cols-1 md:grid-cols-2' : 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3');
                                $wBundles = is_array($widgetData['bundles'] ?? null) ? $widgetData['bundles'] : [];
                                $wLocale = (string) ($widgetData['locale'] ?? app()->getLocale());
                            @endphp
                            <div class="space-y-6">
                                @if (($widgetData['heading'] ?? '') !== '')
                                    <h2 @class(['text-2xl font-bold', 'text-white' => $inverted, 'text-[var(--color-text)]' => ! $inverted])>{{ $widgetData['heading'] }}</h2>
                                @endif
                                @if (($widgetData['subheading'] ?? '') !== '')
                                    <p @class(['text-sm sm:text-base', 'text-slate-200' => $inverted, 'text-[var(--color-text-muted)]' => ! $inverted])>{{ $widgetData['subheading'] }}</p>
                                @endif
                                @if (count($wBundles) > 0)
                                    <div class="grid {{ $bundleCols }} gap-6">
                                        @foreach ($wBundles as $bundle)
                                            @php
                                                $bundleTitle = (string) $bundle->getTranslation('name', $wLocale, true);
                                                $bundleCover = $bundle->coverUrl('card');
                                                $savingsPercent = $bundle->savingsPercent();
                                            @endphp
                                            <article class="flex flex-col overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] shadow-xs">
                                                <div class="relative aspect-[16/10] overflow-hidden border-b border-[var(--color-border)] bg-[var(--color-surface)]">
                                                    @if ($bundleCover !== null)
                                                        <img src="{{ $bundleCover }}" alt="{{ $bundleTitle }}" width="720" height="480" loading="lazy" class="h-full w-full object-contain">
                                                    @else
                                                        <div class="flex h-full w-full items-center justify-center text-[var(--color-primary-text)]">
                                                            <x-ui.material-icon name="inventory" class="w-14 h-14 opacity-60" />
                                                        </div>
                                                    @endif
                                                    @if ($savingsPercent > 0)
                                                        <span class="absolute top-3 start-3 inline-flex items-center gap-1 rounded-full border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-2.5 py-1 text-xs font-extrabold text-[var(--color-error)]" dir="ltr">
                                                            -{{ $savingsPercent }}%
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="p-5 space-y-3 flex-1 flex flex-col justify-between">
                                                    <div>
                                                        <h3 class="text-base font-extrabold text-[var(--color-text)]">
                                                            <a href="{{ $bundle->publicUrl($wLocale) }}" class="hover:text-[var(--color-primary-text)]">{{ $bundleTitle }}</a>
                                                        </h3>
                                                        <p class="mt-1 text-xs text-[var(--color-text-muted)]">{{ __('ui.bundle_includes_count', ['count' => $bundle->items->count()]) }}</p>
                                                    </div>
                                                    <div class="flex items-center justify-between gap-2 border-t border-[var(--color-border)] pt-3">
                                                        <span class="tiqnia-price-text text-lg font-extrabold">{{ $bundle->formattedBundlePrice($wLocale) }}</span>
                                                        <a href="{{ $bundle->publicUrl($wLocale) }}" class="inline-flex min-h-[38px] items-center gap-1.5 rounded-lg bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-3.5 py-1.5 text-xs font-bold text-white">
                                                            <span>{{ __('ui.bundle_view_details') }}</span>
                                                        </a>
                                                    </div>
                                                </div>
                                            </article>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="text-sm text-[var(--color-text-muted)]">{{ __('ui.bundles_empty_state') }}</p>
                                @endif
                                @if (! empty($widgetData['show_view_all']) && ! empty($widgetData['bundles_url']))
                                    <div class="pt-2">
                                        <a href="{{ $widgetData['bundles_url'] }}" @class(['inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 rounded-xl text-sm font-semibold transition-colors', 'bg-white text-[var(--color-primary)] hover:bg-slate-100' => $inverted, 'border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]' => ! $inverted])>
                                            <span>{{ __('ui.bundles_view_all_btn') }}</span>
                                            <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
                                        </a>
                                    </div>
                                @endif
                            </div>

                        @elseif ($widgetType === 'warranty_lookup')
                            <x-warranty.lookup-widget
                                :action="$widgetData['action'] ?? url('/warranty')"
                                :heading="$widgetData['heading'] ?? __('ui.warranty_page_title')"
                                :subheading="$widgetData['subheading'] ?? __('ui.warranty_page_subtitle')"
                                :inverted="$inverted"
                                :show-heading="true"
                            />

                        @elseif ($widgetType === 'order_tracking')
                            <x-orders.track-widget
                                :action="$widgetData['action'] ?? url('/track-order')"
                                :shell="$shell"
                                :heading="$widgetData['heading'] ?? __('ui.track_order_page_title')"
                                :subheading="$widgetData['subheading'] ?? __('ui.track_order_page_subtitle')"
                                :inverted="$inverted"
                                :show-heading="true"
                            />

                        @elseif ($widgetType === 'services_widget')
                            @php
                                $srvCols = (int) $span <= 6 ? 'grid-cols-1 sm:grid-cols-2' : 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3';
                            @endphp
                            <div class="space-y-6">
                                @if (($widgetData['heading'] ?? '') !== '')
                                    <h2 @class(['text-2xl font-bold', 'text-white' => $inverted, 'text-[var(--color-text)]' => ! $inverted])>
                                        {{ $widgetData['heading'] }}
                                    </h2>
                                @endif
                                <div class="grid {{ $srvCols }} gap-6">
                                    @foreach ($widgetData['items'] ?? [] as $item)
                                        <article class="tiqnia-card flex flex-col justify-between p-6 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] shadow-xs">
                                            <div>
                                                <div class="inline-flex items-center justify-center w-11 h-11 rounded-xl bg-[var(--color-accent-tint)] text-[var(--color-primary)] mb-4">
                                                    <x-ui.material-icon :name="$item['icon']" class="w-5 h-5" />
                                                </div>
                                                <h3 class="text-lg font-bold text-[var(--color-text)] mb-2">{{ $item['title'] }}</h3>
                                                @if (($item['description'] ?? '') !== '')
                                                    <p class="text-sm text-[var(--color-text-muted)] leading-relaxed">{{ $item['description'] }}</p>
                                                @endif
                                            </div>
                                            @if (! empty($widgetData['show_cta']) && ! empty($item['url']))
                                                <div class="pt-4 mt-4 border-t border-[var(--color-border)]">
                                                    <a href="{{ $item['url'] }}" class="tiqnia-card-link inline-flex items-center gap-1.5 text-sm font-semibold text-[var(--color-secondary-dark)] hover:text-[var(--color-primary)]">
                                                        <span>{{ __('ui.learn_more') }}<span class="sr-only">: {{ $item['title'] }}</span></span>
                                                        <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
                                                    </a>
                                                </div>
                                            @endif
                                        </article>
                                    @endforeach
                                </div>
                            </div>

                        @elseif ($widgetType === 'portfolio_widget')
                            @php
                                $portCols = (int) $span <= 6 ? 'grid-cols-1 sm:grid-cols-2' : 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3';
                            @endphp
                            <div class="space-y-6">
                                @if (($widgetData['heading'] ?? '') !== '')
                                    <h2 @class(['text-2xl font-bold', 'text-white' => $inverted, 'text-[var(--color-text)]' => ! $inverted])>
                                        {{ $widgetData['heading'] }}
                                    </h2>
                                @endif
                                <div class="grid {{ $portCols }} gap-6">
                                    @foreach ($widgetData['items'] ?? [] as $item)
                                        <article class="tiqnia-card overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] shadow-xs">
                                            @if (! empty($item['image']))
                                                <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy" class="w-full h-44 object-cover">
                                            @endif
                                            <div class="p-5">
                                                @if (($item['category'] ?? '') !== '')
                                                    <p class="text-xs font-semibold text-[var(--color-secondary-dark)] mb-1">{{ $item['category'] }}</p>
                                                @endif
                                                <h3 class="text-lg font-bold text-[var(--color-text)] mb-2">
                                                    @if (! empty($item['url']))
                                                        <a href="{{ $item['url'] }}" class="tiqnia-card-link hover:text-[var(--color-primary)]">{{ $item['title'] }}</a>
                                                    @else
                                                        {{ $item['title'] }}
                                                    @endif
                                                </h3>
                                                @if (($item['summary'] ?? '') !== '')
                                                    <p class="text-sm text-[var(--color-text-muted)] line-clamp-2">{{ $item['summary'] }}</p>
                                                @endif
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                            </div>

                        @elseif ($widgetType === 'testimonials_widget')
                            <div class="space-y-6">
                                @if (($widgetData['heading'] ?? '') !== '')
                                    <h2 @class(['text-2xl font-bold', 'text-white' => $inverted, 'text-[var(--color-text)]' => ! $inverted])>
                                        {{ $widgetData['heading'] }}
                                    </h2>
                                @endif
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    @foreach ($widgetData['items'] ?? [] as $item)
                                        <blockquote class="p-6 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] shadow-xs">
                                            <p class="text-sm sm:text-base leading-relaxed text-[var(--color-text-muted)] mb-4">“{{ $item['quote'] }}”</p>
                                            <footer class="text-sm font-bold text-[var(--color-text)]">
                                                {{ $item['author'] }}
                                                @if (($item['role'] ?? '') !== '')
                                                    <span class="font-normal text-[var(--color-text-muted)]"> — {{ $item['role'] }}</span>
                                                @endif
                                            </footer>
                                        </blockquote>
                                    @endforeach
                                </div>
                            </div>

                        @elseif ($widgetType === 'faqs_widget')
                            <div class="space-y-4">
                                @if (($widgetData['heading'] ?? '') !== '')
                                    <h2 @class(['text-2xl font-bold', 'text-white' => $inverted, 'text-[var(--color-text)]' => ! $inverted])>
                                        {{ $widgetData['heading'] }}
                                    </h2>
                                @endif
                                <div class="space-y-3">
                                    @foreach ($widgetData['items'] ?? [] as $faq)
                                        <details class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-4 text-[var(--color-text)]">
                                            <summary class="cursor-pointer font-semibold text-sm sm:text-base">{{ $faq['question'] }}</summary>
                                            <p class="mt-2.5 text-sm text-[var(--color-text-muted)] leading-relaxed">{{ $faq['answer'] }}</p>
                                        </details>
                                    @endforeach
                                </div>
                            </div>

                        @elseif ($widgetType === 'map_contact_widget')
                            <div class="p-6 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] shadow-xs space-y-6">
                                @if (($widgetData['heading'] ?? '') !== '')
                                    <h2 class="text-2xl font-bold text-[var(--color-primary)]">{{ $widgetData['heading'] }}</h2>
                                @endif
                                @if (($widgetData['subheading'] ?? '') !== '')
                                    <p class="text-sm text-[var(--color-text-muted)]">{{ $widgetData['subheading'] }}</p>
                                @endif
                                <div class="space-y-2 text-sm">
                                    <p class="flex items-center gap-2 font-medium">
                                        <x-ui.material-icon name="location_on" class="w-5 h-5 shrink-0 text-[var(--color-primary)]" />
                                        <span>{{ $shell->address }}</span>
                                    </p>
                                    @if (! empty($widgetData['show_hours']))
                                        <p class="flex items-center gap-2 text-[var(--color-text-muted)]">
                                            <x-ui.material-icon name="schedule" class="w-5 h-5 shrink-0 text-[var(--color-primary)]" />
                                            <span>{{ $shell->workingHours }}</span>
                                        </p>
                                    @endif
                                </div>
                                @if (! empty($widgetData['show_contact_form']))
                                    <x-contact.form
                                        :action="$widgetData['form_action']"
                                        :services="$widgetData['services']"
                                        :turnstile-site-key="$widgetData['turnstile_site_key']"
                                        :locale="$widgetData['locale']"
                                        heading-id="flex-contact-form-heading"
                                    />
                                @endif
                                @if (! empty($widgetData['show_map']) && $shell->mapEmbedUrl !== null)
                                    <iframe
                                        src="{{ $shell->mapEmbedUrl }}"
                                        title="{{ __('ui.map_heading') }}"
                                        loading="lazy"
                                        referrerpolicy="no-referrer-when-downgrade"
                                        class="w-full h-64 rounded-[var(--radius-card)] border border-[var(--color-border)]"
                                    ></iframe>
                                @endif
                            </div>

                        @elseif ($widgetType === 'custom_library_block')
                            @include('blocks.custom_block', [
                                'data' => $widgetData,
                                'background' => \App\Enums\BlockBackground::Default,
                                'anchorId' => null,
                                'shell' => $shell,
                                'isFirstHeading' => false,
                            ])
                        @endif
                    </div>
                @endforeach
            </div>
        @elseif (! empty($studioMode))
            <div class="rounded-[var(--radius-card)] border-2 border-dashed border-[var(--color-border)] bg-[var(--color-surface-card)] p-8 text-center text-sm font-semibold text-[var(--color-text-muted)]">
                {{ __('ui.admin_studio_empty_flex_placeholder') }}
            </div>
        @endif
    </div>
</section>
