{{-- ═══ «جعبه تماس سریع» (پاورقی ‹ تنظیمات بیشتر ‹ تماس سریع) ═══
     یک‌بار از <head> لایوت تم، بعد از _delay_render_core، include می‌شه.
     رندر PHP: App\Support\QuickContactBox (جعبه‌ی #bsFxQc کنار دکمه‌ی #bsFxContact).
     - کلیک روی دکمه‌ی تماس وقتی جعبه فعاله (data-qc-on) ⇒ باز/بسته (به‌جای
       لینک مستقیم)؛ کلیک بیرون یا Escape ⇒ بسته.
     - تأخیر: محتوا در <template class="bs-qc-tpl"> تا اولین تعامل
       (bsOnFirstInteraction) یا باز شدن جعبه.
     - bsQuickContactPreview(): آینه‌ی پیش‌نمایش زنده (پیام footer_extra) —
       محتوای برگه رو مثل «محتوای کشویی» با fetch از BSC_PAGE_URL پر می‌کنه؛
       تأخیر نداره چون فقط در آیفریم پیش‌نمایش اجرا می‌شه. --}}
<style>
    .bs-fx-qc { position: absolute; bottom: 0; left: calc(100% + .5rem); width: min(320px, calc(100vw - 5rem)); max-height: 70vh; overflow: auto; background: var(--bs-body-bg); color: var(--bs-body-color); border-radius: .75rem; padding: 1rem; padding-top: 2rem; }
    .bs-fx-qc-close { position: absolute; top: .5rem; right: .5rem; }
</style>
<script>
    (function () {
        function hydrate() {
            document.querySelectorAll('template.bs-qc-tpl').forEach(function (t) { t.replaceWith(t.content.cloneNode(true)); });
        }
        function setOpen(box, open) {
            hydrate();
            box.hidden = !open;
            var btn = document.getElementById('bsFxContact');
            if (btn) btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        bsOnFirstInteraction(hydrate);
        document.addEventListener('click', function (e) {
            var box = document.getElementById('bsFxQc');
            if (!box || !box.hasAttribute('data-qc-on')) return;
            if (e.target.closest('#bsFxContact')) { e.preventDefault(); setOpen(box, box.hidden); }
            else if (e.target.closest('.bs-fx-qc-close') || (!box.hidden && !e.target.closest('#bsFxQc'))) setOpen(box, false);
        });
        document.addEventListener('keydown', function (e) {
            var box = document.getElementById('bsFxQc');
            if (e.key === 'Escape' && box && !box.hidden) setOpen(box, false);
        });

        /* آینه‌ی QuickContactBox::render() برای پیش‌نمایش زنده؛ done(hasBox) */
        window.bsQuickContactPreview = function (sel, done) {
            var fx = document.getElementById('bsFooterExtra'), box = document.getElementById('bsFxQc');
            var m = /^page:(\d+)$/.exec(sel || '');
            function off() { if (box) { box.removeAttribute('data-qc-on'); box.hidden = true; box.querySelector('.bs-fx-qc-body').innerHTML = ''; } done(false); }
            if (!fx || !m) return off();
            if (!box) {
                box = document.createElement('div');
                box.className = 'bs-fx-qc shadow'; box.id = 'bsFxQc'; box.hidden = true;
                box.setAttribute('role', 'dialog'); box.setAttribute('aria-label', 'تماس سریع');
                box.innerHTML = '<button type="button" class="btn-close bs-fx-qc-close" aria-label="بستن"></button><div class="bs-fx-qc-body"></div>';
                fx.appendChild(box);
            }
            fetch(BSC_PAGE_URL + '/' + m[1], { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) {
                if (t.trim() === '') return off();
                box.querySelector('.bs-fx-qc-body').innerHTML = t;
                box.setAttribute('data-qc-on', '');
                done(true);
            });
        };
    })();
</script>
