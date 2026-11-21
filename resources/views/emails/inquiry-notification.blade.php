<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>New Lead Notification</title>
</head>
<body style="font-family: 'Segoe UI', Tahoma, Arial, sans-serif; background:#f4f6fb; margin:0; padding:24px; color:#0f172a;">
    <div style="max-width:600px; margin:0 auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; padding:24px;">
        <h1 style="margin:0 0 12px; font-size:20px; color:#3d4199;">طلب تواصل جديد — تقنية</h1>
        <p style="margin:0 0 18px; font-size:14px; color:#475569;">تم تسجيل طلب تواصل جديد عبر الموقع الإلكتروني:</p>

        <table style="width:100%; border-collapse:collapse; font-size:14px; margin-bottom:20px;">
            <tr>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0; font-weight:700; width:140px;">الاسم:</td>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0;">{{ $inquiry->name }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0; font-weight:700;">الهاتف:</td>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0;" dir="ltr">{{ $inquiry->phone }}</td>
            </tr>
            @if ($inquiry->email)
                <tr>
                    <td style="padding:8px 0; border-bottom:1px solid #e2e8f0; font-weight:700;">البريد:</td>
                    <td style="padding:8px 0; border-bottom:1px solid #e2e8f0;" dir="ltr">{{ $inquiry->email }}</td>
                </tr>
            @endif
            <tr>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0; font-weight:700;">الخدمة:</td>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0;">{{ $serviceTitle ?? ($inquiry->service_slug ?: 'consultation') }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0; font-weight:700;">اللغة:</td>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0;">{{ strtoupper($inquiry->locale) }}</td>
            </tr>
        </table>

        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px; margin-bottom:20px;">
            <strong style="display:block; margin-bottom:6px; font-size:13px; color:#334155;">تفاصيل الرسالة:</strong>
            <p style="margin:0; font-size:14px; line-height:1.7; white-space:pre-line;">{{ $inquiry->message }}</p>
        </div>

        <a href="{{ $adminUrl }}" style="display:inline-block; background:#3d4199; color:#ffffff; text-decoration:none; padding:10px 18px; border-radius:8px; font-weight:600; font-size:14px;">
            فتح الطلب في لوحة التحكم
        </a>
    </div>
</body>
</html>
