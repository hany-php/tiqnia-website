<!DOCTYPE html>
<html lang="{{ $inquiry->locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>Tiqnia</title>
</head>
<body style="font-family: 'Segoe UI', Tahoma, Arial, sans-serif; background:#f4f6fb; margin:0; padding:24px; color:#0f172a;">
    <div style="max-width:580px; margin:0 auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; padding:24px;">
        <h1 style="margin:0 0 12px; font-size:19px; color:#3d4199;">
            {{ $isRtl ? 'مرحباً '.$inquiry->name.'،' : 'Hello '.$inquiry->name.',' }}
        </h1>
        <p style="margin:0 0 18px; font-size:14px; line-height:1.8; white-space:pre-line; color:#334155;">{{ $bodyText }}</p>
        <hr style="border:none; border-top:1px solid #e2e8f0; margin:18px 0;">
        <p style="margin:0; font-size:12px; color:#64748b;">
            {{ $isRtl ? 'تقنية للحلول التقنية المتكاملة — طهطا، سوهاج، مصر' : 'Tiqnia Integrated Technology Solutions — Tahta, Sohag, Egypt' }}
        </p>
    </div>
</body>
</html>
