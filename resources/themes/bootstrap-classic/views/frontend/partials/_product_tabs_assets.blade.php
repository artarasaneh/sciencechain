{{-- ═══ «تب‌های مخفی محصولات» — تأخیر رندر ═══
     فقط وقتی تأخیر روشنه، بعد از #bsTabsWrap در صفحه‌ی محصول include می‌شه.
     رندر PHP: App\Support\ProductTabs. محتوای زبانه‌های غیرفعال تا اولین تعامل
     (bsOnFirstInteraction) یا قبل از نمایش هر زبانه (show.bs.tab — کلیک، کیبورد،
     یا باز شدن برنامه‌ای مثل #bsTabFaq) ساخته می‌شه. --}}
<script>
    (function () {
        function hydrate() {
            document.querySelectorAll('#bsTabsWrap template.bs-pt-tpl').forEach(function (t) { t.replaceWith(t.content.cloneNode(true)); });
        }
        bsOnFirstInteraction(hydrate);
        document.addEventListener('show.bs.tab', function (e) {
            if (e.target && e.target.closest && e.target.closest('#bsTabsWrap')) hydrate();
        });
    })();
</script>
