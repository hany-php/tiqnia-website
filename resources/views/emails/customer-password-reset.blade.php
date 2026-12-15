@php
    $isAr = ($mailLocale ?? 'ar') === 'ar';
    $dir = $isAr ? 'rtl' : 'ltr';
@endphp
<!DOCTYPE html>
<html lang="{{ $mailLocale ?? 'ar' }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('ui.customer_reset_email_subject', locale: $mailLocale ?? 'ar') }}</title>
</head>
<body style="margin:0;padding:24px;background:#f8fafc;font-family:Arial,Helvetica,sans-serif;color:#0f172a;direction:{{ $dir }};text-align:{{ $isAr ? 'right' : 'left' }};">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;padding:28px;">
        <h1 style="margin:0 0 12px;font-size:20px;color:#1e293b;">
            {{ __('ui.customer_reset_email_greeting', ['name' => $customerName], locale: $mailLocale ?? 'ar') }}
        </h1>
        <p style="margin:0 0 18px;font-size:15px;line-height:1.7;color:#334155;">
            {{ __('ui.customer_reset_email_intro', locale: $mailLocale ?? 'ar') }}
        </p>
        <p style="margin:24px 0;text-align:center;">
            <a href="{{ $resetUrl }}" style="display:inline-block;background:#3d4199;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 24px;border-radius:10px;font-size:15px;">
                {{ __('ui.customer_reset_email_cta', locale: $mailLocale ?? 'ar') }}
            </a>
        </p>
        <p style="margin:0 0 12px;font-size:13px;line-height:1.6;color:#64748b;">
            {{ __('ui.customer_reset_email_expiry', locale: $mailLocale ?? 'ar') }}
        </p>
        <p style="margin:0;font-size:12px;color:#94a3b8;word-break:break-all;">
            {{ $resetUrl }}
        </p>
    </div>
</body>
</html>
