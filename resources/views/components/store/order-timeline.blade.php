@props(['status'])

@php
    $statusValue = $status instanceof \App\Enums\OrderStatus ? $status->value : (string) $status;
    $isCancelled = $statusValue === \App\Enums\OrderStatus::Cancelled->value;

    $steps = [
        \App\Enums\OrderStatus::New,
        \App\Enums\OrderStatus::Confirmed,
        \App\Enums\OrderStatus::Preparing,
        \App\Enums\OrderStatus::OutForDelivery,
        \App\Enums\OrderStatus::Delivered,
    ];

    $currentStepIndex = -1;
    foreach ($steps as $idx => $stepEnum) {
        if ($stepEnum->value === $statusValue) {
            $currentStepIndex = $idx;
            break;
        }
    }
@endphp

<div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-5 sm:p-6 space-y-4">
    <h2 class="text-base sm:text-lg font-bold text-[var(--color-text)]">
        {{ __('ui.customer_order_tracking_heading') }}
    </h2>

    @if ($isCancelled)
        <div role="status" class="flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3.5 text-sm font-semibold text-red-700">
            <x-ui.material-icon name="close" class="h-5 w-5 shrink-0" />
            <span>{{ __('ui.customer_order_cancelled_notice') }}</span>
        </div>
    @else
        <ol class="grid grid-cols-1 sm:grid-cols-5 gap-3" aria-label="{{ __('ui.customer_order_tracking_heading') }}">
            @foreach ($steps as $idx => $stepEnum)
                @php
                    $isCompleted = $currentStepIndex >= $idx;
                    $isCurrent = $currentStepIndex === $idx;
                @endphp
                <li @class([
                    'flex sm:flex-col items-center sm:text-center gap-3 sm:gap-2 rounded-xl border p-3 transition-colors',
                    'border-emerald-300 bg-emerald-50/70 text-emerald-900' => $isCompleted && ! $isCurrent,
                    'border-[var(--color-primary)] bg-[var(--color-primary)]/10 text-[var(--color-primary)] ring-1 ring-[var(--color-primary)]/30' => $isCurrent,
                    'border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text-muted)] opacity-75' => ! $isCompleted,
                ])>
                    <span @class([
                        'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                        'bg-emerald-600 text-white' => $isCompleted && ! $isCurrent,
                        'bg-[var(--color-primary)] text-white' => $isCurrent,
                        'bg-[var(--color-border)] text-[var(--color-text-muted)]' => ! $isCompleted,
                    ])>
                        @if ($isCompleted)
                            <x-ui.material-icon name="check_circle" class="h-4 w-4" />
                        @else
                            {{ $idx + 1 }}
                        @endif
                    </span>
                    <span class="text-xs sm:text-xs font-bold leading-snug">
                        {{ $stepEnum->getLabel() }}
                    </span>
                </li>
            @endforeach
        </ol>
    @endif
</div>
