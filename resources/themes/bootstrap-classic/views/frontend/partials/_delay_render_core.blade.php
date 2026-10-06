{{-- ═══ هسته‌ی مشترک «تأخیر رندر» (سرعت و عملکرد ‹ اجزای تأخیر رندر) ═══
     یک‌بار، قبل از partialهای هر جزء (مگامنو، متن راهنمای لوگو، ...)، از <head>
     لایوت تم include می‌شه. فقط یک مجموعه listener سراسری برای همه‌ی اجزا.

     bsOnFirstInteraction(cb): cb یک‌بار، بعد از اولین تعامل کاربر (حرکت/کلیک
     ماوس، لمس، کیبورد، اسکرول، چرخ ماوس، فوکوس) اجرا می‌شه؛ اگه تعامل قبلاً
     رخ داده، فوراً. ⚠️ اگه تعامل قبل از پایان parse صفحه رخ بده (مثلاً اسکرول
     حین بارگذاری)، اجرای cbها تا DOMContentLoaded عقب می‌افته — وگرنه
     عناصری که بعداً parse می‌شن هیچ‌وقت ساخته نمی‌شدن.

     window.bsInteracted: داخل آیفریم (پیش‌نمایش زنده‌ی کاستومایزر) از اول
     true است — ادمین داره همون لحظه ویرایش می‌کنه (مثلاً شعار رو تایپ
     می‌کنه) و باید فوراً ببینه، نه بعد از بردن ماوس روی پیش‌نمایش. --}}
<script>
    (function () {
        if (window.bsOnFirstInteraction) return;
        var events = ['pointermove', 'pointerdown', 'touchstart', 'keydown', 'scroll', 'wheel', 'focusin'];
        var queue = [];
        window.bsInteracted = window.self !== window.top;
        function whenParsed(cb) {
            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', cb, { once: true });
            else cb();
        }
        function fire() {
            if (window.bsInteracted) return;
            window.bsInteracted = true;
            events.forEach(function (ev) { window.removeEventListener(ev, fire, true); });
            queue.forEach(whenParsed);
            queue = [];
        }
        window.bsOnFirstInteraction = function (cb) {
            if (window.bsInteracted) whenParsed(cb);
            else queue.push(cb);
        };
        if (!window.bsInteracted) events.forEach(function (ev) { window.addEventListener(ev, fire, { capture: true, passive: true }); });
    })();
</script>
