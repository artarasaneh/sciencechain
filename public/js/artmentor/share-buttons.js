/* ویجت «دکمه‌های اشتراک‌گذاری» آرت‌منتور (share-buttons) — رفتار سایت، ۲۰۲۶-۱۲-۰۹. کد خودمان.
 * رندرر: modules/ArtMentor/Resources/views/widgets/share-buttons.blade.php (لینک‌ها بدون این فایل هم کار می‌کنند:
 * target=_blank). این فایل فقط بهترشان می‌کند:
 *  - شبکه‌ها در دسکتاپ در یک پنجره‌ی کوچک کنار صفحه باز می‌شوند (گوشی: لینک عادی، تا اپ خودِ شبکه باز شود)
 *  - «کپی لینک» (Clipboard API، وگرنه پنجره‌ی کپی دستی) با بازخورد «کپی شد» برای چشم و صفحه‌خوان
 *  - «چاپ» و «اشتراک با گوشی» (navigator.share؛ دکمه‌اش فقط وقتی مرورگر پشتیبانی می‌کند دیده می‌شود)
 * همه با یک شنونده‌ی کلیک روی document ⇒ محتوایی که بعداً وارد صفحه می‌شود (کانواس، صفحه‌بندی AJAX) هم کار می‌کند.
 * در کانواس ویرایشگر (window.pbCanvasAgent) هیچ اکشنی اجرا نمی‌شود: کلیک یعنی انتخاب ویجت.
 */
(function () {
    'use strict';
    if (window.pbShareButtons) return; // هر رندر کانواس اسکریپت را دوباره می‌آورد
    window.pbShareButtons = true;

    if (navigator.share) document.documentElement.classList.add('pb-share-native');

    var live = null;
    function announce(msg) {
        if (!live) {
            live = document.createElement('div');
            live.setAttribute('aria-live', 'polite');
            live.style.cssText = 'position:absolute;width:1px;height:1px;margin:-1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap;border:0';
            document.body.appendChild(live);
        }
        live.textContent = '';
        setTimeout(function () { live.textContent = msg; }, 30);
    }

    function flash(btn, msg) {
        var icon = btn.querySelector('.pb-share__icon i');
        var label = btn.querySelector('.pb-share__label');
        if (!btn.hasAttribute('data-pb-share-orig')) {
            btn.setAttribute('data-pb-share-orig', JSON.stringify([icon ? icon.className : '', label ? label.textContent : '']));
        }
        var orig = JSON.parse(btn.getAttribute('data-pb-share-orig'));
        if (icon) icon.className = 'fa-solid fa-check';
        if (label) label.textContent = msg;
        btn.classList.add('is-done');
        announce(msg);
        clearTimeout(btn.pbShareTimer);
        btn.pbShareTimer = setTimeout(function () {
            if (icon) icon.className = orig[0];
            if (label) label.textContent = orig[1];
            btn.classList.remove('is-done');
        }, 2000);
    }

    function copy(text, ok, fail) {
        function fallback() {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.cssText = 'position:fixed;top:-1000px;opacity:0';
            document.body.appendChild(ta);
            ta.select();
            var done = false;
            try { done = document.execCommand('copy'); } catch (e) { done = false; }
            ta.remove();
            if (done) ok(); else fail();
        }
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(ok, fallback);
        } else {
            fallback();
        }
    }

    document.addEventListener('click', function (e) {
        if (e.defaultPrevented || window.pbCanvasAgent) return;
        var btn = e.target && e.target.closest ? e.target.closest('.pb-share [data-pb-share]') : null;
        if (!btn) return;
        var box = btn.closest('.pb-share');
        var kind = btn.getAttribute('data-pb-share');
        var url = box.getAttribute('data-pb-share-url') || window.location.href;
        var title = box.getAttribute('data-pb-share-title') || document.title;

        if (kind === 'print') { e.preventDefault(); window.print(); return; }
        if (kind === 'copy') {
            e.preventDefault();
            copy(url, function () { flash(btn, 'کپی شد'); }, function () { window.prompt('لینک را کپی کنید:', url); });
            return;
        }
        if (kind === 'device') {
            e.preventDefault();
            if (navigator.share) navigator.share({ title: title, url: url }).catch(function () {});
            return;
        }

        var href = btn.getAttribute('href') || '';
        if (!/^https?:/i.test(href) || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return; // ایمیل / زبانه‌ی تازه به خواست کاربر
        if (window.matchMedia && window.matchMedia('(max-width: 767px), (pointer: coarse)').matches) return;
        var w = 600, h = 560;
        var left = Math.max(0, Math.round((window.screenX || 0) + (window.outerWidth - w) / 2));
        var top = Math.max(0, Math.round((window.screenY || 0) + (window.outerHeight - h) / 2));
        var pop = window.open('', 'pb-share-' + kind, 'width=' + w + ',height=' + h + ',left=' + left + ',top=' + top + ',resizable=yes,scrollbars=yes');
        if (!pop) return; // پنجره بسته شد ⇒ همان لینک عادی (زبانه‌ی تازه)
        pop.opener = null;
        pop.location.href = href;
        e.preventDefault();
    });
})();
