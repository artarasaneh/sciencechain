<!DOCTYPE html><html dir="rtl" lang="fa"><head><meta charset="UTF-8">
<style>body{font-family:Tahoma,Arial,sans-serif;background:#f4f4f4;margin:0;padding:20px;direction:rtl}.container{max-width:560px;margin:0 auto;background:white;border-radius:12px;overflow:hidden}.header{background:#0891b2;color:white;padding:24px 32px;text-align:center}.body{padding:32px}.tracking{background:#ecfeff;border:1px solid #a5f3fc;border-radius:8px;padding:14px 16px;text-align:center;margin:16px 0}.footer{background:#f9fafb;padding:16px 32px;text-align:center;font-size:12px;color:#9ca3af}</style>
</head><body>
<div class="container">
  <div class="header"><h1 style="margin:0;font-size:18px">🚚 سفارش شما ارسال شد</h1></div>
  <div class="body">
    <p>سلام {{ $order->user?->name ?? 'کاربر گرامی' }} عزیز،</p>
    <p>سفارش <strong>{{ $order->order_number }}</strong> از انبار خارج شد.</p>

    @if($order->tracking_code)
    <div class="tracking">
      <p style="font-size:12px;color:#0891b2;margin-bottom:4px">کد رهگیری مرسوله</p>
      <p style="font-size:22px;font-weight:bold;font-family:monospace;direction:ltr">{{ $order->tracking_code }}</p>
      @if($order->carrier)<p style="font-size:12px;color:#6b7280">{{ $order->carrier }}</p>@endif
    </div>
    @endif

    <p style="font-size:12px;color:#6b7280">معمولاً ۲–۵ روز کاری تا تحویل زمان می‌برد.</p>
  </div>
  <div class="footer">این ایمیل به صورت خودکار ارسال شده است.</div>
</div>
</body></html>
