<!DOCTYPE html>
<html lang="{{ $localeCode }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ $productName }}</title>
</head>
<body style="font-family: Arial, Tahoma, sans-serif; background: #f8fafc; color: #0f172a; padding: 24px; margin: 0;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px;">
        <h1 style="margin: 0 0 12px; font-size: 20px; color: #3d4199;">{{ $companyName }}</h1>
        <p style="margin: 0 0 16px; font-size: 15px; line-height: 1.6;">
            {{ __('ui.stock_alert_mail_intro', ['product' => $productName], $localeCode) }}
        </p>

        <div style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; background: #f8fafc; margin-bottom: 20px;">
            <p style="margin: 0 0 6px; font-weight: bold; font-size: 16px; color: #0f172a;">{{ $productName }}</p>
            <p style="margin: 0; font-size: 15px; font-weight: bold; color: #3d4199;">{{ $formattedPrice }}</p>
        </div>

        <p style="margin: 0 0 24px;">
            <a href="{{ $productUrl }}" style="display: inline-block; background: #3d4199; color: #ffffff; text-decoration: none; padding: 12px 22px; border-radius: 8px; font-weight: bold; font-size: 14px;">
                {{ __('ui.stock_alert_mail_cta', [], $localeCode) }}
            </a>
        </p>

        <hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 20px 0;">
        <p style="margin: 0; font-size: 12px; color: #64748b;">
            {{ __('ui.stock_alert_mail_footer', [], $localeCode) }}
            <a href="{{ $unsubscribeUrl }}" style="color: #3d4199;">{{ __('ui.stock_alert_unsubscribe_link', [], $localeCode) }}</a>
        </p>
    </div>
</body>
</html>
