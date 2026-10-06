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
     می‌کنه) و باید فوراً ببینه، نه بعد از بردن ماوس روی پیش‌نمایش.

     bsOnNearViewport(el, cb): برای محتوای دیدنیِ پایین صفحه (ابزارک‌ها/نوارهای
     پاورقی). cb یک‌بار: اگه el همین الان در BS_NEAR_MARGIN مونده به دید باشه
     (یا آیفریم پیش‌نمایش) فوراً، وگرنه با نزدیک شدن به دید
     (IntersectionObserver) یا اولین تعامل، هرکدوم زودتر ⇒ ساخت همیشه بیرون
     از دید (بدون CLS). باید درست بعد از el (inline، نه <head>) صدا زده بشه.

     bsDelayRefresh(): وقتی محتوایی که خودش جزء‌های تأخیری داره (مثلاً
     مگامنو/شعار لوگو داخل نوار پاورقی) دیرتر از اولین تعامل وارد DOM می‌شه،
     callbackهای اجرا‌شده‌ی بقیه‌ی اجزا (همه idempotent) دوباره اجرا می‌شن. --}}
<script>
    (function () {
        if (window.bsOnFirstInteraction) return;
        var events = ['pointermove', 'pointerdown', 'touchstart', 'keydown', 'scroll', 'wheel', 'focusin'];
        var queue = [], all = [];
        window.bsInteracted = window.self !== window.top;
        window.BS_NEAR_MARGIN = 400;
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
            all.push(cb);
            if (window.bsInteracted) whenParsed(cb);
            else queue.push(cb);
        };
        window.bsDelayRefresh = function () {
            if (window.bsInteracted) all.forEach(whenParsed);
        };
        window.bsOnNearViewport = function (el, cb) {
            var done = false, io = null;
            function run() {
                if (done) return;
                done = true;
                if (io) io.disconnect();
                cb();
            }
            if (!el || window.bsInteracted || el.getBoundingClientRect().top < window.innerHeight + window.BS_NEAR_MARGIN) { run(); return; }
            window.bsOnFirstInteraction(run);
            if ('IntersectionObserver' in window) {
                io = new IntersectionObserver(function (entries) {
                    if (entries.some(function (e) { return e.isIntersecting; })) run();
                }, { rootMargin: window.BS_NEAR_MARGIN + 'px 0px' });
                io.observe(el);
            }
        };
        if (!window.bsInteracted) events.forEach(function (ev) { window.addEventListener(ev, fire, { capture: true, passive: true }); });
    })();
</script>
