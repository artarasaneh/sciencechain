/* ویجت «جستجو» آرت‌منتور (search-bar، ارتقای نوار جستجو با نتایج زنده) — رفتار سایت و کانواس، ۲۰۲۶-۱۲-۰۹. کد خودمان
 * (هیچ کد المنتور). رندرر: modules/ArtMentor/Resources/views/widgets/search-bar.blade.php — منطق سرور: Support\SearchWidget.
 *
 * - «پاک کردن»: × فقط وقتی متنی هست (.has-value)؛ کلیک ⇒ خالی، بستن نتایج، فوکوس دوباره روی فیلد.
 * - «ارسال با»: button ⇒ Enter فرم را نمی‌فرستد؛ enter ⇒ دکمه‌ای در کار نیست؛ both ⇒ هر دو.
 * - نتایج زنده (data-live): با «حداقل حروف جستجو» حرف، ۳۰۰ms بعد از آخرین تایپ، endpoint عمومی data-url با توکن امضاشده‌ی
 *   همان ویجت صدا زده می‌شود (bp = اندازه‌ی فعلی صفحه ⇒ «آیتم‌ها»ی همان اندازه). پاسخ کهنه (تایپ تندتر از شبکه) دور
 *   انداخته می‌شود. Esc یا کلیک بیرون ⇒ بستن؛ فوکوس دوباره ⇒ همان نتایج قبلی. صفحه‌بندی داخل کشو با دکمه‌های data-page.
 * - کانواس ویرایشگر (html.pb-canvas): همه چیز مثل سایت، جز این‌که فرم به صفحه‌ی نتایج نمی‌رود و پیوندهای نتایج
 *   ناوبری نمی‌کنند (کانواس از صفحه بیرون نرود).
 * شنونده‌ها روی document ⇒ ویجتی که بعداً وارد صفحه می‌شود (رندر دوباره‌ی کانواس) هم کار می‌کند.
 */
(function () {
    'use strict';
    if (window.pbSearchWidget) return; // هر رندر کانواس اسکریپت را دوباره می‌آورد

    var inCanvas = document.documentElement.classList.contains('pb-canvas');
    var state = new WeakMap();

    function rootOf(el) { return el && el.closest ? el.closest('[data-pb-sw]') : null; }
    function input(root) { return root.querySelector('.pb-sw__input'); }
    function panel(root) { return root.querySelector('.pb-sw__results'); }
    function st(root) {
        var s = state.get(root);
        if (!s) { s = { timer: 0, seq: 0, term: '', page: 1, open: false }; state.set(root, s); }
        return s;
    }

    function bp() {
        var w = window.innerWidth || document.documentElement.clientWidth;
        return w <= 767 ? 'm' : (w <= 1024 ? 't' : 'd');
    }

    function syncValue(root) {
        var v = input(root).value;
        root.classList.toggle('has-value', v.length > 0);
        return v;
    }

    function open(root, yes) {
        var p = panel(root);
        if (!p) return;
        var show = !!yes && p.innerHTML.trim() !== '';
        p.hidden = !show;
        st(root).open = show;
        var i = input(root);
        if (i && i.hasAttribute('aria-expanded')) i.setAttribute('aria-expanded', show ? 'true' : 'false');
    }

    function load(root, term, page) {
        var p = panel(root);
        var s = st(root);
        if (!p) return;
        var mySeq = ++s.seq;
        s.term = term;
        s.page = page;
        root.classList.add('is-loading');
        if (root.getAttribute('data-loader') === '1' && !p.querySelector('.pb-sw__grid')) {
            p.innerHTML = '<div class="pb-sw__loader" role="status" aria-label="در حال جستجو"></div>';
            open(root, true);
        }
        var u = root.getAttribute('data-url') + '?t=' + encodeURIComponent(root.getAttribute('data-token') || '')
            + '&q=' + encodeURIComponent(term) + '&page=' + page + '&bp=' + bp();
        fetch(u, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : { html: '' }; })
            .then(function (d) {
                if (mySeq !== s.seq) return; // پاسخ کهنه
                root.classList.remove('is-loading');
                p.innerHTML = (d && d.html) || '';
                p.scrollTop = 0;
                open(root, document.activeElement === input(root) || root.contains(document.activeElement) || page > 1);
            })
            .catch(function () {
                if (mySeq !== s.seq) return;
                root.classList.remove('is-loading');
                p.innerHTML = '';
                open(root, false);
            });
    }

    function onType(root) {
        var term = syncValue(root).trim();
        if (root.getAttribute('data-live') !== '1') return;
        var s = st(root);
        clearTimeout(s.timer);
        var min = parseInt(root.getAttribute('data-min') || '3', 10) || 3;
        if (term.length < min) {
            s.seq++; // پاسخ در راه دیگر نشانده نشود
            s.term = '';
            root.classList.remove('is-loading');
            panel(root).innerHTML = '';
            open(root, false);
            return;
        }
        if (term === s.term && s.page === 1 && panel(root).innerHTML.trim() !== '') { open(root, true); return; }
        s.timer = setTimeout(function () { load(root, term, 1); }, 300);
    }

    document.addEventListener('input', function (e) {
        if (!e.target.classList || !e.target.classList.contains('pb-sw__input')) return;
        var root = rootOf(e.target);
        if (root) onType(root);
    });

    document.addEventListener('focusin', function (e) {
        if (!e.target.classList || !e.target.classList.contains('pb-sw__input')) return;
        var root = rootOf(e.target);
        if (root && root.getAttribute('data-live') === '1' && st(root).term && e.target.value.trim() === st(root).term) open(root, true);
    });

    document.addEventListener('click', function (e) {
        var t = e.target;
        // کلیک روی فیلدی که کشویش بسته شده (Esc) ⇒ همان نتایج دوباره
        if (t.classList && t.classList.contains('pb-sw__input')) {
            var r0 = rootOf(t);
            if (r0 && r0.getAttribute('data-live') === '1' && st(r0).term && t.value.trim() === st(r0).term) open(r0, true);
        }
        var clear = t.closest ? t.closest('.pb-sw__clear') : null;
        if (clear) {
            var root = rootOf(clear);
            if (!root) return;
            e.preventDefault();
            var i = input(root);
            i.value = '';
            syncValue(root);
            var s = st(root);
            s.seq++;
            s.term = '';
            clearTimeout(s.timer);
            root.classList.remove('is-loading');
            if (panel(root)) { panel(root).innerHTML = ''; open(root, false); }
            i.focus();
            return;
        }
        var pg = t.closest ? t.closest('.pb-sw__page[data-page]') : null;
        if (pg) {
            var r2 = rootOf(pg);
            if (!r2) return;
            e.preventDefault();
            load(r2, st(r2).term, parseInt(pg.getAttribute('data-page'), 10) || 1);
            return;
        }
        if (inCanvas && t.closest && t.closest('.pb-sw__results a[href]')) e.preventDefault();
        // کلیک بیرون ⇒ بستن همه‌ی کشوهای باز
        document.querySelectorAll('[data-pb-sw]').forEach(function (root) {
            if (st(root).open && !root.contains(t)) open(root, false);
        });
    });

    document.addEventListener('keydown', function (e) {
        var root = rootOf(e.target);
        if (!root) return;
        if (e.key === 'Escape' && st(root).open) { open(root, false); input(root).focus(); return; }
        // «ارسال با: دکمه ثبت» ⇒ Enter داخل فیلد فرم را نمی‌فرستد (ارسال ضمنی مرورگر همین‌جا گرفته می‌شود)
        if (e.key === 'Enter' && e.target === input(root) && root.getAttribute('data-trigger') === 'button') e.preventDefault();
    });

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.classList || !form.classList.contains('pb-sw__form')) return;
        var root = rootOf(form);
        if (!root) return;
        if (!input(root).value.trim()) { e.preventDefault(); input(root).focus(); return; }
        if (inCanvas) e.preventDefault();
    });

    // تاریخچه‌ی مرورگر (بازگشت) مقدار فیلد را برمی‌گرداند ⇒ × درست نشان داده شود
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('[data-pb-sw]').forEach(syncValue);
    });

    window.pbSearchWidget = { load: load, close: function (root) { open(root, false); } };
})();
