<!DOCTYPE html><html dir="rtl" lang="fa"><head><meta charset="UTF-8">
<style>body{font-family:Tahoma,sans-serif;background:#f9fafb;direction:rtl;padding:20px}
.card{max-width:520px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 1px 6px rgba(0,0,0,.08)}
.header{background:#4f46e5;padding:28px;text-align:center;color:#fff}.header h1{margin:0;font-size:20px}
.body{padding:28px}.body p{color:#374151;line-height:1.8;margin-bottom:12px}
.btn{display:inline-block;background:#4f46e5;color:#fff;padding:12px 28px;border-radius:8px;text-decoration:none;font-weight:bold}
.footer{text-align:center;padding:16px;font-size:11px;color:#9ca3af;border-top:1px solid #e5e7eb}</style></head>
<body><div class="card">
<div class="header"><h1>تبریک! فروشگاه شما تایید شد 🎉</h1></div>
<div class="body">
<p>سلام {{ $vendor->shop_name }}،</p>
<p>فروشگاه شما توسط تیم ما بررسی و <strong>تایید</strong> شد. حالا می‌توانید وارد پنل فروشنده شوید و محصولات خود را اضافه کنید.</p>
<p style="text-align:center"><a href="{{ config('app.url') }}/vendor/dashboard" class="btn">ورود به پنل فروشنده</a></p>
</div>
<div class="footer">© {{ date('Y') }} {{ config('app.name') }}</div>
</div></body></html>
