@props(['carrier' => null, 'tracking' => null, 'shippedAt' => null])

@if (! empty($carrier) || ! empty($tracking))
    <div {{ $attributes->merge(['class' => 'rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-5 space-y-2 text-sm']) }} data-testid="shipment-info">
        <h3 class="flex items-center gap-2 font-bold text-[var(--color-text)]">
            <x-ui.material-icon name="local_shipping" class="w-5 h-5 text-[var(--color-primary-text)]" />
            <span>{{ __('ui.shipment_heading') }}</span>
        </h3>
        @if (! empty($carrier))
            <p class="flex justify-between gap-2"><span class="text-[var(--color-text-muted)]">{{ __('ui.admin_shipment_carrier') }}</span><span class="font-bold text-[var(--color-text)]">{{ $carrier }}</span></p>
        @endif
        @if (! empty($tracking))
            <p class="flex justify-between gap-2"><span class="text-[var(--color-text-muted)]">{{ __('ui.admin_shipment_tracking_number') }}</span><span class="font-mono font-bold text-[var(--color-text)]" dir="ltr">{{ $tracking }}</span></p>
        @endif
        @if (! empty($shippedAt))
            <p class="flex justify-between gap-2"><span class="text-[var(--color-text-muted)]">{{ __('ui.shipment_shipped_on') }}</span><span class="font-bold text-[var(--color-text)]" dir="ltr">{{ $shippedAt }}</span></p>
        @endif
    </div>
@endif
