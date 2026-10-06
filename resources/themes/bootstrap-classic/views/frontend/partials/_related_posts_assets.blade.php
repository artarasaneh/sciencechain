{{-- ═══ «بخش پست‌های مرتبط» — تأخیر رندر ═══
     فقط وقتی تأخیر روشنه، درست بعد از #bsSgRelated در posts/show include می‌شه
     (نه <head>) — bsOnNearViewport باید همون لحظه، پیش از نمایش، موقعیت بخش رو
     بسنجه. رندر PHP: App\Support\RelatedPosts. ساخت نزدیک دید یا با اولین
     تعامل (هسته‌ی مشترک) ⇒ بدون CLS. --}}
<script>
    (function () {
        var box = document.getElementById('bsSgRelated');
        bsOnNearViewport(box, function () {
            box.querySelectorAll('template.bs-rp-tpl').forEach(function (t) { t.replaceWith(t.content.cloneNode(true)); });
        });
    })();
</script>
