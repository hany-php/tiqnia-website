@php $isRtl = $locale !== 'en'; @endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #1e293b; background: #f8fafc; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px;">
        <h1 style="margin: 0 0 12px; font-size: 20px; color: #3d4199;">{{ $companyName }}</h1>
        <p style="margin: 0 0 12px;">{{ __('ui.mail_order_greeting', ['name' => $order->customer_name], $locale) }}</p>
        <p style="margin: 0 0 16px;">
            {{ __('ui.mail_order_status_body', ['reference' => $order->reference, 'status' => $order->status->getLabel()], $locale) }}
        </p>

        @if ($order->carrier_name || $order->tracking_number)
            <div style="background: #f1f5f9; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; font-size: 14px;">
                @if ($order->carrier_name)
                    <p style="margin: 0 0 4px;"><strong>{{ __('ui.admin_shipment_carrier', [], $locale) }}:</strong> {{ $order->carrier_name }}</p>
                @endif
                @if ($order->tracking_number)
                    <p style="margin: 0;"><strong>{{ __('ui.admin_shipment_tracking_number', [], $locale) }}:</strong> <code dir="ltr">{{ $order->tracking_number }}</code></p>
                @endif
            </div>
        @endif

        <p style="margin: 0 0 16px;">
            <a href="{{ $orderUrl }}" style="display: inline-block; background: #3d4199; color: #ffffff; text-decoration: none; padding: 10px 20px; border-radius: 8px; font-weight: bold;">
                {{ __('ui.mail_order_view_cta', [], $locale) }}
            </a>
        </p>

        <p style="margin: 0; font-size: 12px; color: #64748b;">{{ __('ui.invoice_thank_you', ['company' => $companyName], $locale) }}</p>
    </div>
</body>
</html>
