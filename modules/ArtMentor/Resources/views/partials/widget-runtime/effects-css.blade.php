{{-- ═══ CSS ویجت‌های «جلوه‌های تعاملی» آرت‌منتور (۲۰۲۶-۱۱-۰۷) ═══
     scroll-sequence (.pb-seq) · gallery-3d (.pb-g3d + .pb-lb) · stacked-cards (.pb-deck) · dot-globe (.pb-globe)
     مصرف‌کننده‌ها: partials/_runtime_head.blade.php (سایت) و index.blade.php (کانواس ویرایشگر) — یک CSS برای
     هر دو، تا پیش‌نمایش کانواس و سایت یکی باشند (قانون ۴.۲).
     ⚠️ روی والدهای زنجیره‌ی preserve-3d (حلقه/کارت‌ها) هرگز overflow:hidden نگذارید؛ عمق صاف می‌شود.
     ۲۰۲۶-۱۱-۱۰: خودِ CSS در public/css/artmentor/effects.css (استاتیک، کش مرورگر) — قبلاً ~۲۱KB inline در هر صفحه. --}}
<link rel="stylesheet" href="{{ \App\Support\BuilderRuntime::asset('css/artmentor/effects.css') }}">
