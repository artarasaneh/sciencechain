{{-- «عمومی ‹ پیغام کوکی» — Google Analytics (ID از /admin/settings ‹ سئو)، مسدود در دسته‌ی «تحلیلی» تا رضایت
     بازدیدکننده (موتور: _cookie_consent.blade.php؛ «پیغام کوکی = غیرفعال» ⇒ همه‌ی اسکریپت‌های برچسب‌دار اجرا
     می‌شوند — خط ۶۲ همان فایل). نقشه‌ی فایل‌ها: بالای
     resources/views/admin/themes/bootstrap-customizer/cookie-notice.blade.php

     ═══ ۲۰۲۶-۱۱-۱۴ — بارگذاری تأخیری gtag (بهینه‌سازی PageSpeed) ═══
     اندازه‌گیری واقعی روی artarasaneh.com: gtag.js تنها بزرگ‌ترین هزینه‌ی JS صفحه بود —
     ۵۴۲KB از کل ۸۱۵KB جاوااسکریپت صفحه. `async` جلوی مسدود‌شدن رندر را می‌گیرد ولی
     جلوی پارس/اجرای ۵۴۲KB روی رشته‌ی اصلی را نمی‌گیرد، و همین روی TBT و تعاملی‌شدن
     صفحه می‌نشیند.
     راه‌حل: تگ‌های `js`/`config` همین حالا در dataLayer صف می‌شوند (الگوی رسمی
     خودِ گوگل — صف بعد از رسیدن کتابخانه با همان زمان واقعی بازدید پخش می‌شود)، ولی
     دانلود خودِ کتابخانه تا **اولین تعامل کاربر** یا **بی‌کاری بعد از load** عقب می‌افتد.
     ⚠️ معاوضه‌ی آگاهانه: بازدیدکننده‌ای که در همان چند ثانیه‌ی اول و بدون هیچ تعاملی
     صفحه را ببندد، ثبت نمی‌شود. عدد تأخیر در GTAG_IDLE_MS پائین قابل تغییر است. --}}
@php $bsGaId = trim((string) \App\Models\Setting::get('google_analytics_id', '')); @endphp
@if(preg_match('/^[A-Za-z0-9-]{4,40}$/', $bsGaId))
    <script type="text/plain" data-cookie-category="analytics">
    (function () {
        var ID = @json($bsGaId);
        /* مهلت بارگذاری در صورت نبودِ هیچ تعاملی (میلی‌ثانیه) */
        var GTAG_IDLE_MS = 3000;

        window.dataLayer = window.dataLayer || [];
        function gtag() { dataLayer.push(arguments); }
        window.gtag = gtag;
        gtag('js', new Date());
        gtag('config', ID);

        var done = false;
        function loadGtag() {
            if (done) return;
            done = true;
            var s = document.createElement('script');
            s.async = true;
            s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(ID);
            document.head.appendChild(s);
        }

        /* اولین نشانه‌ی واقعی حضور کاربر — once:true پس خودش پاک می‌شود */
        ['pointerdown', 'keydown', 'touchstart', 'scroll', 'wheel'].forEach(function (ev) {
            window.addEventListener(ev, loadGtag, { passive: true, once: true });
        });

        /* بدون تعامل هم در نهایت لود شود تا بازدید از دست نرود */
        function schedule() {
            if ('requestIdleCallback' in window) {
                requestIdleCallback(loadGtag, { timeout: GTAG_IDLE_MS });
            } else {
                setTimeout(loadGtag, GTAG_IDLE_MS);
            }
        }
        if (document.readyState === 'complete') schedule();
        else window.addEventListener('load', schedule, { once: true });
    })();
    </script>
@endif
