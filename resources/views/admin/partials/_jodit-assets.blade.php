{{--
    فایل‌های ویرایشگر Jodit — **self-hosted** (۲۰۲۶-۱۱-۲۶).

    چرا: تا پیش از این، هر شش فرم نوشته/برگه/محصول این دو فایل را از `cdn.jsdelivr.net`
    می‌گرفتند — هم نقض مستقیم «ممنوعات مطلق: CDN» در `CLAUDE.md`، هم محتمل‌ترین علت باگ باز
    «`Jodit is not defined`» (CDN از ایران اغلب در دسترس نیست و با شکست آن، بلوک
    `Jodit.make(...)` پایین صفحه خطا می‌داد و ویرایشگر اصلاً بالا نمی‌آمد).

    منبع فایل‌ها: پکیج npm `jodit` (در `package.json`)؛ کپی‌شان در `public/vendor/jodit/` با
    `npm run jodit:sync` تازه می‌شود. عمداً از Vite رد نمی‌شوند تا تگ `<script>` **کلاسیک**
    بماند: ماژول ES با `defer` بعد از اسکریپت‌های درون‌خطیِ صفحه اجرا می‌شود و همان خطای
    «Jodit is not defined» را برمی‌گرداند.

    `?v=filemtime` برای cache-busting — همان الگوی `App\Support\BuilderRuntime::asset()`.
--}}
@php
    $joditCss = public_path('vendor/jodit/jodit.min.css');
    $joditJs  = public_path('vendor/jodit/jodit.min.js');
@endphp
<link rel="stylesheet" href="{{ asset('vendor/jodit/jodit.min.css') }}{{ is_file($joditCss) ? '?v=' . filemtime($joditCss) : '' }}">
<script src="{{ asset('vendor/jodit/jodit.min.js') }}{{ is_file($joditJs) ? '?v=' . filemtime($joditJs) : '' }}"></script>

{{-- اتصال به کتابخانه‌ی رسانه (آپلود واقعی به‌جای base64) — باید بعد از jodit.min.js و قبل از Jodit.make بیاید --}}
@include('admin.partials._jodit-media')
