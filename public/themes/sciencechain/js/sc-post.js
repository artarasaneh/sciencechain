/*
 * صفحه‌ی نوشته‌ی وبلاگ در قالب ساینس‌چین (frontend/posts/show).
 * ۱) حالت تمرکز: ستون کنار پنهان و متن وسط صفحه؛ خروج با دکمه‌ی شناور یا Esc. عمداً ذخیره نمی‌شود: نوشته‌ی بعدی
 *    با چیدمان عادی باز می‌شود.
 * ۲) کپی لینک نوشته (Clipboard API؛ اگر نبود، انتخاب متن با textarea موقت).
 */
(function () {
    var root = document.querySelector('[data-sc-sp]');
    if (!root) return;

    var toggle = root.querySelector('[data-sc-focus]');
    var exit = root.querySelector('[data-sc-focus-exit]');

    function setFocus(on) {
        root.classList.toggle('is-focus', on);
        if (toggle) toggle.setAttribute('aria-pressed', on ? 'true' : 'false');
        if (on && exit) exit.focus({ preventScroll: true });
        if (!on && toggle && document.activeElement === exit) toggle.focus({ preventScroll: true });
    }

    if (toggle) toggle.addEventListener('click', function () { setFocus(!root.classList.contains('is-focus')); });
    if (exit) exit.addEventListener('click', function () { setFocus(false); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && root.classList.contains('is-focus')) setFocus(false);
    });

    root.querySelectorAll('[data-sc-copy]').forEach(function (btn) {
        var label = btn.querySelector('[data-sc-copy-label]');
        var text = label ? label.textContent : '';
        var timer;

        function done(ok) {
            if (!label) return;
            label.textContent = ok ? 'لینک کپی شد' : 'کپی نشد؛ از نوار آدرس کپی کنید';
            btn.classList.toggle('is-done', ok);
            clearTimeout(timer);
            timer = setTimeout(function () { label.textContent = text; btn.classList.remove('is-done'); }, 2200);
        }

        function fallback(url) {
            var ta = document.createElement('textarea');
            ta.value = url;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            var ok = false;
            try { ok = document.execCommand('copy'); } catch (err) { ok = false; }
            ta.remove();
            done(ok);
        }

        btn.addEventListener('click', function () {
            var url = btn.getAttribute('data-sc-copy') || window.location.href;
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(url).then(function () { done(true); }, function () { fallback(url); });
            } else {
                fallback(url);
            }
        });
    });
})();
