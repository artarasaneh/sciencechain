<!DOCTYPE html><html dir="rtl" lang="fa"><head><meta charset="UTF-8">
<style>body{font-family:Tahoma,Arial,sans-serif;background:#f4f4f4;margin:0;padding:20px;direction:rtl}.container{max-width:560px;margin:0 auto;background:white;border-radius:12px;overflow:hidden}.header{background:#4f46e5;color:white;padding:28px 32px;text-align:center}.body{padding:32px}.row{display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #f0f0f0;font-size:13px}.label{color:#6b7280}.value{font-weight:600;color:#111827}.footer{background:#f9fafb;padding:16px 32px;text-align:center;font-size:12px;color:#9ca3af}</style>
</head><body>
<div class="container">
  <div class="header"><h1 style="margin:0;font-size:20px">✅ سفارش شما ثبت شد</h1></div>
  <div class="body">
    <p>سلام {{ $order->user?->name ?? 'کاربر گرامی' }} عزیز،</p>
    <p>سفارش شما با موفقیت ثبت شد و در حال پردازش است.</p>
    <div class="row"><span class="label">شماره سفارش</span><span class="value" style="direction:ltr">{{ $order->order_number }}</span></div>
    <div class="row"><span class="label">تعداد کالا</span><span class="value">{{ $order->items->count() }} عدد</span></div>
    <div class="row"><span class="label">مبلغ کل</span><span class="value">{{ number_format($order->total) }} ریال</span></div>
    <div class="row"><span class="label">تاریخ ثبت</span><span class="value">{{ $order->created_at->format('Y/m/d H:i') }}</span></div>
    <p style="margin-top:20px;font-size:12px;color:#6b7280">به محض ارسال سفارش کد رهگیری برای شما ایمیل خواهد شد.</p>
  </div>
  <div class="footer">این ایمیل به صورت خودکار ارسال شده است.</div>
</div>
</body></html>
