@props([
    'eager' => false,
    'product',
    'variant' => 'card',
    'placeholderStyle' => 'illustrated',
])

@php
    $isHero = $variant === 'hero';
    $isCompact = $variant === 'thumb';
    $cover = $product['cover'] ?? null;
    $placeholder = $product['placeholder'] ?? ['archetype' => 'generic', 'icon' => 'inventory_2', 'tone' => 'primary'];
    $archetype = (string) ($placeholder['archetype'] ?? 'generic');
    $tone = (string) ($placeholder['tone'] ?? 'primary');
    $icon = (string) ($placeholder['icon'] ?? 'inventory_2');
    $categoryName = (string) ($product['categoryName'] ?? '');
    $brandBadge = $product['brand']['badge'] ?? null;
    $aspectClass = $isCompact ? 'aspect-[4/3]' : ($isHero ? 'aspect-[16/10] sm:aspect-[4/3] lg:aspect-[16/11]' : 'aspect-[16/10]');
    $illustratedKeys = ['cctv', 'dvr', 'laptop', 'desktop', 'monitor', 'peripherals', 'storage', 'usb_flash', 'memory_card', 'ram', 'pos', 'audio', 'gaming', 'network', 'cable_power', 'accessories'];
    $useBespokeSvg = $placeholderStyle === 'illustrated' && ! $isCompact && in_array($archetype, $illustratedKeys, true);
@endphp

@if ($cover !== null)
    <div class="relative w-full {{ $aspectClass }} overflow-hidden bg-[var(--color-surface)] {{ $isHero ? 'rounded-[var(--radius-card)] border border-[var(--color-border)]' : '' }}">
        <img
            src="{{ $cover }}"
            alt="{{ $product['name'] }}"
            width="{{ $isHero ? 1280 : 720 }}"
            height="{{ $isHero ? 800 : 480 }}"
            @if ($isHero)
                fetchpriority="high"
            @else
                loading="{{ $eager ? 'eager' : 'lazy' }}" @if ($eager) fetchpriority="high" @endif
            @endif
            decoding="async"
            class="w-full h-full object-cover {{ $isHero ? '' : 'transition-transform duration-300 group-hover:scale-[1.03] motion-reduce:transform-none' }}"
        >
        @if (! empty($product['coverIsCategoryFallback']))
            <span
                data-category-fallback-cover
                class="pointer-events-none absolute bottom-2.5 start-2.5 z-[1] inline-flex items-center gap-1 rounded-full border border-[var(--color-border)] bg-[var(--color-surface-card)]/92 px-2.5 py-1 text-[11px] font-semibold text-[var(--color-text)] shadow-xs backdrop-blur-xs"
            >
                <x-ui.material-icon :name="$icon" class="w-3.5 h-3.5 text-[var(--color-secondary-dark)]" />
                <span>{{ __('ui.store_placeholder_caption') }}</span>
            </span>
        @endif
    </div>
@else
    <div
        data-product-placeholder="{{ $archetype }}"
        data-placeholder-style="{{ $placeholderStyle }}"
        class="tiqnia-product-placeholder tiqnia-placeholder-tone-{{ $tone }} relative w-full {{ $aspectClass }} flex flex-col items-center justify-center overflow-hidden select-none {{ $isHero ? 'rounded-[var(--radius-card)] border border-[var(--color-border)] p-8' : ($isCompact ? 'rounded-xl border border-[var(--color-border)] p-2' : 'p-5') }}"
    >
        <div class="tiqnia-placeholder-grid" aria-hidden="true"></div>

        @if (! $useBespokeSvg)
            <div class="relative z-[1] flex items-center justify-center rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-card)]/90 shadow-sm {{ $isHero ? 'w-28 h-28 sm:w-32 sm:h-32' : ($isCompact ? 'w-10 h-10 rounded-lg' : 'w-20 h-20') }} transition-transform duration-300 {{ $isHero || $isCompact ? '' : 'group-hover:scale-[1.06] motion-reduce:transform-none' }}">
                <x-ui.material-icon :name="$icon" class="{{ $isHero ? 'w-14 h-14' : ($isCompact ? 'w-5 h-5' : 'w-10 h-10') }} text-[var(--color-primary)]" />
            </div>
        @else
        <div class="relative z-[1] flex items-center justify-center {{ $isHero ? 'w-44 h-44 sm:w-52 sm:h-52' : 'w-28 h-28 sm:w-32 sm:h-32' }} transition-transform duration-300 {{ $isHero ? '' : 'group-hover:scale-[1.06] motion-reduce:transform-none' }}">
            @switch($archetype)
                @case('cctv')
                    <svg viewBox="0 0 180 130" fill="none" aria-hidden="true" focusable="false" class="w-full h-full tiqnia-placeholder-svg">
                        <rect x="26" y="34" width="96" height="44" rx="14" class="tiqnia-svg-fill-soft tiqnia-svg-stroke-main" stroke-width="3.5" />
                        <path d="M122 44 L152 34 L152 78 L122 68 Z" class="tiqnia-svg-fill-mid tiqnia-svg-stroke-main" stroke-width="3.5" stroke-linejoin="round" />
                        <circle cx="58" cy="56" r="14" class="tiqnia-svg-fill-card tiqnia-svg-stroke-accent" stroke-width="3.5" />
                        <circle cx="58" cy="56" r="6" class="tiqnia-svg-fill-accent" />
                        <circle cx="96" cy="48" r="3.5" class="tiqnia-svg-fill-rose" />
                        <path d="M74 78 L74 102 L48 112" class="tiqnia-svg-stroke-main" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />
                        <rect x="34" y="106" width="28" height="10" rx="5" class="tiqnia-svg-fill-mid tiqnia-svg-stroke-main" stroke-width="3" />
                        <path d="M160 44 C168 50 168 62 160 68" class="tiqnia-svg-stroke-accent" stroke-width="3" stroke-linecap="round" />
                    </svg>
                    @break

                @case('dvr')
                    <svg viewBox="0 0 180 130" fill="none" aria-hidden="true" focusable="false" class="w-full h-full tiqnia-placeholder-svg">
                        <rect x="20" y="38" width="140" height="54" rx="12" class="tiqnia-svg-fill-soft tiqnia-svg-stroke-main" stroke-width="3.5" />
                        <rect x="34" y="54" width="54" height="22" rx="6" class="tiqnia-svg-fill-card tiqnia-svg-stroke-main" stroke-width="2.5" />
                        <line x1="44" y1="65" x2="78" y2="65" class="tiqnia-svg-stroke-accent" stroke-width="3" stroke-linecap="round" />
                        <circle cx="106" cy="65" r="5" class="tiqnia-svg-fill-accent" />
                        <circle cx="122" cy="65" r="5" class="tiqnia-svg-fill-rose" />
                        <circle cx="138" cy="65" r="5" class="tiqnia-svg-fill-main" />
                        <line x1="36" y1="92" x2="54" y2="92" class="tiqnia-svg-stroke-main" stroke-width="6" stroke-linecap="round" />
                        <line x1="126" y1="92" x2="144" y2="92" class="tiqnia-svg-stroke-main" stroke-width="6" stroke-linecap="round" />
                        <rect x="64" y="20" width="52" height="12" rx="6" class="tiqnia-svg-fill-mid" />
                    </svg>
                    @break

                @case('laptop')
                    <svg viewBox="0 0 180 130" fill="none" aria-hidden="true" focusable="false" class="w-full h-full tiqnia-placeholder-svg">
                        <rect x="34" y="22" width="112" height="72" rx="10" class="tiqnia-svg-fill-soft tiqnia-svg-stroke-main" stroke-width="3.5" />
                        <rect x="44" y="32" width="92" height="52" rx="5" class="tiqnia-svg-fill-card tiqnia-svg-stroke-accent" stroke-width="2" />
                        <circle cx="90" cy="27" r="2" class="tiqnia-svg-fill-main" />
                        <rect x="54" y="44" width="38" height="7" rx="3.5" class="tiqnia-svg-fill-accent" />
                        <rect x="54" y="57" width="64" height="5" rx="2.5" class="tiqnia-svg-fill-mid" />
                        <rect x="54" y="67" width="48" height="5" rx="2.5" class="tiqnia-svg-fill-mid" />
                        <path d="M18 96 L162 96 L152 108 L28 108 Z" class="tiqnia-svg-fill-mid tiqnia-svg-stroke-main" stroke-width="3.5" stroke-linejoin="round" />
                        <line x1="76" y1="102" x2="104" y2="102" class="tiqnia-svg-stroke-main" stroke-width="2.5" stroke-linecap="round" />
                    </svg>
                    @break

                @case('desktop')
                    <svg viewBox="0 0 180 130" fill="none" aria-hidden="true" focusable="false" class="w-full h-full tiqnia-placeholder-svg">
                        <rect x="20" y="26" width="92" height="62" rx="9" class="tiqnia-svg-fill-soft tiqnia-svg-stroke-main" stroke-width="3.5" />
                        <rect x="29" y="35" width="74" height="44" rx="4" class="tiqnia-svg-fill-card" />
                        <line x1="66" y1="88" x2="66" y2="106" class="tiqnia-svg-stroke-main" stroke-width="4" />
                        <line x1="46" y1="106" x2="86" y2="106" class="tiqnia-svg-stroke-main" stroke-width="4" stroke-linecap="round" />
                        <rect x="122" y="20" width="38" height="88" rx="9" class="tiqnia-svg-fill-mid tiqnia-svg-stroke-main" stroke-width="3.5" />
                        <circle cx="141" cy="40" r="6" class="tiqnia-svg-fill-accent" />
                        <line x1="132" y1="58" x2="150" y2="58" class="tiqnia-svg-stroke-main" stroke-width="3" stroke-linecap="round" />
                        <line x1="132" y1="68" x2="150" y2="68" class="tiqnia-svg-stroke-main" stroke-width="3" stroke-linecap="round" />
                        <rect x="133" y="84" width="16" height="12" rx="3" class="tiqnia-svg-fill-card" />
                    </svg>
                    @break

                @case('monitor')
                    <svg viewBox="0 0 180 130" fill="none" aria-hidden="true" focusable="false" class="w-full h-full tiqnia-placeholder-svg">
                        <rect x="22" y="20" width="136" height="78" rx="11" class="tiqnia-svg-fill-soft tiqnia-svg-stroke-main" stroke-width="3.5" />
                        <rect x="32" y="30" width="116" height="56" rx="5" class="tiqnia-svg-fill-card tiqnia-svg-stroke-accent" stroke-width="2" />
                        <path d="M44 74 L68 50 L86 64 L112 40 L136 62" class="tiqnia-svg-stroke-accent" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" />
                        <line x1="90" y1="98" x2="90" y2="112" class="tiqnia-svg-stroke-main" stroke-width="5" />
                        <line x1="62" y1="112" x2="118" y2="112" class="tiqnia-svg-stroke-main" stroke-width="4.5" stroke-linecap="round" />
                    </svg>
                    @break

                @case('peripherals')
                    <svg viewBox="0 0 180 130" fill="none" aria-hidden="true" focusable="false" class="w-full h-full tiqnia-placeholder-svg">
                        <rect x="16" y="42" width="108" height="54" rx="10" class="tiqnia-svg-fill-soft tiqnia-svg-stroke-main" stroke-width="3.5" />
                        <rect x="28" y="54" width="12" height="10" rx="2.5" class="tiqnia-svg-fill-card tiqnia-svg-stroke-main" stroke-width="2" />
                        <rect x="46" y="54" width="12" height="10" rx="2.5" class="tiqnia-svg-fill-card tiqnia-svg-stroke-main" stroke-width="2" />
                        <rect x="64" y="54" width="12" height="10" rx="2.5" class="tiqnia-svg-fill-card tiqnia-svg-stroke-main" stroke-width="2" />
                        <rect x="82" y="54" width="12" height="10" rx="2.5" class="tiqnia-svg-fill-card tiqnia-svg-stroke-main" stroke-width="2" />
                        <rect x="100" y="54" width="12" height="10" rx="2.5" class="tiqnia-svg-fill-accent" />
                        <rect x="38" y="72" width="60" height="11" rx="3" class="tiqnia-svg-fill-mid" />
                        <rect x="134" y="38" width="32" height="58" rx="16" class="tiqnia-svg-fill-soft tiqnia-svg-stroke-main" stroke-width="3.5" />
                        <line x1="150" y1="48" x2="150" y2="62" class="tiqnia-svg-stroke-accent" stroke-width="3.5" stroke-linecap="round" />
                    </svg>
                    @break

                @case('storage')
                    <svg viewBox="0 0 180 130" fill="none" aria-hidden="true" focusable="false" class="w-full h-full tiqnia-placeholder-svg">
                        <rect x="36" y="18" width="108" height="94" rx="14" class="tiqnia-svg-fill-soft tiqnia-svg-stroke-main" stroke-width="3.5" />
                        <circle cx="90" cy="58" r="24" class="tiqnia-svg-fill-card tiqnia-svg-stroke-accent" stroke-width="3" />
                        <circle cx="90" cy="58" r="8" class="tiqnia-svg-fill-accent" />
                        <path d="M56 94 L124 94" class="tiqnia-svg-stroke-main" stroke-width="4" stroke-linecap="round" />
                        <circle cx="48" cy="30" r="3" class="tiqnia-svg-fill-main" />
                        <circle cx="132" cy="30" r="3" class="tiqnia-svg-fill-main" />
                        <circle cx="48" cy="100" r="3" class="tiqnia-svg-fill-main" />
                        <circle cx="132" cy="100" r="3" class="tiqnia-svg-fill-main" />
                    </svg>
                    @break

                @case('usb_flash')
                    <svg viewBox="0 0 180 130" fill="none" aria-hidden="true" focusable="false" class="w-full h-full tiqnia-placeholder-svg">
                        <rect x="68" y="16" width="44" height="28" rx="4" class="tiqnia-svg-fill-card tiqnia-svg-stroke-main" stroke-width="3.5" />
                        <rect x="78" y="24" width="8" height="10" rx="1.5" class="tiqnia-svg-fill-accent" />
                        <rect x="94" y="24" width="8" height="10" rx="1.5" class="tiqnia-svg-fill-accent" />
                        <rect x="58" y="44" width="64" height="68" rx="14" class="tiqnia-svg-fill-soft tiqnia-svg-stroke-main" stroke-width="3.5" />
                        <rect x="74" y="62" width="32" height="10" rx="5" class="tiqnia-svg-fill-accent" />
                        <circle cx="90" cy="94" r="7" class="tiqnia-svg-fill-card tiqnia-svg-stroke-main" stroke-width="2.5" />
                    </svg>
                    @break

                @case('memory_card')
                    <svg viewBox="0 0 180 130" fill="none" aria-hidden="true" focusable="false" class="w-full h-full tiqnia-placeholder-svg">
                        <path d="M62 20 L126 20 Q134 20 134 28 L134 104 Q134 112 126 112 L54 112 Q46 112 46 104 L46 42 Z" class="tiqnia-svg-fill-soft tiqnia-svg-stroke-main" stroke-width="3.5" stroke-linejoin="round" />
                        <rect x="72" y="30" width="8" height="20" rx="2" class="tiqnia-svg-fill-accent" />
                        <rect x="86" y="30" width="8" height="20" rx="2" class="tiqnia-svg-fill-accent" />
                        <rect x="100" y="30" width="8" height="20" rx="2" class="tiqnia-svg-fill-accent" />
                        <rect x="114" y="30" width="8" height="20" rx="2" class="tiqnia-svg-fill-accent" />
                        <rect x="60" y="64" width="60" height="34" rx="6" class="tiqnia-svg-fill-card tiqnia-svg-stroke-main" stroke-width="2.5" />
                        <line x1="72" y1="81" x2="108" y2="81" class="tiqnia-svg-stroke-accent" stroke-width="4" stroke-linecap="round" />
                    </svg>
                    @break

                @case('ram')
                    <svg viewBox="0 0 180 130" fill="none" aria-hidden="true" focusable="false" class="w-full h-full tiqnia-placeholder-svg">
                        <rect x="18" y="38" width="144" height="50" rx="9" class="tiqnia-svg-fill-soft tiqnia-svg-stroke-main" stroke-width="3.5" />
                        <rect x="30" y="50" width="22" height="24" rx="4" class="tiqnia-svg-fill-card tiqnia-svg-stroke-accent" stroke-width="2.5" />
                        <rect x="62" y="50" width="22" height="24" rx="4" class="tiqnia-svg-fill-card tiqnia-svg-stroke-accent" stroke-width="2.5" />
                        <rect x="94" y="50" width="22" height="24" rx="4" class="tiqnia-svg-fill-card tiqnia-svg-stroke-accent" stroke-width="2.5" />
                        <rect x="126" y="50" width="22" height="24" rx="4" class="tiqnia-svg-fill-card tiqnia-svg-stroke-accent" stroke-width="2.5" />
                        <path d="M30 88 L30 98 M44 88 L44 98 M58 88 L58 98 M72 88 L72 98 M108 88 L108 98 M122 88 L122 98 M136 88 L136 98 M150 88 L150 98" class="tiqnia-svg-stroke-accent" stroke-width="3.5" stroke-linecap="round" />
                    </svg>
                    @break

                @case('pos')
                    <svg viewBox="0 0 180 130" fill="none" aria-hidden="true" focusable="false" class="w-full h-full tiqnia-placeholder-svg">
                        <rect x="34" y="20" width="76" height="50" rx="9" class="tiqnia-svg-fill-soft tiqnia-svg-stroke-main" stroke-width="3.5" />
                        <rect x="44" y="30" width="56" height="30" rx="4" class="tiqnia-svg-fill-card tiqnia-svg-stroke-accent" stroke-width="2" />
                        <path d="M26 78 L118 78 L126 108 L18 108 Z" class="tiqnia-svg-fill-mid tiqnia-svg-stroke-main" stroke-width="3.5" stroke-linejoin="round" />
                        <rect x="124" y="30" width="34" height="54" rx="7" class="tiqnia-svg-fill-card tiqnia-svg-stroke-main" stroke-width="3" />
                        <line x1="132" y1="44" x2="150" y2="44" class="tiqnia-svg-stroke-accent" stroke-width="3" stroke-linecap="round" />
                        <line x1="132" y1="54" x2="146" y2="54" class="tiqnia-svg-stroke-main" stroke-width="2.5" stroke-linecap="round" />
                        <line x1="132" y1="64" x2="150" y2="64" class="tiqnia-svg-stroke-main" stroke-width="2.5" stroke-linecap="round" />
                    </svg>
                    @break

                @case('audio')
                    <svg viewBox="0 0 180 130" fill="none" aria-hidden="true" focusable="false" class="w-full h-full tiqnia-placeholder-svg">
                        <path d="M44 74 V64 C44 38 64 20 90 20 C116 20 136 38 136 64 V74" class="tiqnia-svg-stroke-main" stroke-width="5.5" stroke-linecap="round" />
                        <rect x="32" y="66" width="24" height="40" rx="10" class="tiqnia-svg-fill-soft tiqnia-svg-stroke-main" stroke-width="3.5" />
                        <rect x="124" y="66" width="24" height="40" rx="10" class="tiqnia-svg-fill-soft tiqnia-svg-stroke-main" stroke-width="3.5" />
                        <line x1="76" y1="74" x2="76" y2="94" class="tiqnia-svg-stroke-accent" stroke-width="4" stroke-linecap="round" />
                        <line x1="90" y1="64" x2="90" y2="104" class="tiqnia-svg-stroke-rose" stroke-width="4" stroke-linecap="round" />
                        <line x1="104" y1="74" x2="104" y2="94" class="tiqnia-svg-stroke-accent" stroke-width="4" stroke-linecap="round" />
                    </svg>
                    @break

                @case('gaming')
                    <svg viewBox="0 0 180 130" fill="none" aria-hidden="true" focusable="false" class="w-full h-full tiqnia-placeholder-svg">
                        <path d="M50 38 H130 C148 38 158 54 154 78 L148 98 C144 108 130 110 122 100 L110 86 H70 L58 100 C50 110 36 108 32 98 L26 78 C22 54 32 38 50 38 Z" class="tiqnia-svg-fill-soft tiqnia-svg-stroke-main" stroke-width="3.5" stroke-linejoin="round" />
                        <path d="M58 54 V72 M49 63 H67" class="tiqnia-svg-stroke-accent" stroke-width="4" stroke-linecap="round" />
                        <circle cx="124" cy="57" r="4.5" class="tiqnia-svg-fill-rose" />
                        <circle cx="134" cy="67" r="4.5" class="tiqnia-svg-fill-accent" />
                        <circle cx="114" cy="67" r="4.5" class="tiqnia-svg-fill-main" />
                    </svg>
                    @break

                @case('network')
                    <svg viewBox="0 0 180 130" fill="none" aria-hidden="true" focusable="false" class="w-full h-full tiqnia-placeholder-svg">
                        <line x1="56" y1="62" x2="46" y2="24" class="tiqnia-svg-stroke-main" stroke-width="4" stroke-linecap="round" />
                        <line x1="124" y1="62" x2="134" y2="24" class="tiqnia-svg-stroke-main" stroke-width="4" stroke-linecap="round" />
                        <path d="M74 36 C82 28 98 28 106 36" class="tiqnia-svg-stroke-accent" stroke-width="3.5" stroke-linecap="round" />
                        <path d="M64 24 C78 12 102 12 116 24" class="tiqnia-svg-stroke-accent" stroke-width="3.5" stroke-linecap="round" />
                        <rect x="28" y="62" width="124" height="42" rx="12" class="tiqnia-svg-fill-soft tiqnia-svg-stroke-main" stroke-width="3.5" />
                        <circle cx="52" cy="83" r="5" class="tiqnia-svg-fill-accent" />
                        <circle cx="70" cy="83" r="5" class="tiqnia-svg-fill-rose" />
                        <rect x="96" y="77" width="40" height="12" rx="6" class="tiqnia-svg-fill-card tiqnia-svg-stroke-main" stroke-width="2" />
                    </svg>
                    @break

                @case('cable_power')
                    <svg viewBox="0 0 180 130" fill="none" aria-hidden="true" focusable="false" class="w-full h-full tiqnia-placeholder-svg">
                        <rect x="34" y="28" width="32" height="36" rx="7" class="tiqnia-svg-fill-soft tiqnia-svg-stroke-main" stroke-width="3.5" />
                        <rect x="42" y="16" width="16" height="12" rx="2" class="tiqnia-svg-fill-card tiqnia-svg-stroke-main" stroke-width="3" />
                        <path d="M50 64 V86 C50 100 62 108 76 108 H104 C118 108 130 100 130 86 V64" class="tiqnia-svg-stroke-accent" stroke-width="4.5" stroke-linecap="round" />
                        <rect x="114" y="28" width="32" height="36" rx="7" class="tiqnia-svg-fill-soft tiqnia-svg-stroke-main" stroke-width="3.5" />
                        <path d="M92 34 L82 54 H92 L88 70 L102 48 H91 Z" class="tiqnia-svg-fill-rose" />
                    </svg>
                    @break

                @case('accessories')
                    <svg viewBox="0 0 180 130" fill="none" aria-hidden="true" focusable="false" class="w-full h-full tiqnia-placeholder-svg">
                        <rect x="26" y="34" width="128" height="62" rx="14" class="tiqnia-svg-fill-soft tiqnia-svg-stroke-main" stroke-width="3.5" />
                        <rect x="42" y="54" width="22" height="22" rx="5" class="tiqnia-svg-fill-card tiqnia-svg-stroke-accent" stroke-width="2.5" />
                        <rect x="78" y="54" width="22" height="22" rx="5" class="tiqnia-svg-fill-card tiqnia-svg-stroke-accent" stroke-width="2.5" />
                        <rect x="114" y="54" width="22" height="22" rx="5" class="tiqnia-svg-fill-card tiqnia-svg-stroke-accent" stroke-width="2.5" />
                        <circle cx="90" cy="24" r="6" class="tiqnia-svg-fill-rose" />
                        <line x1="90" y1="30" x2="90" y2="34" class="tiqnia-svg-stroke-main" stroke-width="3" />
                    </svg>
                    @break

                @default
                    <svg viewBox="0 0 180 130" fill="none" aria-hidden="true" focusable="false" class="w-full h-full tiqnia-placeholder-svg">
                        <path d="M90 18 L144 44 L90 70 L36 44 Z" class="tiqnia-svg-fill-mid tiqnia-svg-stroke-main" stroke-width="3.5" stroke-linejoin="round" />
                        <path d="M36 44 L90 70 V114 L36 88 Z" class="tiqnia-svg-fill-soft tiqnia-svg-stroke-main" stroke-width="3.5" stroke-linejoin="round" />
                        <path d="M144 44 L90 70 V114 L144 88 Z" class="tiqnia-svg-fill-card tiqnia-svg-stroke-main" stroke-width="3.5" stroke-linejoin="round" />
                        <line x1="63" y1="31" x2="117" y2="57" class="tiqnia-svg-stroke-accent" stroke-width="3.5" stroke-linecap="round" />
                    </svg>
            @endswitch
        </div>
        @endif

        @if (! $isCompact)
            <div class="relative z-[1] mt-2 flex flex-wrap items-center justify-center gap-1.5">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-[var(--color-border)] bg-[var(--color-surface-card)]/90 px-2.5 py-1 text-[11px] font-semibold text-[var(--color-text)] shadow-2xs backdrop-blur-xs">
                    <x-ui.material-icon :name="$icon" class="w-3.5 h-3.5 text-[var(--color-secondary-dark)]" />
                    <span>{{ $categoryName !== '' ? $categoryName : __('ui.store_placeholder_caption') }}</span>
                </span>
                @if ($isHero)
                    <span class="inline-flex items-center rounded-full bg-[var(--color-surface-card)]/85 px-2.5 py-1 text-[11px] font-medium text-[var(--color-text-muted)]">
                        {{ __('ui.store_placeholder_caption') }}
                    </span>
                @endif
            </div>
        @endif

        @if ($isHero && $brandBadge !== null)
            <span class="absolute top-4 start-4 z-[1] rounded-full bg-[var(--color-primary)] px-3 py-1 text-xs font-bold tracking-wide text-white shadow-xs">
                {{ $brandBadge }}
            </span>
        @endif
    </div>
@endif
