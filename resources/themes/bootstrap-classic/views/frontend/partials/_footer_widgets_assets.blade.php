{{-- ═══ «ابزارک‌های پاورقی» — تأخیر رندر ═══
     فقط وقتی تأخیر روشنه و ستونی هست، درست بعد از #bsFooterRow در _footer
     include می‌شه (نه <head>) — چون باید همون لحظه، پیش از نمایش، موقعیت
     پاورقی رو بسنجه. رندر PHP: App\Support\FooterWidgets.
     ساخت: اگه پاورقی همین الان در MARGIN مونده به دید (یا آیفریم پیش‌نمایش)
     ⇒ فوراً؛ وگرنه با نزدیک شدن به دید (IntersectionObserver) یا اولین تعامل
     (bsOnFirstInteraction)، هرکدوم زودتر — همیشه بیرون از دید ⇒ بدون CLS. --}}
<script>
    (function () {
        var row = document.getElementById('bsFooterRow');
        var margin = {{ \App\Support\FooterWidgets::MARGIN }};
        var io = null;
        /* ساخت یک‌باره (idempotent) */
        function hydrate() {
            if (io) { io.disconnect(); io = null; }
            document.querySelectorAll('template.bs-fw-tpl').forEach(function (t) { t.replaceWith(t.content.cloneNode(true)); });
        }
        window.bsFooterWidgetsHydrate = hydrate;
        if (!row || window.bsInteracted || row.getBoundingClientRect().top < window.innerHeight + margin) { hydrate(); return; }
        bsOnFirstInteraction(hydrate);
        if ('IntersectionObserver' in window) {
            io = new IntersectionObserver(function (entries) {
                if (entries.some(function (e) { return e.isIntersecting; })) hydrate();
            }, { rootMargin: margin + 'px 0px' });
            io.observe(row);
        }
    })();
</script>
