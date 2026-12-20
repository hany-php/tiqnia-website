@php $isRtl = $locale !== 'en'; @endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #1e293b; background: #f8fafc; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px;">
        <h1 style="margin: 0 0 12px; font-size: 20px; color: #3d4199;">{{ $companyName }}</h1>
        <p style="margin: 0 0 12px;">{{ __('ui.mail_order_greeting', ['name' => $order->customer_name], $locale) }}</p>
        <p style="margin: 0 0 16px;">{{ __('ui.mail_review_request_body', ['reference' => $order->reference], $locale) }}</p>

        <ul style="padding-inline-start: 18px; margin: 0 0 20px;">
            @foreach ($products as $product)
                <li style="margin-bottom: 8px;">
                    <a href="{{ $product['url'] }}" style="color: #3d4199; font-weight: bold; text-decoration: none;">
                        {{ $product['name'] }}
                    </a>
                </li>
            @endforeach
        </ul>

        <p style="margin: 0; font-size: 12px; color: #64748b;">{{ __('ui.invoice_thank_you', ['company' => $companyName], $locale) }}</p>
    </div>
</body>
</html>
