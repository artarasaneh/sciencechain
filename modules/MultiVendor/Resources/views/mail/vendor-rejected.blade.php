<!DOCTYPE html><html dir="rtl" lang="fa"><head><meta charset="UTF-8">
<style>body{font-family:Tahoma,sans-serif;background:#f9fafb;direction:rtl;padding:20px}
.card{max-width:520px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden}
.header{background:#dc2626;padding:24px;text-align:center;color:#fff}.header h1{margin:0;font-size:18px}
.body{padding:28px}.body p{color:#374151;line-height:1.8}
.reason{background:#fef2f2;border-right:4px solid #dc2626;padding:12px 16px;margin:16px 0;font-size:13px;color:#7f1d1d}
.footer{text-align:center;padding:14px;font-size:11px;color:#9ca3af;border-top:1px solid #e5e7eb}</style></head>
<body><div class="card">
<div class="header"><h1>نتیجه بررسی درخواست فروشندگی</h1></div>
<div class="body">
<p>سلام {{ $vendor->shop_name }}،</p>
<p>متأسفانه درخواست فروشندگی شما در این مرحله تایید نشد.</p>
<div class="reason"><strong>دلیل:</strong> {{ $reason }}</div>
<p>در صورت رفع موارد ذکرشده می‌توانید مجدداً درخواست دهید.</p>
</div>
<div class="footer">© {{ date('Y') }} {{ config('app.name') }}</div>
</div></body></html>
