{{-- «عمومی ‹ پیغام کوکی» — بنر/پنجره‌ی رضایت کوکی (GDPR) + موتور فعال‌سازی اسکریپت‌های برچسب‌دار. بنر و پنجره با JS از
     روی window.BSC_COOKIE (App\Support\CookieConsent::config()) ساخته می‌شوند — یک پیاده‌سازی واحد برای سایت و
     پیش‌نمایش زنده (window.bscCookiePreview). نقشه‌ی فایل‌ها: بالای admin/themes/bootstrap-customizer/cookie-notice.blade.php --}}
<style>
    .bsc-cookie { position: fixed; z-index: 9998; max-width: 340px; background: #212529; color: #fff; border-radius: .5rem; padding: .9rem 1rem; box-shadow: 0 4px 20px rgba(0,0,0,.3); font-size: .85rem; margin: 1rem; }
    .bsc-cookie.pos-bottom-left { bottom: 0; left: 0; } .bsc-cookie.pos-bottom-right { bottom: 0; right: 0; }
    /* 🐛 رفع شد (audit «عمومی» ۲۰۲۶-۱۰-۱۵): با left:50% عرض جعبه به نیمه‌ی صفحه محدود می‌شد (موبایل ~۱۵۰px) */
    .bsc-cookie.pos-bottom-center { bottom: 0; left: 0; right: 0; width: fit-content; max-width: min(340px, calc(100% - 2rem)); margin-inline: auto; }
    .bsc-cookie.pos-top-left { top: 0; left: 0; } .bsc-cookie.pos-top-right { top: 0; right: 0; }
    .bsc-cookie.pos-bottom-bar { left: 0; right: 0; bottom: 0; margin: 0; max-width: none; border-radius: 0; display: flex; align-items: center; gap: 1.25rem; padding: .9rem 1.25rem; }
    .bsc-cookie.pos-bottom-bar .bsc-cc-body { flex: 1; min-width: 0; }
    .bsc-cookie.pos-bottom-bar .bsc-cc-actions { flex: none; width: 380px; margin-top: 0; }
    @media (max-width: 767.98px) {
        .bsc-cookie.pos-bottom-bar { flex-direction: column; align-items: stretch; gap: .75rem; }
        .bsc-cookie.pos-bottom-bar .bsc-cc-actions { width: auto; }
    }
    .bsc-cc-title { display: block; font-weight: 700; margin-bottom: .25rem; }
    .bsc-cc-text a { color: #fff; text-decoration: underline; }
    .bsc-cc-actions { display: flex; gap: .5rem; margin-top: .75rem; }
    .bsc-cc-actions .btn, .bsc-cc-foot .btn { flex: 1 1 0; min-width: 0; }
    /* RULES.md ۲.۲ — ارتفاع ثابت دکمه، متن بلند ⇒ «…» + title کامل روی دکمه */
    .bsc-cc-btxt { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; min-width: 0; }
    .bsc-cc-fab { position: fixed; right: 1rem; bottom: 1rem; z-index: 1030; width: 44px; height: 44px; border-radius: 50%; border: 0; background: #212529; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 1.2rem; box-shadow: 0 2px 8px rgba(0,0,0,.25); cursor: pointer; }
    .bsc-cc-modal { position: fixed; inset: 0; z-index: 10000; background: rgba(0,0,0,.5); display: flex; align-items: center; justify-content: center; padding: 1rem; }
    .bsc-cc-dialog { background: var(--bs-body-bg); color: var(--bs-body-color); border-radius: .5rem; width: 100%; max-width: 560px; max-height: calc(100vh - 2rem); display: flex; flex-direction: column; box-shadow: 0 8px 32px rgba(0,0,0,.3); font-size: .9rem; }
    .bsc-cc-head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem 1.25rem; border-bottom: 1px solid var(--bs-border-color); font-weight: 700; }
    .bsc-cc-list { overflow: auto; padding: 0 1.25rem; }
    .bsc-cc-cat { padding: .85rem 0; border-bottom: 1px solid var(--bs-border-color); }
    .bsc-cc-cat:last-child { border-bottom: 0; }
    .bsc-cc-cat-head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; font-weight: 600; }
    .bsc-cc-cat-desc { font-size: .82rem; color: var(--bs-secondary-color); margin-top: .3rem; }
    .bsc-cc-foot { display: flex; gap: .5rem; padding: 1rem 1.25rem; border-top: 1px solid var(--bs-border-color); }
    .bsc-cookie[hidden], .bsc-cc-modal[hidden], .bsc-cc-fab[hidden] { display: none !important; }
    /* تصمیم کاربر ۲۰۲۶-۱۰-۱۵: تا بنر پایینی باز است، دکمه‌های گرد «پاورقی ثابت» (.bs-fx) بالای آن می‌روند — با `translate`
       (ویژگی جدا از bottom/transform، پس با استایل GSE همان المان تداخل ندارد)؛ مقدار را JS پایین حساب می‌کند */
    .bs-fx { translate: 0 calc(-1 * var(--bsc-cc-shift, 0px)); transition: translate .2s ease; }
    /* ناوبری ثابت موبایل (.bs-mn، ۶۴px) — بنر/آیکون پایینی رویش نیفتند */
    @media (max-width: 991.98px) {
        body:has(.bs-mn:not([hidden])) .bsc-cookie:is(.pos-bottom-left, .pos-bottom-center, .pos-bottom-right, .pos-bottom-bar),
        body:has(.bs-mn:not([hidden])) .bsc-cc-fab { bottom: 64px; }
    }
</style>
<script>
window.BSC_COOKIE = @json(\App\Support\CookieConsent::config());
(function () {
    var CATS = ['analytics', 'marketing', 'functional'];
    var inPreview = window.self !== window.top; // آیفریم پیش‌نمایش پنل: بنر همیشه دیده می‌شود، انتخاب ذخیره/ثبت نمی‌شود
    var cfg = window.BSC_COOKIE || {};
    var banner, modal, fab;

    function readConsent() {
        var m = document.cookie.match(new RegExp('(?:^|; )' + (cfg.cookie || 'bsc_consent') + '=([^;]*)'));
        if (!m) return null;
        try {
            var c = JSON.parse(decodeURIComponent(m[1]));
            if (!c || c.v !== cfg.version || !Array.isArray(c.c)) return null; // نسخه‌ی تازه ⇒ رضایت دوباره
            if (Date.now() - (c.t || 0) > cfg.days * 86400000) return null;
            return c;
        } catch (e) { return null; }
    }
    function allowed() {
        if (cfg.position === 'disabled') return CATS.slice(); // بدون سیستم رضایت ⇒ همه‌ی اسکریپت‌های برچسب‌دار اجرا می‌شوند
        var c = readConsent();
        return c ? c.c : [];
    }
    // اسکریپت/iframe ِ برچسب‌دار دسته‌های مجاز را فعال می‌کند (هر کدام فقط یک‌بار)
    function activate() {
        var ok = allowed();
        document.querySelectorAll('script[type="text/plain"][data-cookie-category]:not([data-cc-done])').forEach(function (old) {
            if (ok.indexOf(old.dataset.cookieCategory) === -1) return;
            old.setAttribute('data-cc-done', '1');
            var s = document.createElement('script');
            Array.prototype.forEach.call(old.attributes, function (a) { if (a.name !== 'type' && a.name !== 'data-src' && a.name !== 'data-cc-done') s.setAttribute(a.name, a.value); });
            if (old.dataset.src) { s.src = old.dataset.src; s.async = true; } else { s.text = old.text; }
            old.parentNode.insertBefore(s, old.nextSibling);
        });
        document.querySelectorAll('iframe[data-cookie-category][data-src]:not([src])').forEach(function (f) {
            if (ok.indexOf(f.dataset.cookieCategory) !== -1) f.src = f.dataset.src;
        });
    }
    function uid() {
        if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
        return 'cc-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 12);
    }
    function save(cats, action) {
        if (inPreview) { hideBanner(); closeModal(); return; }
        var prev = readConsent(), before = prev ? prev.c : [];
        var c = { id: (prev && prev.id) || uid(), v: cfg.version, c: cats, t: Date.now() };
        document.cookie = (cfg.cookie || 'bsc_consent') + '=' + encodeURIComponent(JSON.stringify(c)) + '; max-age=' + (cfg.days * 86400) + '; path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
        try {
            var t = document.querySelector('meta[name="csrf-token"]');
            fetch(cfg.endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': t ? t.content : '' }, body: JSON.stringify({ consent_id: c.id, categories: cats, action: action }), keepalive: true }).catch(function () {});
        } catch (e) {}
        hideBanner(); closeModal();
        // پس‌گرفتن رضایت: اسکریپت اجراشده برنمی‌گردد ⇒ کوکی‌های رایج تحلیلی/تبلیغاتی پاک و صفحه دوباره بارگذاری می‌شود
        var revoked = before.some(function (k) { return cats.indexOf(k) === -1; });
        if (revoked) {
            document.cookie.split('; ').forEach(function (p) {
                var n = p.split('=')[0];
                if (/^(_ga|_gid|_gat|_gcl|_fbp|_fbc)/.test(n)) {
                    [location.hostname, '.' + location.hostname.replace(/^www\./, '')].forEach(function (d) { document.cookie = n + '=; max-age=0; path=/; domain=' + d; });
                    document.cookie = n + '=; max-age=0; path=/';
                }
            });
            location.reload();
            return;
        }
        activate();
        document.dispatchEvent(new CustomEvent('bsc:consent', { detail: { categories: cats } }));
    }
    function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }
    function btn(cls, text, fn) {
        var b = el('button', 'btn btn-sm ' + cls); b.type = 'button'; b.title = text;
        b.appendChild(el('span', 'bsc-cc-btxt', text)); b.addEventListener('click', fn); return b;
    }
    function hideBanner() { if (banner) banner.hidden = true; if (fab) fab.hidden = !(cfg.fab && cfg.position !== 'disabled'); updateShift(); }
    // فاصله‌ی لازم تا دکمه‌های .bs-fx روی بنر پایینی نیفتند (فقط وقتی واقعاً هم‌پوشانی افقی و عمودی دارند)
    function updateShift() {
        var root = document.documentElement, shift = 0, fx = document.querySelector('.bs-fx');
        if (banner && !banner.hidden && /\bpos-bottom/.test(banner.className) && fx) {
            var cur = parseFloat(root.style.getPropertyValue('--bsc-cc-shift')) || 0;
            var b = banner.getBoundingClientRect(), f = fx.getBoundingClientRect();
            if (f.width && f.left < b.right && f.right > b.left && f.bottom + cur > b.top) shift = Math.ceil(f.bottom + cur - b.top + 8);
        }
        root.style.setProperty('--bsc-cc-shift', shift + 'px');
    }
    function closeModal() { if (modal) modal.hidden = true; }
    function render() {
        [banner, modal, fab].forEach(function (n) { if (n) n.remove(); });
        banner = modal = fab = null;
        if (cfg.position === 'disabled') { updateShift(); return; }

        banner = el('div', 'bsc-cookie pos-' + cfg.position);
        banner.id = 'bscCookie'; banner.setAttribute('role', 'region'); banner.setAttribute('aria-label', cfg.title || '');
        var body = el('div', 'bsc-cc-body');
        if (cfg.title) body.appendChild(el('strong', 'bsc-cc-title', cfg.title));
        var tx = el('div', 'bsc-cc-text', cfg.text || '');
        if (cfg.policy_url && cfg.policy_text) { tx.appendChild(document.createTextNode(' ')); var a = el('a', '', cfg.policy_text); a.href = cfg.policy_url; tx.appendChild(a); }
        body.appendChild(tx);
        var act = el('div', 'bsc-cc-actions');
        // GDPR: «پذیرش همه» و «رد همه» هم‌وزن و هم‌اندازه
        act.appendChild(btn('btn-primary', cfg.accept_text, function () { save(CATS.slice(), 'accept'); }));
        act.appendChild(btn('btn-primary', cfg.reject_text, function () { save([], 'reject'); }));
        act.appendChild(btn('btn-outline-light', cfg.settings_text, openModal));
        banner.appendChild(body); banner.appendChild(act);

        modal = el('div', 'bsc-cc-modal'); modal.id = 'bscCookieModal'; modal.hidden = true;
        var dlg = el('div', 'bsc-cc-dialog'); dlg.setAttribute('role', 'dialog'); dlg.setAttribute('aria-modal', 'true'); dlg.setAttribute('aria-label', cfg.modal_title || '');
        var head = el('div', 'bsc-cc-head'); head.appendChild(el('span', '', cfg.modal_title));
        var x = el('button', 'btn-close'); x.type = 'button'; x.setAttribute('aria-label', 'بستن'); x.addEventListener('click', closeModal); head.appendChild(x);
        var list = el('div', 'bsc-cc-list');
        ['necessary'].concat(CATS).forEach(function (k) {
            var row = el('div', 'bsc-cc-cat'), h = el('div', 'bsc-cc-cat-head');
            var lab = el('label', '', cfg[k + '_title']); lab.htmlFor = 'bscCc_' + k; h.appendChild(lab);
            var sw = el('div', 'form-check form-switch m-0'), inp = el('input', 'form-check-input');
            inp.type = 'checkbox'; inp.id = 'bscCc_' + k; inp.setAttribute('role', 'switch'); inp.dataset.cat = k;
            if (k === 'necessary') { inp.checked = true; inp.disabled = true; }
            sw.appendChild(inp); h.appendChild(sw); row.appendChild(h);
            row.appendChild(el('div', 'bsc-cc-cat-desc', cfg[k + '_desc'])); list.appendChild(row);
        });
        var foot = el('div', 'bsc-cc-foot');
        foot.appendChild(btn('btn-primary', cfg.reject_text, function () { save([], 'reject'); }));
        foot.appendChild(btn('btn-outline-secondary', cfg.save_text, function () {
            save(Array.prototype.filter.call(modal.querySelectorAll('input[data-cat]'), function (i) { return i.dataset.cat !== 'necessary' && i.checked; }).map(function (i) { return i.dataset.cat; }), 'save');
        }));
        foot.appendChild(btn('btn-primary', cfg.accept_text, function () { save(CATS.slice(), 'accept'); }));
        dlg.appendChild(head); dlg.appendChild(list); dlg.appendChild(foot); modal.appendChild(dlg);
        modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });

        fab = el('button', 'bsc-cc-fab'); fab.type = 'button'; fab.title = cfg.modal_title; fab.setAttribute('aria-label', cfg.modal_title || '');
        fab.appendChild(el('i', 'fa-solid fa-cookie-bite')); fab.addEventListener('click', openModal);

        document.body.appendChild(banner); document.body.appendChild(modal); document.body.appendChild(fab);
        var decided = !inPreview && readConsent();
        banner.hidden = !!decided;
        fab.hidden = !(decided && cfg.fab);
        if (window.ResizeObserver) new ResizeObserver(updateShift).observe(banner);
        updateShift();
    }
    function openModal() {
        if (!modal) return;
        var ok = allowed();
        modal.querySelectorAll('input[data-cat]').forEach(function (i) { if (i.dataset.cat !== 'necessary') i.checked = ok.indexOf(i.dataset.cat) !== -1; });
        modal.hidden = false;
        var first = modal.querySelector('input:not([disabled])'); if (first) first.focus();
    }
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && modal && !modal.hidden) closeModal(); });
    // هر لینک «#cookie-settings» (مثلاً در منوی پاورقی) پنجره‌ی تنظیمات را باز می‌کند
    document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('a[href$="#cookie-settings"]');
        if (a && modal) { e.preventDefault(); openModal(); }
    });
    // پیش‌نمایش زنده‌ی پنل (شاخه‌ی cookie_notice در listener ِ layouts/app.blade.php)
    window.bscCookiePreview = function (v) { Object.keys(v || {}).forEach(function (k) { cfg[k] = v[k]; }); render(); };
    window.bscCookieOpenSettings = openModal;
    render();
    activate();
    document.addEventListener('DOMContentLoaded', function () { activate(); updateShift(); }); // اسکریپت‌های برچسب‌دار و .bs-fx بعد از همین نقطه‌اند
    window.addEventListener('resize', updateShift);
})();
</script>
