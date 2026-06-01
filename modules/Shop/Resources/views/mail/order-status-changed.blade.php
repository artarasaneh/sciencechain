<!DOCTYPE html><html dir="rtl" lang="fa"><head><meta charset="UTF-8">
<style>body{font-family:Tahoma,Arial,sans-serif;background:#f4f4f4;margin:0;padding:20px;direction:rtl}.container{max-width:560px;margin:0 auto;background:white;border-radius:12px;overflow:hidden}.header{background:#6366f1;color:white;padding:24px 32px;text-align:center}.body{padding:32px}.badge{display:inline-block;padding:6px 16px;border-radius:20px;background:#e0e7ff;color:#4f46e5;font-weight:bold;font-size:14px;margin:12px 0}.footer{background:#f9fafb;padding:16px 32px;text-align:center;font-size:12px;color:#9ca3af}</style>
</head><body>
<div class="container">
  <div class="header"><h1 style="margin:0;font-size:18px">به‌روزرسانی وضعیت سفارش</h1></div>
  <div class="body">
    <p>سلام {{ $order->user?->name ?? 'کاربر گرامی' }} عزیز،</p>
    <p>وضعیت سفارش <strong>{{ $order->order_number }}</strong> تغییر کرد:</p>
    <div class="badge">{{ \Modules\Shop\Models\Order::statusLabel($toStatus) }}</div>
    @if($comment)
    <p style="background:#f9fafb;border-right:3px solid #6366f1;padding:10px;font-size:13px;color:#374151">{{ $comment }}</p>
    @endif
  </div>
  <div class="footer">این ایمیل به صورت خودکار ارسال شده است.</div>
</div>
</body></html>
