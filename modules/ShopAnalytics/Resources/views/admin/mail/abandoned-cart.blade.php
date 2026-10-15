<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
<meta charset="UTF-8">
<style>
    body { font-family: 'Tahoma', sans-serif; background: #f9fafb; margin: 0; padding: 20px; direction: rtl; }
    .container { max-width: 520px; margin: 0 auto; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 6px rgba(0,0,0,.08); }
    .header { background: #4f46e5; padding: 28px; text-align: center; }
    .header h1 { color: #fff; font-size: 20px; margin: 0; }
    .body { padding: 28px; }
    .body p { color: #374151; line-height: 1.8; margin-bottom: 16px; }
    .cart-box { border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; margin-bottom: 20px; }
    .cart-box .label { font-size: 12px; color: #6b7280; }
    .cart-box .value { font-size: 18px; font-weight: bold; color: #ef4444; }
    .btn { display: inline-block; background: #4f46e5; color: #fff; padding: 12px 28px; border-radius: 8px; text-decoration: none; font-weight: bold; }
    .footer { text-align: center; padding: 16px; font-size: 11px; color: #9ca3af; }
</style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>سبد خرید شما منتظر است!</h1>
    </div>
    <div class="body">
        <p>سلام،</p>
        <p>به نظر می‌رسد چیزهایی در سبد خریدتان جا مانده‌اند. ما آن‌ها را برای شما نگه داشته‌ایم.</p>

        <div class="cart-box">
            <div class="label">ارزش سبد خرید</div>
            <div class="value">{{ number_format($cart->total_value) }} تومان</div>
            <div class="label" style="margin-top:8px">{{ $cart->items_count }} قلم کالا</div>
        </div>

        <p style="text-align:center">
            <a href="{{ config('app.url') }}/cart" class="btn">بازگشت به سبد خرید</a>
        </p>

        <p style="font-size: 12px; color: #6b7280; margin-top: 20px;">
            اگر این ایمیل را به اشتباه دریافت کرده‌اید، لطفاً آن را نادیده بگیرید.
        </p>
    </div>
    <div class="footer">
        {{-- ایمیل مشتری ⇒ نام خود فروشگاه (site_name())، نه نام CMS --}}
        © {{ date('Y') }} {{ site_name() }} — تمامی حقوق محفوظ است
    </div>
</div>
</body>
</html>
