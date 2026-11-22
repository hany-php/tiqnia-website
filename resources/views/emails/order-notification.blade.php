<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>New Store Order Notification</title>
</head>
<body style="font-family: 'Segoe UI', Tahoma, Arial, sans-serif; background:#f4f6fb; margin:0; padding:24px; color:#0f172a;">
    <div style="max-width:600px; margin:0 auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; padding:24px;">
        <h1 style="margin:0 0 12px; font-size:20px; color:#3d4199;">طلب جديد من المتجر — تقنية</h1>
        <p style="margin:0 0 18px; font-size:14px; color:#475569;">تم تسجيل طلب جديد من المتجر عبر الموقع الإلكتروني:</p>

        <table style="width:100%; border-collapse:collapse; font-size:14px; margin-bottom:20px;">
            <tr>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0; font-weight:700; width:140px;">رقم الطلب:</td>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0;" dir="ltr">{{ $order->reference }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0; font-weight:700;">الاسم:</td>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0;">{{ $order->customer_name }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0; font-weight:700;">الهاتف:</td>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0;" dir="ltr">{{ $order->customer_phone }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0; font-weight:700;">طريقة الاستلام:</td>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0;">{{ $order->fulfilment->getLabel() }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0; font-weight:700;">الحالة:</td>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0;">{{ $order->status->getLabel() }}</td>
            </tr>
            @if ($order->delivery_address)
                <tr>
                    <td style="padding:8px 0; border-bottom:1px solid #e2e8f0; font-weight:700;">العنوان:</td>
                    <td style="padding:8px 0; border-bottom:1px solid #e2e8f0;">{{ $order->delivery_address }}</td>
                </tr>
            @endif
            <tr>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0; font-weight:700;">المجموع الفرعي:</td>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0;">{{ \App\Support\Money::format($order->subtotal, $order->locale ?: 'ar') }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0; font-weight:700;">رسوم التوصيل:</td>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0;">{{ \App\Support\Money::format($order->delivery_fee, $order->locale ?: 'ar') }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0; font-weight:700;">الإجمالي:</td>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0;">{{ \App\Support\Money::format($order->total, $order->locale ?: 'ar') }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0; font-weight:700;">اللغة:</td>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0;">{{ strtoupper($order->locale ?: 'ar') }}</td>
            </tr>
        </table>

        <table style="width:100%; border-collapse:collapse; font-size:14px; margin-bottom:20px;">
            <thead>
                <tr>
                    <th style="text-align:right; padding:8px 0; border-bottom:2px solid #e2e8f0;">المنتج</th>
                    <th style="text-align:right; padding:8px 0; border-bottom:2px solid #e2e8f0;">الكمية</th>
                    <th style="text-align:right; padding:8px 0; border-bottom:2px solid #e2e8f0;">سعر الوحدة</th>
                    <th style="text-align:right; padding:8px 0; border-bottom:2px solid #e2e8f0;">الإجمالي</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td style="padding:8px 0; border-bottom:1px solid #e2e8f0;">{{ $item->product_name }}</td>
                        <td style="padding:8px 0; border-bottom:1px solid #e2e8f0;">{{ $item->quantity }}</td>
                        <td style="padding:8px 0; border-bottom:1px solid #e2e8f0;">{{ \App\Support\Money::format($item->unit_price, $order->locale ?: 'ar') }}</td>
                        <td style="padding:8px 0; border-bottom:1px solid #e2e8f0;">{{ \App\Support\Money::format($item->line_total, $order->locale ?: 'ar') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <a href="{{ $adminUrl }}" style="display:inline-block; background:#3d4199; color:#ffffff; text-decoration:none; padding:10px 18px; border-radius:8px; font-weight:600; font-size:14px;">
            فتح الطلب في لوحة التحكم
        </a>
    </div>
</body>
</html>
