{{-- ═══ «ناوبری ثابت موبایل» — تأخیر رندر ═══
     فقط وقتی تأخیر روشنه، درست بعد از #bsMobNav در _mobile_nav include می‌شه
     (نه <head>) تا روی موبایل همون لحظه، پیش از نمایش، ساخته بشه.
     رندر PHP: App\Support\MobileStickyNav.
     - نوار: صفحه‌ی موبایل (<992px، همون مرز d-lg-none) یا آیفریم پیش‌نمایش ⇒
       فوراً؛ دسکتاپ ⇒ فقط اگه پنجره به عرض موبایل کوچیک بشه.
     - منوی داخلی «گسترش»: اولین تعامل (pointerdown/keydown پیش از click
       دکمه‌ی گسترش رخ می‌دن ⇒ محتوا قبل از باز شدن آماده‌ست). --}}
<script>
    (function () {
        var mq = window.matchMedia('(max-width: 991.98px)');
        function buildInner() {
            document.querySelectorAll('template.bs-mn-inner-tpl').forEach(function (t) { t.replaceWith(t.content.cloneNode(true)); });
        }
        function build() {
            var t = document.querySelector('#bsMobNav > template.bs-mn-tpl');
            if (t) t.replaceWith(t.content.cloneNode(true));
            if (window.bsInteracted) buildInner();
        }
        bsOnFirstInteraction(buildInner);
        if (window.bsInteracted || mq.matches) { build(); return; }
        function onChange(e) {
            if (!e.matches) return;
            build();
            if (mq.removeEventListener) mq.removeEventListener('change', onChange); else mq.removeListener(onChange);
        }
        if (mq.addEventListener) mq.addEventListener('change', onChange); else mq.addListener(onChange);
    })();
</script>
