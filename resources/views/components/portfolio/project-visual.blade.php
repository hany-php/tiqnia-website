@props([
    'cover' => null,
    'icon' => 'work',
    'title' => '',
    'categoryName' => '',
    'variant' => 'card',
    'eager' => false,
])

@php
    $isHero = $variant === 'hero';
    $resolvedIcon = is_string($icon) && trim($icon) !== '' ? trim($icon) : 'work';
@endphp

@if ($cover !== null && $cover !== '')
    <img
        src="{{ $cover }}"
        alt="{{ $title }}"
        width="{{ $isHero ? 1200 : 640 }}"
        height="{{ $isHero ? 800 : 420 }}"
        @if ($isHero || $eager)
            loading="eager"
            fetchpriority="high"
        @else
            loading="lazy"
        @endif
        decoding="async"
        class="{{ $isHero ? 'w-full rounded-[var(--radius-card)] border border-[var(--color-border)] aspect-[16/10] object-cover shadow-md bg-[var(--color-surface)]' : 'w-full aspect-[16/10] object-cover bg-[var(--color-surface)]' }}"
    >
@else
    <div
        data-portfolio-placeholder="{{ $resolvedIcon }}"
        class="tiqnia-product-placeholder tiqnia-placeholder-tone-primary relative w-full aspect-[16/10] flex flex-col items-center justify-center overflow-hidden select-none {{ $isHero ? 'rounded-[var(--radius-card)] border border-[var(--color-border)] shadow-md p-8' : 'p-5' }}"
    >
        <div class="tiqnia-placeholder-grid" aria-hidden="true"></div>
        <div class="relative z-[1] flex items-center justify-center rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-card)]/90 shadow-sm {{ $isHero ? 'w-28 h-28 sm:w-32 sm:h-32' : 'w-20 h-20' }}">
            <x-ui.material-icon :name="$resolvedIcon" class="{{ $isHero ? 'w-14 h-14' : 'w-10 h-10' }} text-[var(--color-primary)]" />
        </div>
        @if ($categoryName !== '')
            <span class="relative z-[1] mt-3 inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-[var(--color-surface-card)]/90 text-[var(--color-text-muted)] border border-[var(--color-border)]">
                {{ $categoryName }}
            </span>
        @endif
    </div>
@endif
