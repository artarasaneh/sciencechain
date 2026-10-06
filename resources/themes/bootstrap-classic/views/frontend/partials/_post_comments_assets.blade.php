{{-- ═══ «بخش نظرات پست‌ها» — تأخیر رندر ═══
     فقط وقتی تأخیر برای همین درخواست فعاله (App\Support\PostComments::deferred())،
     درست بعد از `.bs-bsg-comments` در posts/show include می‌شه (نه <head>) —
     bsOnNearViewport باید همون لحظه، پیش از نمایش، موقعیت بخش رو بسنجه.
     ساخت نزدیک دید یا با اولین تعامل (هسته‌ی مشترک) ⇒ بدون CLS. --}}
<script>
    (function () {
        var box = document.getElementById('bsPostComments');
        bsOnNearViewport(box, function () {
            box.querySelectorAll('template.bs-cm-tpl').forEach(function (t) { t.replaceWith(t.content.cloneNode(true)); });
        });
    })();
</script>
