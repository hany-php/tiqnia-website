<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>Tiqnia Test Mail</title>
</head>
<body style="font-family: 'Segoe UI', Tahoma, Arial, sans-serif; background:#f4f6fb; margin:0; padding:24px; color:#0f172a;">
    <div style="max-width:560px; margin:0 auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; padding:24px;">
        <h1 style="margin:0 0 12px; font-size:18px; color:#3d4199;">رسالة اختبار إعدادات البريد — تقنية</h1>
        <p style="margin:0 0 12px; font-size:14px; color:#334155;">
            إعدادات إرسال البريد الإلكتروني تعمل بنجاح، وسيتم استلام طلبات العملاء الجديدة على البريد المحدد:
        </p>
        <p style="margin:0 0 12px; font-size:14px; font-weight:700; color:#0f172a;" dir="ltr">{{ $recipientEmail }}</p>
        <p style="margin:0; font-size:12px; color:#64748b;" dir="ltr">Timestamp: {{ $sentAt }}</p>
    </div>
</body>
</html>
