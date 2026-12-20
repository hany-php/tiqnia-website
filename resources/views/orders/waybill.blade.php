@php
    use App\Support\Money;

    $isRtl = $locale !== 'en';
    $isCod = $order->status !== \App\Enums\OrderStatus::Cancelled;
    $codTotal = Money::format($order->total, $locale);
    $pageSize = $format === 'a4' ? 'A4' : '100mm 150mm';
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('ui.waybill_title', ['reference' => $order->reference], $locale) }} | {{ $shell->companyName }}</title>
    <link rel="icon" href="{{ $shell->faviconUrl }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>{!! $shell->themeCss !!}</style>
    <style>
        @media print {
            @page { size: {{ $pageSize }}; margin: 4mm; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased print:bg-white">
    <div class="tiqnia-no-print sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur px-4 py-3">
        <div class="max-w-3xl mx-auto flex flex-wrap items-center justify-between gap-3">
            <a
                href="{{ $backUrl }}"
                data-preview-close="true"
                data-fallback-url="{{ $backUrl }}"
                class="inline-flex min-h-[42px] items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:border-[var(--color-primary)]"
            >
                <x-ui.material-icon name="arrow_back" class="w-4 h-4" />
                <span>{{ __('ui.invoice_back_btn', [], $locale) }}</span>
            </a>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ request()->fullUrlWithQuery(['format' => $format === 'a4' ? 'label' : 'a4']) }}"
                    class="inline-flex min-h-[42px] items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700"
                >
                    {{ $format === 'a4' ? __('ui.waybill_format_label', [], $locale) : __('ui.waybill_format_a4', [], $locale) }}
                </a>
                <button
                    type="button"
                    data-print-trigger="true"
                    data-close-after-print="true"
                    data-fallback-url="{{ $backUrl }}"
                    class="inline-flex min-h-[42px] items-center gap-2 rounded-xl bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-5 py-2 text-sm font-bold text-white cursor-pointer"
                >
                    <x-ui.material-icon name="print" class="w-4 h-4" />
                    <span>{{ __('ui.waybill_print_btn', [], $locale) }}</span>
                </button>
            </div>
        </div>
    </div>

    <main class="mx-auto my-6 print:my-0 px-4 sm:px-0 {{ $format === 'a4' ? 'max-w-3xl' : 'max-w-[100mm]' }}">
        <article class="rounded-xl border-2 border-slate-900 bg-white p-4 print:rounded-none space-y-3 text-sm">
            <header class="flex items-center justify-between gap-3 border-b-2 border-slate-900 pb-2">
                <div class="flex items-center gap-2 min-w-0">
                    <img src="{{ $shell->logoUrl }}" alt="" width="36" height="36" class="h-9 w-9 object-contain">
                    <div class="min-w-0">
                        <p class="font-extrabold truncate">{{ $shell->companyName }}</p>
                        <p class="text-[11px] text-slate-600" dir="ltr">{{ $shell->phone }}</p>
                    </div>
                </div>
                <p class="font-mono text-lg font-extrabold" dir="ltr">{{ $order->reference }}</p>
            </header>

            <section class="space-y-1">
                <h2 class="text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ __('ui.waybill_recipient', [], $locale) }}</h2>
                <p class="text-base font-extrabold">{{ $order->customer_name }}</p>
                <p class="font-mono font-bold text-base" dir="ltr">{{ $order->customer_phone }}</p>
                @if ($order->delivery_address)
                    <p class="font-semibold">{{ $order->delivery_address }}</p>
                @endif
                @if ($order->shipping_zone_name)
                    <p class="text-xs text-slate-600">{{ $order->shipping_zone_name }}</p>
                @endif
            </section>

            <section class="grid grid-cols-2 gap-2 rounded-lg border border-slate-300 p-2 text-xs">
                <p>
                    <span class="text-slate-500">{{ __('ui.admin_shipment_carrier', [], $locale) }}:</span>
                    <strong>{{ $order->carrier_name ?? '—' }}</strong>
                </p>
                <p dir="ltr" class="text-start">
                    <span class="text-slate-500">{{ __('ui.admin_shipment_tracking_number', [], $locale) }}:</span>
                    <strong class="font-mono">{{ $order->tracking_number ?? '—' }}</strong>
                </p>
            </section>

            <section class="rounded-lg border-2 border-slate-900 p-2 text-center">
                <p class="text-[11px] font-bold uppercase text-slate-500">{{ __('ui.waybill_cod_amount', [], $locale) }}</p>
                <p class="text-2xl font-extrabold">{{ $isCod ? $codTotal : Money::format(0, $locale) }}</p>
                <p class="text-[11px] text-slate-600">{{ __('ui.store_payment_cod', [], $locale) }}</p>
            </section>

            <section>
                <h2 class="mb-1 text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ __('ui.waybill_contents', [], $locale) }}</h2>
                <ul class="space-y-0.5 text-xs">
                    @foreach ($order->items as $item)
                        <li class="flex justify-between gap-2">
                            <span class="truncate">{{ $item->product_name }}</span>
                            <span class="font-bold" dir="ltr">× {{ $item->quantity }}</span>
                        </li>
                        @if ($item->serials->isNotEmpty())
                            <li class="font-mono text-[10px] text-slate-500" dir="ltr">SN: {{ $item->serials->pluck('serial_number')->implode(', ') }}</li>
                        @endif
                    @endforeach
                </ul>
            </section>

            @if ($order->admin_notes)
                <section class="rounded-lg bg-slate-100 p-2 text-[11px]">
                    <strong>{{ __('ui.admin_order_notes', [], $locale) }}:</strong> {{ $order->admin_notes }}
                </section>
            @endif
        </article>
    </main>
</body>
</html>
