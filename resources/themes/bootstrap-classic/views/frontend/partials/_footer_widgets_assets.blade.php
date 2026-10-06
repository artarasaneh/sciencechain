{{-- ═══ «ابزارک‌های پاورقی» — تأخیر رندر ═══
     فقط وقتی تأخیر روشنه و ستونی هست، درست بعد از #bsFooterRow در _footer
     include می‌شه (نه <head>) — چون bsOnNearViewport باید همون لحظه، پیش از
     نمایش، موقعیت پاورقی رو بسنجه. رندر PHP: App\Support\FooterWidgets.
     ساخت نزدیک دید یا با اولین تعامل (هسته‌ی مشترک) ⇒ بدون CLS. --}}
<script>
    window.bsFooterWidgetsHydrate = function () {
        document.querySelectorAll('template.bs-fw-tpl').forEach(function (t) { t.replaceWith(t.content.cloneNode(true)); });
    };
    bsOnNearViewport(document.getElementById('bsFooterRow'), window.bsFooterWidgetsHydrate);
</script>
