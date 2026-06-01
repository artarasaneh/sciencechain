<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Tahoma, Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 20px; direction: rtl; }
        .container { max-width: 560px; margin: 0 auto; background: white; border-radius: 12px; overflow: hidden; }
        .header { background: #4f46e5; color: white; padding: 28px 32px; text-align: center; }
        .header h1 { margin: 0; font-size: 22px; }
        .body { padding: 32px; }
        .row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #f0f0f0; font-size: 14px; }
        .label { color: #6b7280; }
        .value { font-weight: 600; color: #111827; }
        .footer { background: #f9fafb; padding: 16px 32px; text-align: center; font-size: 12px; color: #9ca3af; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>✅ پرداخت موفق</h1>
        <p style="margin:8px 0 0; opacity:.8">پرداخت شما با موفقیت ثبت شد</p>
    </div>
    <div class="body">
        <p>سلام {{ $payment->user?->name ?? 'کاربر گرامی' }} عزیز،</p>
        <p>پرداخت شما با موفقیت انجام شد. جزئیات تراکنش:</p>

        <div class="row"><span class="label">شماره پیگیری</span><span class="value" style="direction:ltr">{{ $payment->ref_id ?: $payment->transaction_id }}</span></div>
        <div class="row"><span class="label">مبلغ</span><span class="value">{{ number_format($payment->amount) }} ریال</span></div>
        <div class="row"><span class="label">درگاه</span><span class="value">{{ ucfirst($payment->gateway) }}</span></div>
        <div class="row"><span class="label">زمان</span><span class="value">{{ $payment->paid_at?->format('Y/m/d H:i') }}</span></div>
    </div>
    <div class="footer">این ایمیل به صورت خودکار ارسال شده است.</div>
</div>
</body>
</html>
