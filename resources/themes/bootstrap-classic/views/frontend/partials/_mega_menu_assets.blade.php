{{-- ═══ «مگامنو» — CSS + تأخیر رندر + آینه‌ی JS ═══
     یک‌بار از <head> لایوت تم (layouts/app.blade.php) include می‌شه.
     - رندر PHP (منبع واحد): App\Support\MegaMenu
     - bsMegaRenderItem(): آینه‌ی دقیق MegaMenu::renderNavItem() — فقط برای
       پیش‌نمایش زنده‌ی المان «منو» در نوارهای سربرگ/پاورقی (bscRenderTopbarElement).
       هر تغییر در یکی، باید در دیگری هم اعمال بشه.
     - تأخیر رندر («سرعت و عملکرد ‹ اجزای تأخیر رندر ‹ مگامنو»): وقتی روشنه،
       محتوای پنل داخل <template class="bs-mega-tpl"> می‌مونه (جزو DOM زنده
       نیست) و با اولین تعامل کاربر — حرکت ماوس، لمس، کیبورد، اسکرول، فوکوس —
       یا هر حال قبل از باز شدن خودِ پنل (show.bs.dropdown)، یک‌جا ساخته می‌شه.
       ⚠️ همون هشدار سئوی خودِ پنل: لینک‌های داخل پنل تا قبل از تعامل در HTML
       زنده نیستن. --}}
<style>
    /* پنل هم‌عرض کانتینر سایت: آیتم static، و خودِ کانتینر محتوای نوار
       (.container ناوبری پیش‌فرض / .bsc-topbar نوارهای سربرگ) positioned ⇒
       پنل absolute با left/right:0 دقیقاً هم‌عرض همون کانتینره، در هر حالت
       «طرح‌بندی» (جعبه‌ای/تمام عرض/عرض دلخواه). ⚠️ کلاس .container عمداً روی
       خودِ پنل نیست: body.layout-full-width .container پدینگ رو با !important
       صفر می‌کنه (باگ پیداشده در تست end-to-end). */
    .bs-mega { position: static; }
    nav.navbar > .container:has(.bs-mega), .bsc-topbar:has(.bs-mega) { position: relative; }
    /* position:absolute صریح (با specificity بالاتر): بوت‌استرپ برای هر
       .navbar-nav خارج از .navbar-expand-* (مثل ul المان «منو» در نوارهای
       سربرگ) .dropdown-menu را position:static می‌کند ⇒ بدون این خط، پنل
       داخل نوار به‌جای روی محتوا، درون جریان صفحه باز می‌شد (پیداشده در تست). */
    .bs-mega > .dropdown-menu.bs-mega-menu { position: absolute; top: 100%; left: 0; right: 0; padding: 1.25rem 1.5rem; }
    .bs-mega-grid { display: grid; grid-template-columns: repeat(var(--bs-mega-cols, 4), minmax(0, 1fr)); gap: 1rem 1.5rem; }
    .bs-mega-title { display: block; font-weight: 700; margin-bottom: .5rem; color: inherit; text-decoration: none; }
    a.bs-mega-title:hover { text-decoration: underline; }
    .bs-mega-links .bs-mega-link { padding: .25rem 0; white-space: normal; background: none; }
    .bs-mega-links .bs-mega-link:hover { text-decoration: underline; }
</style>
<script>
    var BSC_MEGA_DELAY = @json(\App\Support\MegaMenu::delayEnabled());

    /* آینه‌ی MegaMenu::renderNavItem()/panelInner() */
    function bsMegaRenderItem(m) {
        var E = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]; }); };
        var cols = Math.max(2, Math.min(6, parseInt(m.mega_columns, 10) || 2));
        var inner = '<div class="bs-mega-grid" style="--bs-mega-cols:' + cols + '">';
        (m.children || []).forEach(function (c) {
            inner += '<div class="bs-mega-col">' + (c.url ? '<a class="bs-mega-title" href="' + E(c.url) + '">' + E(c.label) + '</a>' : '<span class="bs-mega-title">' + E(c.label) + '</span>');
            if (c.children && c.children.length) {
                inner += '<ul class="bs-mega-links list-unstyled mb-0">';
                c.children.forEach(function (l) { inner += '<li><a class="dropdown-item bs-mega-link" href="' + E(l.url || '#') + '">' + E(l.label) + '</a></li>'; });
                inner += '</ul>';
            }
            inner += '</div>';
        });
        inner += '</div>';
        var body = (BSC_MEGA_DELAY && !window.bsMegaHydrated) ? '<template class="bs-mega-tpl">' + inner + '</template>' : inner;
        return '<li class="nav-item dropdown bs-mega"><a class="nav-link dropdown-toggle" href="' + E(m.url || '#') + '" role="button" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false">' + E(m.label) + '</a><div class="dropdown-menu bs-mega-menu">' + body + '</div></li>';
    }

    /* تأخیر رندر — ساخت یک‌بارهٔ همه‌ی پنل‌ها با اولین تعامل */
    (function () {
        var events = ['pointermove', 'pointerdown', 'touchstart', 'keydown', 'scroll', 'wheel', 'focusin'];
        function hydrate() {
            window.bsMegaHydrated = true;
            document.querySelectorAll('template.bs-mega-tpl').forEach(function (t) { t.replaceWith(t.content.cloneNode(true)); });
            events.forEach(function (ev) { window.removeEventListener(ev, hydrate, true); });
        }
        events.forEach(function (ev) { window.addEventListener(ev, hydrate, { capture: true, passive: true }); });
        // ضمانت: حتی بدون رویدادهای بالا، قبل از باز شدن پنل محتوا ساخته می‌شه
        document.addEventListener('show.bs.dropdown', function (e) {
            var t = e.target && e.target.parentElement && e.target.parentElement.querySelector('template.bs-mega-tpl');
            if (t) hydrate();
        });
    })();
</script>
