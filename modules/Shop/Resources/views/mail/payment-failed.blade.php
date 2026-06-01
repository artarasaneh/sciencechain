<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Tahoma, Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 20px; direction: rtl; }
        .container { max-width: 560px; margin: 0 auto; background: white; border-radius: 12px; overflow: hidden; }
        .header { background: #dc2626; color: white; padding: 28px 32px; text-align: center; }
        .header h1 { margin: 0; font-size: 22px; }
        .body { padding: 32px; }
        .btn { display: inline-block; background: #4f46e5; color: white; padding: 12px 28px; border-radius: 8px; text-decoration: none; font-size: 14px; margin-top: 16px; }
        .footer { background: #f9fafb; padding: 16px 32px; text-align: center; font-size: 12px; color: #9ca3af; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>❌ پرداخت ناموفق</h1>
    </div>
    <div class="body">
        <p>سلام {{ $payment->user?->name ?? 'کاربر گرامی' }} عزیز،</p>
        <p>متأسفانه پرداخت شما انجام نشد.</p>

        @if($reason)
        <p style="color:#dc2626; background:#fef2f2; padding:12px; border-radius:8px; font-size:14px;">{{ $reason }}</p>
        @endif

        <p style="color:#6b7280; font-size:14px;">مبلغی از حساب شما برداشت نشده است. می‌توانید مجدداً تلاش کنید.</p>

        <a href="{{ url('/') }}" class="btn">تلاش مجدد</a>
    </div>
    <div class="footer">این ایمیل به صورت خودکار ارسال شده است.</div>
</div>
</body>
</html>
