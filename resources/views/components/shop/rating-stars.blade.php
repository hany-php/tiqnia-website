@props([
    'rating' => 0,
    'size' => 'w-4 h-4',
])

@php
    $normalized = max(0.0, min(5.0, (float) $rating));
@endphp

<span
    class="inline-flex items-center gap-0.5 text-amber-500 dark:text-amber-400"
    role="img"
    aria-label="{{ __('ui.review_stars_aria', ['rating' => number_format($normalized, 1)]) }}"
>
    @for ($i = 1; $i <= 5; $i++)
        @if ($normalized >= $i)
            <x-ui.material-icon name="star_filled" :class="$size" />
        @elseif ($normalized >= ($i - 0.5))
            <x-ui.material-icon name="star_half" :class="$size" />
        @else
            <x-ui.material-icon name="star" :class="$size.' opacity-40'" />
        @endif
    @endfor
</span>
