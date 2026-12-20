@php
    use App\Support\Money;

    $isRtl = $locale !== 'en';
    $formattedSubtotal = Money::format($order->subtotal, $locale);
    $formattedDiscount = $order->discount_amount > 0 ? Money::format($order->discount_amount, $locale) : null;
    $formattedDelivery = $order->delivery_fee > 0 ? Money::format($order->delivery_fee, $locale) : __('ui.store_delivery_free', locale: $locale);
    $formattedTotal = Money::format($order->total, $locale);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('ui.invoice_title', ['reference' => $order->reference], $locale) }} | {{ $shell->companyName }}</title>
    <link rel="icon" href="{{ $shell->faviconUrl }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>{!! $shell->themeCss !!}</style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased print:bg-white">
    {{-- Screen Action Bar (hidden on print) --}}
    <div class="tiqnia-no-print sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur px-4 py-3">
        <div class="max-w-4xl mx-auto flex flex-wrap items-center justify-between gap-3">
            <a
                href="{{ $backUrl }}"
                data-preview-close="true"
                data-fallback-url="{{ $backUrl }}"
                data-testid="invoice-back-btn"
                class="inline-flex min-h-[42px] items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
            >
                <x-ui.material-icon name="arrow_back" class="w-4 h-4" />
                <span>{{ __('ui.invoice_back_btn', [], $locale) }}</span>
            </a>

            <button
                type="button"
                data-print-trigger="true"
                data-close-after-print="true"
                data-fallback-url="{{ $backUrl }}"
                data-testid="invoice-print-btn"
                class="inline-flex min-h-[42px] items-center gap-2 rounded-xl bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-5 py-2 text-sm font-bold text-white transition-colors cursor-pointer"
            >
                <x-ui.material-icon name="receipt_long" class="w-4 h-4" />
                <span>{{ __('ui.invoice_print_btn', [], $locale) }}</span>
            </button>
        </div>
    </div>

    {{-- Printable A4 Sheet --}}
    <main class="max-w-4xl mx-auto my-6 print:my-0 px-4 sm:px-0">
        <article class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-10 shadow-sm print:border-0 print:shadow-none print:p-0 space-y-8">
            {{-- Header --}}
            <header class="flex flex-wrap items-start justify-between gap-6 border-b-2 border-[var(--color-primary)] pb-6">
                <div class="flex items-start gap-4">
                    <img src="{{ $shell->logoUrl }}" alt="{{ $shell->companyName }}" width="56" height="56" class="h-14 w-14 object-contain rounded-xl">
                    <div class="space-y-1">
                        <h1 class="text-2xl font-extrabold text-[var(--color-primary)]">{{ $shell->companyName }}</h1>
                        <p class="text-xs text-slate-600">{{ $shell->address }}</p>
                        <p class="text-xs text-slate-600" dir="ltr">{{ $shell->phone }} · {{ $shell->domain }}</p>
                    </div>
                </div>

                <div class="text-start sm:text-end space-y-1">
                    <span class="inline-flex items-center rounded-full bg-[var(--color-primary)]/10 px-3 py-1 text-xs font-bold text-[var(--color-primary)]">
                        {{ __('ui.invoice_heading', [], $locale) }}
                    </span>
                    <p class="text-xl font-extrabold font-mono text-slate-900" dir="ltr">#{{ $order->reference }}</p>
                    <p class="text-xs text-slate-600">
                        {{ __('ui.invoice_issued_at', [], $locale) }}:
                        <span dir="ltr" class="font-semibold">{{ $order->created_at?->timezone('Africa/Cairo')->format('Y-m-d H:i') }}</span>
                    </p>
                </div>
            </header>

            {{-- Customer & Order Metadata --}}
            <section class="grid grid-cols-1 sm:grid-cols-2 gap-6 rounded-xl border border-slate-200 bg-slate-50/60 p-5 text-sm">
                <div class="space-y-1.5">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('ui.invoice_customer_section', [], $locale) }}</h2>
                    <p class="font-bold text-slate-900">{{ $order->customer_name }}</p>
                    <p class="text-slate-700" dir="ltr">{{ $order->customer_phone }}</p>
                    @if ($order->customer_email)
                        <p class="text-slate-600 text-xs" dir="ltr">{{ $order->customer_email }}</p>
                    @endif
                    @if ($order->delivery_address)
                        <p class="text-slate-700 pt-1">{{ $order->delivery_address }}</p>
                    @endif
                </div>

                <div class="space-y-1.5">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('ui.invoice_order_section', [], $locale) }}</h2>
                    <p><span class="text-slate-500">{{ __('ui.admin_order_status', [], $locale) }}:</span> <strong class="text-slate-900">{{ $order->status->getLabel() }}</strong></p>
                    <p><span class="text-slate-500">{{ __('ui.admin_order_payment_method', [], $locale) }}:</span> <strong class="text-slate-900">{{ __('ui.store_payment_cod', [], $locale) }}</strong></p>
                    <p><span class="text-slate-500">{{ __('ui.store_checkout_fulfilment', [], $locale) }}:</span> <strong class="text-slate-900">{{ $order->fulfilment->getLabel() }}</strong></p>
                    @if ($order->shipping_zone_name)
                        <p><span class="text-slate-500">{{ __('ui.store_checkout_shipping_zone', [], $locale) }}:</span> <strong class="text-slate-900">{{ $order->shipping_zone_name }}</strong></p>
                    @endif
                </div>
            </section>

            {{-- Line Items --}}
            <section class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="border-b-2 border-slate-200 bg-slate-50 text-slate-600">
                            <th class="py-3 px-3 text-start font-bold w-10">#</th>
                            <th class="py-3 px-3 text-start font-bold">{{ __('ui.admin_order_item_product', [], $locale) }}</th>
                            <th class="py-3 px-3 text-center font-bold w-20">{{ __('ui.admin_order_item_quantity', [], $locale) }}</th>
                            <th class="py-3 px-3 text-end font-bold w-32">{{ __('ui.admin_order_item_unit_price', [], $locale) }}</th>
                            <th class="py-3 px-3 text-end font-bold w-32">{{ __('ui.admin_order_item_line_total', [], $locale) }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($order->items as $index => $item)
                            <tr>
                                <td class="py-3 px-3 text-slate-500">{{ $index + 1 }}</td>
                                <td class="py-3 px-3 font-semibold text-slate-900">
                                    {{ $item->product_name }}
                                    @if ($item->bundle_name)
                                        <span class="ms-1 inline-flex items-center rounded bg-slate-100 border border-slate-200 px-1.5 py-0.5 text-[10px] font-bold text-slate-600">
                                            {{ __('ui.bundle_badge', [], $locale) }}: {{ $item->bundle_name }}
                                        </span>
                                    @endif
                                    @if ($item->relationLoaded('serials') && $item->serials->isNotEmpty())
                                        <p class="mt-0.5 text-[11px] font-mono font-normal text-slate-500" dir="ltr">
                                            SN: {{ $item->serials->pluck('serial_number')->implode(', ') }}
                                        </p>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-center font-semibold">{{ $item->quantity }}</td>
                                <td class="py-3 px-3 text-end whitespace-nowrap">{{ Money::format($item->unit_price, $locale) }}</td>
                                <td class="py-3 px-3 text-end font-bold whitespace-nowrap">{{ Money::format($item->line_total, $locale) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>

            {{-- Summary Totals --}}
            <section class="flex justify-end">
                <div class="w-full sm:w-80 space-y-2 rounded-xl border border-slate-200 bg-slate-50/70 p-4 text-sm">
                    <div class="flex justify-between gap-2 text-slate-600">
                        <span>{{ __('ui.store_subtotal', [], $locale) }}</span>
                        <span class="font-semibold text-slate-900">{{ $formattedSubtotal }}</span>
                    </div>
                    @if ($formattedDiscount !== null)
                        <div class="flex justify-between gap-2 text-emerald-700">
                            <span>{{ __('ui.store_coupon_discount', [], $locale) }}@if ($order->coupon_code) ({{ $order->coupon_code }})@endif</span>
                            <span class="font-bold" dir="ltr">-{{ $formattedDiscount }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between gap-2 text-slate-600">
                        <span>{{ __('ui.store_delivery_fee', [], $locale) }}</span>
                        <span class="font-semibold text-slate-900">{{ $formattedDelivery }}</span>
                    </div>
                    <div class="flex justify-between gap-2 border-t border-slate-300 pt-2.5 text-base font-extrabold text-[var(--color-primary)]">
                        <span>{{ __('ui.store_total', [], $locale) }}</span>
                        <span>{{ $formattedTotal }}</span>
                    </div>
                </div>
            </section>

            @if ($order->admin_notes && ! empty($isAdminView))
                <section class="rounded-xl border border-slate-200 p-4 text-xs text-slate-600">
                    <strong class="text-slate-800">{{ __('ui.admin_order_notes', [], $locale) }}:</strong>
                    <span>{{ $order->admin_notes }}</span>
                </section>
            @endif

            {{-- Footer --}}
            <footer class="border-t border-slate-200 pt-5 text-center text-xs text-slate-500 space-y-1">
                <p class="font-semibold text-slate-700">{{ __('ui.invoice_thank_you', ['company' => $shell->companyName], $locale) }}</p>
                <p>{{ __('ui.invoice_warranty_note', [], $locale) }}</p>
            </footer>
        </article>
    </main>
</body>
</html>
