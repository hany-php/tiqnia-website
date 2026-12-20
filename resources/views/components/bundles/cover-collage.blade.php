@props(['bundle' => null, 'cardData' => null, 'locale' => 'ar', 'title' => ''])

@php
    $resolvedCardData = is_array($cardData)
        ? $cardData
        : ($bundle !== null ? $bundle->cardImages($locale, 4) : ['isCustomCover' => false, 'images' => [], 'extraCount' => 0]);
    $images = is_array($resolvedCardData['images'] ?? null) ? $resolvedCardData['images'] : [];
    $count = count($images);
    $extra = (int) ($resolvedCardData['extraCount'] ?? 0);
@endphp

@if ($count === 0)
    <div class="flex h-full w-full items-center justify-center text-[var(--color-primary-text)]">
        <x-ui.material-icon name="inventory" class="w-16 h-16 opacity-60" />
    </div>
@elseif ($count === 1)
    <img
        src="{{ $images[0]['url'] }}"
        alt="{{ $title !== '' ? $title : $images[0]['alt'] }}"
        width="720"
        height="480"
        loading="lazy"
        class="h-full w-full object-contain"
    >
@elseif ($count === 2)
    <div class="grid h-full w-full grid-cols-2 gap-1 bg-[var(--color-border)]/40 p-1">
        @foreach ($images as $img)
            <div class="flex h-full w-full items-center justify-center overflow-hidden rounded-lg bg-white dark:bg-[var(--color-surface-card)]">
                <img
                    src="{{ $img['url'] }}"
                    alt="{{ $img['alt'] }}"
                    width="360"
                    height="480"
                    loading="lazy"
                    class="h-full w-full object-contain p-1"
                >
            </div>
        @endforeach
    </div>
@elseif ($count === 3)
    <div class="grid h-full w-full grid-cols-2 grid-rows-2 gap-1 bg-[var(--color-border)]/40 p-1">
        <div class="row-span-2 flex h-full w-full items-center justify-center overflow-hidden rounded-lg bg-white dark:bg-[var(--color-surface-card)]">
            <img src="{{ $images[0]['url'] }}" alt="{{ $images[0]['alt'] }}" width="360" height="480" loading="lazy" class="h-full w-full object-contain p-1">
        </div>
        @foreach (array_slice($images, 1, 2) as $img)
            <div class="flex h-full w-full items-center justify-center overflow-hidden rounded-lg bg-white dark:bg-[var(--color-surface-card)]">
                <img src="{{ $img['url'] }}" alt="{{ $img['alt'] }}" width="360" height="240" loading="lazy" class="h-full w-full object-contain p-1">
            </div>
        @endforeach
    </div>
@else
    <div class="grid h-full w-full grid-cols-2 grid-rows-2 gap-1 bg-[var(--color-border)]/40 p-1">
        @foreach ($images as $idx => $img)
            <div class="relative flex h-full w-full items-center justify-center overflow-hidden rounded-lg bg-white dark:bg-[var(--color-surface-card)]">
                <img src="{{ $img['url'] }}" alt="{{ $img['alt'] }}" width="360" height="240" loading="lazy" class="h-full w-full object-contain p-1">
                @if ($idx === 3 && $extra > 0)
                    <span class="absolute inset-0 flex items-center justify-center bg-slate-900/60 text-lg font-extrabold text-white" dir="ltr">+{{ $extra }}</span>
                @endif
            </div>
        @endforeach
    </div>
@endif
