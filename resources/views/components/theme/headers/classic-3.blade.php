{{-- حالت کلاسیک 3 — طبق بررسی مستقیم فایل‌های HTML مرجع (/template)، ساختار
     هدر بین همه‌ی ۵ حالت کلاسیک کاملاً یکسان است؛ تفاوت واقعی فقط در فایل CSS
     بارگذاری‌شده است (style.header-classic-variant-*.rtl.css، که در
     layouts/app.blade.php بر اساس همین تنظیم انتخاب می‌شود). به همین دلیل
     این partial صرفاً همان markup واقعی/داینامیک classic-1 را include می‌کند —
     کپی کردنش فقط دو نسخه‌ی جدا از یک منطق را نگه‌داری‌پذیر می‌کرد. --}}
@include('components.theme.headers.classic-1')
