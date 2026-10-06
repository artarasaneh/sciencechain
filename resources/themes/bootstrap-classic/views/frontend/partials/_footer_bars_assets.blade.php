{{-- ═══ «نوارهای بالا و پایین پاورقی» — تأخیر رندر ═══
     از App\Support\FooterBars::render() درست بعد از هر نوار (نه <head>) میاد —
     bsOnNearViewport باید همون لحظه، پیش از نمایش، موقعیت نوار رو بسنجه.
     ساخت نزدیک دید یا با اولین تعامل (هسته‌ی مشترک) ⇒ بدون CLS؛ بعدش
     bsDelayRefresh() تا جزء‌های تأخیری المان‌های داخل نوار (مگامنو، شعار لوگو،
     ...) که شاید زودتر اجرا شدن، این محتوای تازه رو هم بسازن. --}}
<script>
    (function () {
        var bar = document.querySelector('[data-bsc-bar="{{ $bsFbPrefix }}"]');
        bsOnNearViewport(bar, function () {
            bar.querySelectorAll('template.bs-fb-tpl').forEach(function (t) { t.replaceWith(t.content.cloneNode(true)); });
            bsDelayRefresh();
        });
    })();
</script>
