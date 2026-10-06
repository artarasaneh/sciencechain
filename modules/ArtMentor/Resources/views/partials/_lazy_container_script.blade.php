{{-- ═══ «عناصر سازنده صفحه بدون سئو» — ساخت فرزندان یک کانتینرِ «رندر با تأخیر» ═══
     درست بعد از تگ بسته‌ی کانتینر میاد (App\Support\BuilderLazyContainers) ⇒
     previousElementSibling = همون کانتینر. نزدیک دید یا اولین تعامل
     (bsOnNearViewport هسته‌ی تم bootstrap-classic؛ اگه تم دیگه‌ای فعاله و هسته
     نیست ⇒ فوراً). بعد از ساخت: pbInitScope (راه‌اندازی ویجت‌های تعاملیِ همین
     فرزندان، render.blade.php — اگه هنوز لود نشده، اسکن اولیه‌ی خودش پیداشون
     می‌کنه) + bsDelayRefresh (جزء‌های تأخیری دیگه‌ی تم) + بازچینش: ویجت‌هایی
     مثل کاروسل عرضشون رو با رویداد window load دوباره حساب می‌کنن که برای
     محتوای دیرتر ساخته‌شده هرگز نمیاد ⇒ همون handlerهای resize یک‌بار بعد از
     ساخت و بعد از لود تصاویر همین فرزندان صدا زده می‌شن. --}}
<script>
    (function () {
        var c = document.currentScript && document.currentScript.previousElementSibling;
        if (!c) return;
        function build() {
            var t = c.querySelector(':scope > template.pb-lazy-tpl');
            if (!t) return;
            var frag = t.content.cloneNode(true);
            var els = Array.prototype.slice.call(frag.children);
            t.replaceWith(frag);
            if (window.pbInitScope) els.forEach(function (el) { window.pbInitScope(el); });
            if (window.bsDelayRefresh) window.bsDelayRefresh();
            var timer = null;
            function relayout() {
                clearTimeout(timer);
                timer = setTimeout(function () { window.dispatchEvent(new Event('resize')); }, 50);
            }
            relayout();
            els.forEach(function (el) {
                el.querySelectorAll('img').forEach(function (img) { if (!img.complete) img.addEventListener('load', relayout, { once: true }); });
            });
        }
        if (window.bsOnNearViewport) window.bsOnNearViewport(c, build); else build();
    })();
</script>
