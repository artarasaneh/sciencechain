{{-- ═══ پیش‌نمایش زنده‌ی کاستومایزر: runtime آرت‌منتور برای الگوی آرت‌منتوری تازه‌انتخاب‌شده ═══
     (بدون تگ <script> — داخل <script> متغیرهای BSC_* لایوت include می‌شه.)
     پیش‌نمایش‌های «الگوی دلخواه» محتوای /_bsc/page/{id} رو با innerHTML می‌ذارن ⇒ اسکریپت‌ها اجرا نمی‌شن. اگه صفحه
     از اول runtime داشت (BuilderRuntime::tail)، observer خودش بلوک تازه رو با pbInitScope راه می‌ندازه؛ وگرنه این‌جا
     — فقط داخل آیفریم پیش‌نمایش — با ورود اولین [data-pb-page]، runtime کامل یک‌بار از /_bsc/builder-runtime
     گرفته و اسکریپت‌هاش به ترتیب (منتظر لود اسکریپت‌های خارجی) اجرا می‌شن. منبع: app/Support/BuilderRuntime.php --}}
var BSC_PB_RUNTIME_URL = @json(url('/_bsc/builder-runtime'));
(function () {
    if (window.self === window.top || !window.MutationObserver) return;
    var loading = false;
    function inject(html) {
        var tpl = document.createElement('template');
        tpl.innerHTML = html;
        var nodes = Array.prototype.slice.call(tpl.content.childNodes);
        (function next() {
            var n = nodes.shift();
            if (!n) return;
            if (n.nodeType === 1 && n.tagName === 'SCRIPT') {
                var s = document.createElement('script');
                Array.prototype.forEach.call(n.attributes, function (a) { s.setAttribute(a.name, a.value); });
                if (n.src) { s.onload = s.onerror = next; document.body.appendChild(s); return; }
                s.textContent = n.textContent;
                document.body.appendChild(s);
            } else if (n.nodeType === 1) {
                document.head.appendChild(n);
            }
            next();
        })();
    }
    new MutationObserver(function () {
        if (window.pbInitScope || loading || !document.querySelector('[data-pb-page]')) return;
        loading = true;
        fetch(BSC_PB_RUNTIME_URL, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(inject);
    }).observe(document.documentElement, { childList: true, subtree: true });
})();
